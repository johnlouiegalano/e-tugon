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
use App\Services\MaintenanceModeService;
use App\Services\RegistrationControlService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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

        $overdueThreshold = now()->subHours(24);
        $overdueCount = 0;

        foreach ($requests as $req) {
            $isOverdue = $req->status === 'Received'
                && $req->submitted_at !== null
                && Carbon::parse($req->submitted_at)->lte($overdueThreshold);

            $req->is_overdue = $isOverdue;
            if ($isOverdue) {
                $overdueCount++;
            }
        }

        $stats = [
            'total'       => $requests->count(),
            'received'    => $requests->where('status', 'Received')->count(),
            'in_progress' => $requests->whereIn('status', ['Assigned', 'In Progress'])->count(),
            'resolved'    => $requests->where('status', 'Resolved')->count(),
        ];

        return view('dashboards.staff', compact('requests', 'tanods', 'stats', 'overdueCount', 'pendingResidents', 'invitableRoles', 'personnel', 'residents'));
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

        $filteredRequests = (clone $filteredQuery)
            ->with([
                'category',
                'statusHistory' => fn ($q) => $q
                    ->where('new_status', 'Resolved')
                    ->orderByDesc('changed_at')
                    ->orderByDesc('history_id'),
            ])
            ->latest('submitted_at')
            ->orderByDesc('request_id')
            ->get();

        $avgTurnaround = $this->calculateAverageTurnaround($filteredRequests);
        $byPurok = $this->aggregateRequestsByPurok($filteredRequests);
        $mapPins = $filteredRequests
            ->filter(fn (ServiceRequest $r) => $r->latitude !== null && $r->longitude !== null)
            ->values()
            ->map(fn (ServiceRequest $r) => [
                'reference_number' => $r->reference_number,
                'title'            => $r->title,
                'category'         => $r->category->category_name ?? 'General Concern',
                'location'         => $r->location,
                'status'           => $r->status,
                'latitude'         => (float) $r->latitude,
                'longitude'        => (float) $r->longitude,
            ]);

        return view('dashboards.official', compact(
            'stats',
            'avgTurnaround',
            'byCategory',
            'byStatus',
            'byPurok',
            'mapPins',
            'fromDate',
            'toDate'
        ));
    }

    /**
     * Format average resolution turnaround time for Resolved requests in hours or days.
     *
     * @param  \Illuminate\Support\Collection<int, ServiceRequest>  $requests
     */
    private function calculateAverageTurnaround($requests): string
    {
        $hoursList = $requests
            ->where('status', 'Resolved')
            ->map(function (ServiceRequest $req): ?float {
                if (! $req->submitted_at) {
                    return null;
                }

                $submittedAt = Carbon::parse($req->submitted_at);
                $resolvedEntry = $req->statusHistory->first();
                $resolvedRaw = $resolvedEntry?->changed_at ?? $req->updated_at;

                if (! $resolvedRaw) {
                    return null;
                }

                $resolvedAt = Carbon::parse($resolvedRaw);

                if ($resolvedAt->lessThanOrEqualTo($submittedAt)) {
                    return 0.0;
                }

                return abs($submittedAt->diffInSeconds($resolvedAt)) / 3600;
            })
            ->filter(fn (?float $hours) => $hours !== null)
            ->values();

        if ($hoursList->isEmpty()) {
            return 'N/A';
        }

        $avgHours = (float) $hoursList->avg();

        if ($avgHours >= 24) {
            return number_format($avgHours / 24, 1) . ' days';
        }

        return number_format($avgHours, 1) . ' hrs';
    }

    /**
     * Group requests into clean Purok / Sitio labels ordered by highest incident volume.
     *
     * @param  \Illuminate\Support\Collection<int, ServiceRequest>  $requests
     * @return \Illuminate\Support\Collection<string, int>
     */
    private function aggregateRequestsByPurok($requests)
    {
        return $requests
            ->map(fn (ServiceRequest $req) => $this->extractPurokLabel($req->location))
            ->countBy()
            ->sortDesc()
            ->take(10);
    }

    /**
     * Extract a normalized Purok / Sitio label from a raw location string.
     */
    private function extractPurokLabel(?string $location): string
    {
        $raw = trim((string) $location);
        if ($raw === '') {
            return 'Unspecified';
        }

        if (preg_match('/\bPurok\s+([0-9]+[A-Za-z]?)\b/i', $raw, $matches)) {
            return 'Purok ' . strtoupper($matches[1]);
        }

        if (preg_match('/\b(Purok\s+[A-Za-z0-9]+|Sitio\s+[A-Za-z0-9]+)\b/i', $raw, $matches)) {
            return ucwords(strtolower(trim((string) preg_replace('/\s+/', ' ', $matches[1]))));
        }

        $primarySegment = trim(explode(',', $raw)[0]);

        return $primarySegment !== '' ? mb_substr($primarySegment, 0, 40) : 'Unspecified';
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

    public function admin(MaintenanceModeService $maintenance, RegistrationControlService $registrationControl)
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
        $maintenanceState = $maintenance->getState();
        $registrationState = $registrationControl->getState();

        return view('dashboards.admin', compact('users', 'trashedUsers', 'roles', 'invitableRoles', 'categories', 'auditLogs', 'maintenanceState', 'registrationState'));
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