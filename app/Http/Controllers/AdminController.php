<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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

        AuditLog::create([
            'user_id' => Auth::id(),
            'action'  => 'USER_UPDATE',
            'details' => "Updated user {$user->email} to role_id={$validated['role_id']}, status={$validated['account_status']}.",
        ]);

        return back()->with('success', "Updated {$user->name}'s role and status.");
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

    public function approveResident(User $user)
    {
        if ($user->account_status !== 'Pending Approval') {
            return back()->withErrors(['resident' => "{$user->name}'s account is not pending approval."]);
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
        if ($user->account_status !== 'Pending Approval') {
            return back()->withErrors(['resident' => "{$user->name}'s account is not pending approval."]);
        }

        $user->update(['account_status' => 'Suspended']);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action'  => 'RESIDENT_REJECTED',
            'details' => "Rejected resident account {$user->name} ({$user->email}).",
        ]);

        return back()->with('success', "Rejected resident account for {$user->name}.");
    }
}