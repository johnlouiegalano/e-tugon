<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\SmsGatewayService;
use App\Support\PhilippineMobileNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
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
        $data = $request->safe()->only(['purok']);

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
     * Send a 6-digit SMS OTP to verify a new Philippine mobile number.
     */
    public function sendPhoneOtp(Request $request, SmsGatewayService $smsGateway): RedirectResponse
    {
        $user = $request->user();

        $request->merge([
            'new_contact_number' => PhilippineMobileNumber::sanitize($request->input('new_contact_number')),
        ]);

        $validated = $request->validate([
            'new_contact_number' => PhilippineMobileNumber::rules(required: true),
        ], [
            'new_contact_number.regex' => PhilippineMobileNumber::ERROR_MESSAGE,
        ]);

        $normalizedNumber = PhilippineMobileNumber::normalize($validated['new_contact_number']);
        $currentNormalized = filled($user->contact_number)
            ? PhilippineMobileNumber::normalize((string) $user->contact_number)
            : null;

        if ($currentNormalized !== null && $normalizedNumber === $currentNormalized) {
            throw ValidationException::withMessages([
                'new_contact_number' => 'Please enter a different mobile number from your current verified number.',
            ]);
        }

        $otp = random_int(100000, 999999);

        $request->session()->put('pending_phone_verification', [
            'user_id' => $user->id,
            'number' => $normalizedNumber,
            'otp_hash' => Hash::make((string) $otp),
            'expires_at' => now()->addMinutes(10)->timestamp,
        ]);

        $smsGateway->send(
            $normalizedNumber,
            "e-Tugon Verification: Your 6-digit mobile number change code is {$otp}. Valid for 10 minutes.",
            $user->id,
            null
        );

        return Redirect::route('profile.edit')->with('status', 'phone-otp-sent');
    }

    /**
     * Verify the 6-digit SMS OTP and update the user's locked contact number.
     */
    public function verifyPhoneOtp(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (is_string($request->input('otp_code'))) {
            $request->merge([
                'otp_code' => trim($request->input('otp_code')),
            ]);
        }

        $validated = $request->validate([
            'otp_code' => ['required', 'digits:6'],
        ]);

        $pending = $request->session()->get('pending_phone_verification');

        if (
            ! is_array($pending)
            || empty($pending['number'])
            || empty($pending['otp_hash'])
            || empty($pending['expires_at'])
            || (isset($pending['user_id']) && (int) $pending['user_id'] !== (int) $user->id)
        ) {
            throw ValidationException::withMessages([
                'otp_code' => 'No active mobile verification request found. Please request a new 6-digit SMS code.',
            ]);
        }

        if (now()->timestamp > (int) $pending['expires_at']) {
            $request->session()->forget('pending_phone_verification');

            throw ValidationException::withMessages([
                'otp_code' => 'This 6-digit verification code has expired. Please request a new SMS code.',
            ]);
        }

        if (! Hash::check((string) $validated['otp_code'], (string) $pending['otp_hash'])) {
            throw ValidationException::withMessages([
                'otp_code' => 'The 6-digit verification code you entered is invalid.',
            ]);
        }

        $verifiedNumber = PhilippineMobileNumber::normalize((string) $pending['number']);

        $user->update([
            'contact_number' => $verifiedNumber,
        ]);

        $request->session()->forget('pending_phone_verification');

        $maskedNumber = substr($verifiedNumber, 0, 4) . '****' . substr($verifiedNumber, -3);

        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'MOBILE_NUMBER_UPDATED',
            'details' => "Verified and updated mobile number to {$maskedNumber}.",
        ]);

        return Redirect::route('profile.edit')->with('status', 'phone-updated');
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
        DB::table('sessions')->where('user_id', $user->id)->delete();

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
