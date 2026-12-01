<?php

namespace App\Http\Controllers;

use App\Mail\OtpVerificationMail;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use App\Services\MaintenanceModeService;
use App\Services\RegistrationControlService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function updateUser(Request $request, User $user)
    {
        if ($user->isPrimaryAdmin()) {
            return back()->withErrors([
                'user_update' => 'The primary System Administrator account is protected and cannot be modified.',
            ]);
        }

        $validated = $request->validate([
            'role_id'        => 'required|exists:roles,role_id',
            'account_status' => 'required|in:Active,Inactive,Suspended',
        ]);

        $selectedRole = Role::find($validated['role_id']);

        if ($selectedRole && $selectedRole->role_name === 'Administrator') {
            return back()->withErrors([
                'user_update' => 'The Administrator role is restricted exclusively to the primary System Administrator account.',
            ]);
        }

        $user->update($validated);

        if ($validated['account_status'] !== 'Active') {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        AuditLog::create([
            'user_id' => Auth::id(),
            'action'  => 'USER_UPDATE',
            'details' => "Updated user {$user->email} to role_id={$validated['role_id']}, status={$validated['account_status']}.",
        ]);

        return back()->with('success', "Updated {$user->name}'s role and status.");
    }

    public function destroyUser(User $user)
    {
        if ($user->isPrimaryAdmin()) {
            abort(403, 'The primary System Administrator account cannot be deleted.');
        }

        $user->delete();
        DB::table('sessions')->where('user_id', $user->id)->delete();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action'  => 'USER_MOVED_TO_BIN',
            'details' => "Moved user {$user->name} ({$user->email}) to the 30-day Recycle Bin.",
        ]);

        return back()->with('success', "Moved {$user->name} to the 30-day Recycle Bin.");
    }

    public function restoreUser(int $id)
    {
        $user = User::onlyTrashed()->findOrFail($id);

        if ($user->isPrimaryAdmin()) {
            abort(403, 'The primary System Administrator account is protected and cannot be modified.');
        }

        $user->restore();

        $otp = (string) random_int(100000, 999999);

        $user->forceFill([
            'email_verified_at' => null,
            'otp_code'          => $otp,
            'otp_expires_at'    => now()->addMinutes(10),
        ])->save();

        Mail::to($user->email)->send(new OtpVerificationMail($user->name, $otp));

        AuditLog::create([
            'user_id' => Auth::id(),
            'action'  => 'USER_RESTORED',
            'details' => "Restored user {$user->name} ({$user->email}) from the Recycle Bin and sent a new 6-digit OTP.",
        ]);

        return back()->with('success', "Restored {$user->name} and sent a new 6-digit OTP to {$user->email}.");
    }

    public function forceDeleteUser(int $id)
    {
        $user = User::onlyTrashed()->findOrFail($id);

        if ($user->isPrimaryAdmin()) {
            abort(403, 'The primary System Administrator account cannot be deleted.');
        }

        $name = $user->name;
        $email = $user->email;

        try {
            $user->forceDelete();
        } catch (QueryException) {
            return back()->withErrors([
                'user_delete' => "Cannot permanently delete {$name} because the account is linked to historical tickets, assignments, or status records.",
            ]);
        }

        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->deleteStoredFiles();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action'  => 'USER_FORCE_DELETED',
            'details' => "Permanently deleted user {$name} ({$email}) from the Recycle Bin.",
        ]);

        return back()->with('success', "Permanently deleted {$name} ({$email}).");
    }

    public function toggleCategory(Category $category)
    {
        $category->update(['is_active' => ! $category->is_active]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action'  => 'CATEGORY_TOGGLE',
            'details' => "Set category '{$category->category_name}' is_active=" . ($category->is_active ? '1' : '0'),
        ]);

        return back()->with('success', "Updated category {$category->category_name}.");
    }

    public function toggleMaintenance(Request $request, MaintenanceModeService $maintenance)
    {
        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        $enabled = $request->boolean('enabled');
        $actorName = $request->user()?->name ?? 'System Administrator';

        if ($enabled) {
            $maintenance->enable((string) ($validated['message'] ?? ''), $actorName);
            $state = $maintenance->getState();

            AuditLog::create([
                'user_id' => Auth::id(),
                'action'  => 'MAINTENANCE_ENABLED',
                'details' => "Enabled System Maintenance Mode. Notice: {$state['message']}",
            ]);

            return back()->with('success', 'System Maintenance Mode enabled. Public pages and non-administrator portals now display the maintenance notice.');
        }

        $maintenance->disable($actorName);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action'  => 'MAINTENANCE_DISABLED',
            'details' => 'Disabled System Maintenance Mode and restored normal system access.',
        ]);

        return back()->with('success', 'System Maintenance Mode disabled. e-Tugon is back online for all users.');
    }

    public function toggleRegistration(Request $request, RegistrationControlService $registrationControl)
    {
        $validated = $request->validate([
            'paused' => ['required', 'boolean'],
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        $paused = $request->boolean('paused');
        $actorName = $request->user()?->name ?? 'System Administrator';

        if ($paused) {
            $registrationControl->pause((string) ($validated['message'] ?? ''), $actorName);
            $state = $registrationControl->getState();

            AuditLog::create([
                'user_id' => Auth::id(),
                'action'  => 'REGISTRATION_PAUSED',
                'details' => "Paused new resident registration. Notice: {$state['message']}",
            ]);

            return back()->with('success', 'New resident registration is now paused. Existing users can continue signing in normally.');
        }

        $registrationControl->reopen($actorName);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action'  => 'REGISTRATION_REOPENED',
            'details' => 'Reopened new resident registration on the public portal.',
        ]);

        return back()->with('success', 'New resident registration has been reopened.');
    }

    public function approveResident(User $user)
    {
        if ($user->isPrimaryAdmin() || $user->role?->role_name !== 'Resident') {
            abort(403, 'Only Resident accounts can be reviewed by Barangay Staff.');
        }

        if ($user->account_status !== 'Pending Approval') {
            return back()->withErrors(['resident' => "{$user->name}'s account is not pending approval."]);
        }

        if ($user->email_verified_at === null) {
            return back()->withErrors(['resident' => "{$user->name} must verify their email OTP before approval."]);
        }

        $user->update(['account_status' => 'Active']);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action'  => 'RESIDENT_APPROVED',
            'details' => "Approved resident account {$user->name} ({$user->email}).",
        ]);

        Notification::create([
            'user_id'           => $user->id,
            'recipient_contact' => $user->contact_number,
            'message'           => 'Welcome to e-Tugon Barangay Dahican! Your resident account and Purok Clearance have been approved.',
            'notification_type' => 'In-App',
        ]);

        return back()->with('success', "Approved resident account for {$user->name}.");
    }

    public function rejectResident(User $user)
    {
        if ($user->isPrimaryAdmin() || $user->role?->role_name !== 'Resident') {
            abort(403, 'Only Resident accounts can be reviewed by Barangay Staff.');
        }

        if ($user->account_status !== 'Pending Approval') {
            return back()->withErrors(['resident' => "{$user->name}'s account is not pending approval."]);
        }

        $user->update(['account_status' => 'Suspended']);
        DB::table('sessions')->where('user_id', $user->id)->delete();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action'  => 'RESIDENT_REJECTED',
            'details' => "Rejected resident account {$user->name} ({$user->email}).",
        ]);

        return back()->with('success', "Rejected resident account for {$user->name}.");
    }

    public function viewResidentClearance(User $user): StreamedResponse
    {
        $path = $user->purok_clearance_path;

        if (
            ! is_string($path)
            || $path === ''
            || ! str_starts_with($path, 'clearances/')
            || str_contains($path, '..')
            || ! Storage::disk('local')->exists($path)
        ) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; sandbox",
        ]);
    }
}