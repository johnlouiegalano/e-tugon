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

        return match ($role) {
            'Administrator'     => redirect()->route('admin.dashboard'),
            'Barangay Official' => redirect()->route('official.dashboard'),
            'Barangay Staff'    => redirect()->route('staff.dashboard'),
            'Tanod / Crew'      => redirect()->route('tanod.dashboard'),
            default             => redirect()->route('resident.dashboard'),
        };
    }

    public function resident()
    {
        $requests = ServiceRequest::with(['category', 'attachments'])
            ->where('resident_id', Auth::id())
            ->latest('submitted_at')
            ->get();
        $categories = Category::where('is_active', true)->get();
        $notifications = Notification::where('user_id', Auth::id())
            ->where('is_read', false)
            ->latest('created_at')
            ->get();

        return view('dashboards.resident', compact('requests', 'categories', 'notifications'));
    }

    public function staff()
    {
        $requests = ServiceRequest::with(['category', 'resident', 'assignments.assignee'])
            ->latest('submitted_at')
            ->get();

        $tanods = User::whereHas('role', fn ($q) => $q->where('role_name', 'Tanod / Crew'))
            ->where('account_status', 'Active')
            ->get();

        $pendingResidents = User::where('account_status', 'Pending Approval')
            ->whereNotNull('email_verified_at')
            ->latest('created_at')
            ->get();

        $stats = [
            'total'       => $requests->count(),
            'received'    => $requests->where('status', 'Received')->count(),
            'in_progress' => $requests->whereIn('status', ['Assigned', 'In Progress'])->count(),
            'resolved'    => $requests->where('status', 'Resolved')->count(),
        ];

        return view('dashboards.staff', compact('requests', 'tanods', 'stats', 'pendingResidents'));
    }

    public function tanod()
    {
        $assignments = Assignment::with(['serviceRequest.category', 'serviceRequest.resident', 'serviceRequest.attachments'])
            ->where('assigned_to', Auth::id())
            ->latest('assigned_at')
            ->get();
        $notifications = Notification::where('user_id', Auth::id())
            ->where('is_read', false)
            ->latest('created_at')
            ->get();

        return view('dashboards.tanod', compact('assignments', 'notifications'));
    }

    public function official()
    {
        $stats = [
            'total'    => ServiceRequest::count(),
            'pending'  => ServiceRequest::whereIn('status', ['Received', 'Assigned', 'In Progress'])->count(),
            'resolved' => ServiceRequest::where('status', 'Resolved')->count(),
        ];
        $byCategory = Category::withCount('serviceRequests')->get();
        $byStatus = ServiceRequest::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('dashboards.official', compact('stats', 'byCategory', 'byStatus'));
    }

    public function exportCsv()
    {
        $rows = ServiceRequest::with(['category', 'resident'])->latest('submitted_at')->get();
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="e-tugon-report-' . date('Y-m-d') . '.csv"',
        ];

        return response()->stream(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference Number', 'Title', 'Category', 'Location', 'Priority', 'Status', 'Submitted At'], ',', '"', '');
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->reference_number, $r->title, $r->category->category_name ?? '-',
                    $r->location, $r->priority, $r->status, $r->submitted_at,
                ], ',', '"', '');
            }
            fclose($out);
        }, 200, $headers);
    }

    public function admin()
    {
        $users = User::with('role')->get();
        $roles = Role::all();
        $categories = Category::all();
        $auditLogs = AuditLog::with('user')->latest('created_at')->limit(30)->get();

        return view('dashboards.admin', compact('users', 'roles', 'categories', 'auditLogs'));
    }
}