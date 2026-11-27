<?php

namespace App\Http\Controllers;

use App\Http\Middleware\CheckRole;
use App\Models\Assignment;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Notification;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Roles included in personnel invitations and the staff personnel directory.
     */
    private const PERSONNEL_ROLES = [
        'Tanod / Crew',
        'Barangay Official',
        'Barangay Staff',
    ];

    public function redirectByRole(Request $request)
    {
        $user = Auth::user();

        if ($user->account_status !== 'Active' && $user->account_status !== 'Pending Approval') {
            return CheckRole::logoutInactiveUser($request);
        }

        if ($user->email_verified_at === null && $user->otp_code !== null) {
            return redirect()->route('otp.notice');
        }

        if ($user->account_status === 'Pending Approval') {
            return redirect()->route('account.pending');
        }

        $role = $user->role->role_name ?? 'Resident';

        if ($role === 'Administrator') {
            if (! $user->isPrimaryAdmin()) {
                abort(403, 'Restricted to the primary System Administrator account.');
            }

            return redirect()->route('admin.dashboard');
        }

        return match ($role) {
            'Barangay Official' => redirect()->route('official.dashboard'),
            'Barangay Staff'    => redirect()->route('staff.dashboard'),
            'Tanod / Crew'      => redirect()->route('tanod.dashboard'),
            default             => redirect()->route('resident.dashboard'),
        };
    }

    public function resident()
    {
        $requests = ServiceRequest::with([
            'category',
            'attachments',
            'statusHistory' => fn ($q) => $q
                ->with(['updatedBy' => fn ($u) => $u->withTrashed()->with('role')])
                ->orderBy('changed_at')
                ->orderBy('history_id'),
            'assignments' => fn ($q) => $q
                ->with(['assignee' => fn ($u) => $u->withTrashed()])
                ->orderByDesc('assigned_at')
                ->orderByDesc('assignment_id'),
        ])
            ->where('resident_id', Auth::id())
            ->latest('submitted_at')
            ->get();
        $categories = Category::where('is_active', true)->get();
        [$notifications, $unreadCount] = $this->userNotifications();

        return view('dashboards.resident', compact('requests', 'categories', 'notifications', 'unreadCount'));
    }

    public function staff()
    {
        $requests = ServiceRequest::with(['category', 'resident', 'assignments.assignee'])
            ->latest('submitted_at')
            ->orderByDesc('request_id')
            ->get();

        $activeChronological = $requests
            ->filter(fn (ServiceRequest $req) => in_array($req->status, ServiceRequest::ACTIVE_STATUSES, true))
            ->sort(function (ServiceRequest $a, ServiceRequest $b) {
                $timeCmp = strcmp((string) $a->submitted_at, (string) $b->submitted_at);

                return $timeCmp !== 0 ? $timeCmp : ($a->request_id <=> $b->request_id);
            })
            ->values();

        $seenActive = [];
        foreach ($activeChronological as $activeReq) {
            $matchedOriginal = null;
            foreach ($seenActive as $earlierReq) {
                if ((int) $earlierReq->category_id === (int) $activeReq->category_id
                    && ServiceRequest::locationsMatch($earlierReq->location, $activeReq->location)) {
                    $matchedOriginal = $earlierReq;
                    break;
                }
            }
            $activeReq->possible_duplicate_of = $matchedOriginal?->reference_number;
            $seenActive[] = $activeReq;
        }

        $tanods = User::whereHas('role', fn ($q) => $q->where('role_name', 'Tanod / Crew'))
            ->where('account_status', 'Active')
            ->get();

        $pendingResidents = User::where('account_status', 'Pending Approval')
            ->whereNotNull('email_verified_at')
            ->latest('created_at')
            ->get();

        $invitableRoles = $this->invitableRoles();
        $personnel = User::with('role')
            ->whereHas('role', fn ($q) => $q->whereIn('role_name', self::PERSONNEL_ROLES))
            ->orderBy('name')
            ->get();

        $residents = User::with('role')
            ->whereHas('role', fn ($q) => $q->where('role_name', 'Resident'))
            ->where(function ($q) {
                $q->where('account_status', '!=', 'Pending Approval')
                    ->orWhereNotNull('email_verified_at');
            })
            ->orderBy('name')
            ->get();

        $stats = [
            'total'       => $requests->count(),
            'received'    => $requests->where('status', 'Received')->count(),
            'in_progress' => $requests->whereIn('status', ['Assigned', 'In Progress'])->count(),
            'resolved'    => $requests->where('status', 'Resolved')->count(),
        ];

        return view('dashboards.staff', compact('requests', 'tanods', 'stats', 'pendingResidents', 'invitableRoles', 'personnel', 'residents'));
    }

    public function tanod()
    {
        $assignments = Assignment::with(['serviceRequest.category', 'serviceRequest.resident', 'serviceRequest.attachments'])
            ->where('assigned_to', Auth::id())
            ->orderByDesc('assigned_at')
            ->orderByDesc('assignment_id')
            ->get()
            ->filter(fn (Assignment $assignment) => $assignment->serviceRequest !== null)
            ->unique('request_id')
            ->values();

        [$notifications, $unreadCount] = $this->userNotifications();

        return view('dashboards.tanod', compact('assignments', 'notifications', 'unreadCount'));
    }

    public function official(Request $request)
    {
        [$fromDate, $toDate] = $this->resolveDateRange($request);

        $filteredQuery = ServiceRequest::query()->filterByDateRange($fromDate, $toDate);

        $stats = [
            'total'    => (clone $filteredQuery)->count(),
            'pending'  => (clone $filteredQuery)->whereIn('status', ServiceRequest::ACTIVE_STATUSES)->count(),
            'resolved' => (clone $filteredQuery)->where('status', 'Resolved')->count(),
        ];

        $byCategory = Category::withCount([
            'serviceRequests' => fn ($q) => $q->filterByDateRange($fromDate, $toDate),
        ])->get();

        $byStatus = (clone $filteredQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('dashboards.official', compact('stats', 'byCategory', 'byStatus', 'fromDate', 'toDate'));
    }

    public function exportCsv(Request $request)
    {
        [$fromDate, $toDate] = $this->resolveDateRange($request);

        $rows = ServiceRequest::with(['category', 'resident'])
            ->filterByDateRange($fromDate, $toDate)
            ->latest('submitted_at')
            ->orderByDesc('request_id')
            ->get();
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="e-tugon-report-' . date('Y-m-d') . '.csv"',
        ];

        return response()->stream(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference Number', 'Title', 'Category', 'Location', 'Priority', 'Status', 'Submitted At'], ',', '"', '');
            foreach ($rows as $r) {
                fputcsv($out, [
                    $this->sanitizeCsvCell($r->reference_number),
                    $this->sanitizeCsvCell($r->title),
                    $this->sanitizeCsvCell($r->category->category_name ?? '-'),
                    $this->sanitizeCsvCell($r->location),
                    $this->sanitizeCsvCell($r->priority),
                    $this->sanitizeCsvCell($r->status),
                    $this->sanitizeCsvCell($r->submitted_at),
                ], ',', '"', '');
            }
            fclose($out);
        }, 200, $headers);
    }

    /**
     * Neutralize spreadsheet formula injection prefixes in exported CSV fields.
     */
    private function sanitizeCsvCell(mixed $value): string
    {
        $str = (string) ($value ?? '');

        if ($str !== '-' && $str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }

        return $str;
    }

    /**
     * Validate and extract optional Y-m-d date bounds for official analytics and CSV exports.
     *
     * @return array{0: string|null, 1: string|null}
     */
    private function resolveDateRange(Request $request): array
    {
        $validated = $request->validate([
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date'   => array_values(array_filter([
                'nullable',
                'date_format:Y-m-d',
                $request->filled('from_date') ? 'after_or_equal:from_date' : null,
            ])),
        ]);

        return [$validated['from_date'] ?? null, $validated['to_date'] ?? null];
    }

    public function admin()
    {
        $user = Auth::user();

        if (! $user || ! $user->role || $user->role->role_name !== 'Administrator' || ! $user->isPrimaryAdmin()) {
            abort(403, 'Restricted to the primary System Administrator account.');
        }

        $users = User::with('role')->get();
        $trashedUsers = User::onlyTrashed()->with('role')->latest('deleted_at')->get();
        $roles = Role::all();
        $invitableRoles = $this->invitableRoles();
        $categories = Category::all();
        $auditLogs = AuditLog::with(['user' => fn ($q) => $q->withTrashed()->with('role')])
            ->latest('created_at')
            ->limit(30)
            ->get();

        return view('dashboards.admin', compact('users', 'trashedUsers', 'roles', 'invitableRoles', 'categories', 'auditLogs'));
    }

    /**
     * Roles eligible for personnel account invitations.
     */
    private function invitableRoles()
    {
        return Role::whereIn('role_name', self::PERSONNEL_ROLES)->get();
    }

    /**
     * Fetch the latest notifications and unread count for the authenticated user.
     *
     * @return array{0: \Illuminate\Database\Eloquent\Collection<int, Notification>, 1: int}
     */
    private function userNotifications(): array
    {
        $notifications = Notification::where('user_id', Auth::id())
            ->where('notification_type', 'In-App')
            ->latest('created_at')
            ->limit(20)
            ->get();

        return [$notifications, $notifications->where('is_read', false)->count()];
    }
}