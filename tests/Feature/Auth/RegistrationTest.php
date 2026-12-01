<?php

namespace Tests\Feature\Auth;

use App\Mail\OtpVerificationMail;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('sm:max-w-md lg:max-w-5xl');
        $response->assertSee(asset('images/barangay-dahican-hall.jpg'), false);
        $response->assertSee('h-28 w-full object-cover rounded-xl border border-slate-200 mb-3', false);
        $response->assertSee('Barangay Dahican Resident Verification');
        $response->assertSee('Read Data Privacy Notice (RA 10173)');
        $response->assertSee('← Back to Home');
        $response->assertSee('aria-label="Close"', false);
        $response->assertSee('href="' . url('/') . '"', false);
        $response->assertSee('id="contact-counter"', false);
        $response->assertSee('0/11');
        $response->assertSee('placeholder="e.g. 09987654321"', false);
        $response->assertSee('11-digit PH mobile (09... or +639...).');
        $response->assertSee('pattern="^(09[0-9]{9}|\+639[0-9]{9})$"', false);
        $response->assertSee('maxlength="13"', false);

        $loginResponse = $this->get('/login');
        $loginResponse->assertStatus(200);
        $loginResponse->assertSee('sm:max-w-md');
        $loginResponse->assertDontSee('lg:max-w-5xl');
    }

    public function test_new_users_can_register_with_verification_fields(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Mail::fake();

        $residentRole = Role::create([
            'role_name' => 'Resident',
            'description' => 'Community resident',
        ]);

        $response = $this->post('/register', [
            'first_name' => 'Juan',
            'middle_name' => 'Santos',
            'last_name' => 'Dela Cruz',
            'contact_number' => '0917-889-4521',
            'purok' => 'Purok 3 - Riverside',
            'purok_clearance' => UploadedFile::fake()->image('clearance.jpg'),
            'privacy_accepted' => '1',
            'email' => 'juan@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('otp.notice', absolute: false));

        $user = User::where('email', 'juan@example.com')->firstOrFail();

        $this->assertSame('Juan Santos Dela Cruz', $user->name);
        $this->assertSame('Juan', $user->first_name);
        $this->assertSame('Santos', $user->middle_name);
        $this->assertSame('Dela Cruz', $user->last_name);
        $this->assertSame('09178894521', $user->contact_number);
        $this->assertSame($residentRole->role_id, $user->role_id);
        $this->assertSame('Pending Approval', $user->account_status);
        $this->assertNotNull($user->privacy_accepted_at);
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $user->otp_code);
        $this->assertNotNull($user->otp_expires_at);
        $this->assertNull($user->email_verified_at);
        $this->assertStringStartsWith('clearances/', (string) $user->purok_clearance_path);
        Storage::disk('local')->assertExists($user->purok_clearance_path);
        Storage::disk('public')->assertMissing($user->purok_clearance_path);

        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use ($user) {
            return $mail->hasTo($user->email)
                && $mail->userName === $user->name
                && $mail->otpCode === $user->otp_code
                && $mail->hasSubject('e-Tugon Verification Code (6-Digit OTP)');
        });
    }

    public function test_registration_does_not_create_user_store_file_or_send_otp_when_passwords_do_not_match(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Mail::fake();

        Role::create([
            'role_name' => 'Resident',
            'description' => 'Community resident',
        ]);

        $response = $this->from('/register')->post('/register', [
            'first_name' => 'Juan',
            'middle_name' => 'Santos',
            'last_name' => 'Dela Cruz',
            'contact_number' => '0917-889-4521',
            'purok' => 'Purok 3 - Riverside',
            'purok_clearance' => UploadedFile::fake()->image('clearance.jpg'),
            'privacy_accepted' => '1',
            'email' => 'mismatch@example.com',
            'password' => 'password123',
            'password_confirmation' => 'different123',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('password');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'mismatch@example.com']);
        $this->assertSame([], Storage::disk('local')->allFiles('clearances'));
        $this->assertSame([], Storage::disk('public')->allFiles('clearances'));
        Mail::assertNothingSent();
    }

    public function test_registration_normalizes_plus63_contact_number_to_eleven_digits(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Mail::fake();

        Role::create([
            'role_name' => 'Resident',
            'description' => 'Community resident',
        ]);

        $response = $this->post('/register', [
            'first_name' => 'Maria',
            'middle_name' => null,
            'last_name' => 'Santos',
            'contact_number' => '+63 997-324-3678',
            'purok' => 'Purok 1',
            'purok_clearance' => UploadedFile::fake()->image('clearance.jpg'),
            'privacy_accepted' => '1',
            'email' => 'maria@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('otp.notice', absolute: false));

        $user = User::where('email', 'maria@example.com')->firstOrFail();
        $this->assertSame('09973243678', $user->contact_number);
    }

    public function test_registration_rejects_invalid_philippine_mobile_numbers(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Mail::fake();

        Role::create([
            'role_name' => 'Resident',
            'description' => 'Community resident',
        ]);

        $invalidNumbers = [
            '123456',
            '0917123456',
            '091712345678',
            '08171234567',
            '+638171234567',
            '639171234567',
            '0917abc4567',
        ];

        foreach ($invalidNumbers as $index => $invalidNumber) {
            $email = "invalid{$index}@example.com";

            $response = $this->from('/register')->post('/register', [
                'first_name' => 'Juan',
                'middle_name' => 'Santos',
                'last_name' => 'Dela Cruz',
                'contact_number' => $invalidNumber,
                'purok' => 'Purok 3 - Riverside',
                'purok_clearance' => UploadedFile::fake()->image("clearance{$index}.jpg"),
                'privacy_accepted' => '1',
                'email' => $email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response->assertRedirect('/register');
            $response->assertSessionHasErrors([
                'contact_number' => 'Contact number must be an 11-digit Philippine mobile number starting with 09 (or +639).',
            ]);
            $this->assertGuest();
            $this->assertDatabaseMissing('users', ['email' => $email]);
        }

        $this->assertSame([], Storage::disk('local')->allFiles('clearances'));
        $this->assertSame([], Storage::disk('public')->allFiles('clearances'));
        Mail::assertNothingSent();
    }
}
