<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use App\Support\PhilippineMobileNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('profile.edit', [
            'user' => $user,
            'isSystemAdmin' => $this->isProtectedSystemAdmin($user),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->safe()->only(['contact_number', 'purok']);

        if (is_string($data['contact_number'] ?? null)) {
            $data['contact_number'] = PhilippineMobileNumber::normalize($data['contact_number']);
        }

        if ($request->hasFile('avatar')) {
            if ($this->isSafeAvatarPath($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }

            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        } elseif ($request->boolean('remove_avatar')) {
            if ($this->isSafeAvatarPath($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }

            $data['avatar'] = null;
        }

        $user->fill($data);
        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($this->isProtectedSystemAdmin($user)) {
            abort(403, 'The primary System Administrator account is protected and cannot be deleted.');
        }

        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    /**
     * Determine whether the given user is the protected System Administrator account.
     */
    private function isProtectedSystemAdmin(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        $adminEmail = trim((string) config('app.admin_email'));

        return $user->role?->role_name === 'Administrator'
            || ($adminEmail !== '' && strcasecmp((string) $user->email, $adminEmail) === 0);
    }

    /**
     * Ensure stored avatar paths stay within the avatars/ directory before deletion.
     */
    private function isSafeAvatarPath(?string $path): bool
    {
        return is_string($path)
            && $path !== ''
            && str_starts_with($path, 'avatars/')
            && ! str_contains($path, '..');
    }
}
