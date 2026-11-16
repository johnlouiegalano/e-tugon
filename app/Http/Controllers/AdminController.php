<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminController extends Controller
{
    public function updateUser(Request $request, User $user)
    {
        $validated = $request->validate([
            'role_id'        => 'required|exists:roles,role_id',
            'account_status' => 'required|in:Active,Inactive,Suspended',
        ]);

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
}