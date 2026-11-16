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
        $response->assertSee('Barangay Dahican Resident Verification');
        $response->assertSee('Read Data Privacy Notice (RA 10173)');

        $loginResponse = $this->get('/login');
        $loginResponse->assertStatus(200);
        $loginResponse->assertSee('sm:max-w-md');
        $loginResponse->assertDontSee('lg:max-w-5xl');
    }

    public function test_new_users_can_register_with_verification_fields(): void
    {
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
        $this->assertSame($residentRole->role_id, $user->role_id);
        $this->assertSame('Pending Approval', $user->account_status);
        $this->assertNotNull($user->privacy_accepted_at);
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $user->otp_code);
        $this->assertNotNull($user->otp_expires_at);
        $this->assertNull($user->email_verified_at);
        $this->assertStringStartsWith('clearances/', (string) $user->purok_clearance_path);
        Storage::disk('public')->assertExists($user->purok_clearance_path);

        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use ($user) {
            return $mail->hasTo($user->email)
                && $mail->userName === $user->name
                && $mail->otpCode === $user->otp_code
                && $mail->hasSubject('e-Tugon Verification Code (6-Digit OTP)');
        });
    }

    public function test_registration_does_not_create_user_store_file_or_send_otp_when_passwords_do_not_match(): void
    {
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
        $this->assertSame([], Storage::disk('public')->allFiles('clearances'));
        Mail::assertNothingSent();
    }
}
