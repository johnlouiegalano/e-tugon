<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\OtpVerificationMail;
use App\Models\Role;
use App\Models\User;
use App\Services\RegistrationControlService;
use App\Support\PhilippineMobileNumber;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(RegistrationControlService $registrationControl): View|Response
    {
        if ($registrationControl->isPaused()) {
            return response()->view('auth.registration-paused', [
                'registration' => $registrationControl->getState(),
            ], 503);
        }

        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request, RegistrationControlService $registrationControl): RedirectResponse|Response
    {
        if ($registrationControl->isPaused()) {
            return response()->view('auth.registration-paused', [
                'registration' => $registrationControl->getState(),
            ], 503);
        }
        $request->merge([
            'contact_number' => PhilippineMobileNumber::sanitize($request->input('contact_number')),
        ]);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:50'],
            'last_name' => ['required', 'string', 'max:80'],
            'contact_number' => PhilippineMobileNumber::rules(),
            'purok' => ['required', 'string', 'max:50'],
            'purok_clearance' => ['required', 'file', 'mimes:jpeg,png,jpg,pdf', 'mimetypes:image/jpeg,image/png,application/pdf', 'max:2048'],
            'privacy_accepted' => ['accepted'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'password_confirmation' => ['required', 'string'],
        ], [
            'contact_number.regex' => PhilippineMobileNumber::ERROR_MESSAGE,
        ]);

        $firstName = trim($validated['first_name']);
        $middleName = isset($validated['middle_name']) ? trim($validated['middle_name']) : null;
        $lastName = trim($validated['last_name']);
        $fullName = trim($firstName.($middleName ? ' '.$middleName : '').' '.$lastName);
        $contactNumber = PhilippineMobileNumber::normalize($validated['contact_number']);

        $otpCode = (string) random_int(100000, 999999);
        $residentRoleId = Role::where('role_name', 'Resident')->value('role_id') ?? 5;
        $clearancePath = $request->file('purok_clearance')->store('clearances', 'public');

        try {
            $user = DB::transaction(function () use (
                $residentRoleId,
                $fullName,
                $firstName,
                $middleName,
                $lastName,
                $contactNumber,
                $validated,
                $clearancePath,
                $otpCode
            ) {
                return User::create([
                    'role_id' => $residentRoleId,
                    'name' => $fullName,
                    'first_name' => $firstName,
                    'middle_name' => $middleName ?: null,
                    'last_name' => $lastName,
                    'email' => $validated['email'],
                    'password' => Hash::make($validated['password']),
                    'contact_number' => $contactNumber,
                    'purok' => trim($validated['purok']),
                    'purok_clearance_path' => $clearancePath,
                    'otp_code' => $otpCode,
                    'otp_expires_at' => now()->addMinutes(10),
                    'privacy_accepted_at' => now(),
                    'account_status' => 'Pending Approval',
                ]);
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($clearancePath);
            throw $e;
        }

        Mail::to($user->email)->send(new OtpVerificationMail($user->name, $otpCode));

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('otp.notice');
    }
}
