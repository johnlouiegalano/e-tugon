<?php

namespace Tests\Feature\Auth;

use App\Mail\OtpVerificationMail;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ResidentVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function createRole(string $name): Role
    {
        return Role::firstOrCreate(
            ['role_name' => $name],
            ['description' => $name]
        );
    }

    public function test_otp_notice_shows_dev_otp_when_mailer_is_log(): void
    {
        Config::set('mail.default', 'log');
        $residentRole = $this->createRole('Resident');

        $user = User::factory()->unverified()->create([
            'role_id' => $residentRole->role_id,
            'account_status' => 'Pending Approval',
            'otp_code' => '654321',
            'otp_expires_at' => now()->addMinutes(10),
        ]);

        $response = $this->actingAs($user)->get(route('otp.notice'));

        $response->assertOk();
        $response->assertSee('654321');
    }

    public function test_otp_verification_fails_when_expired_or_invalid_and_succeeds_when_valid(): void
    {
        $residentRole = $this->createRole('Resident');

        $user = User::factory()->unverified()->create([
            'role_id' => $residentRole->role_id,
            'account_status' => 'Pending Approval',
            'otp_code' => '123456',
            'otp_expires_at' => now()->subMinute(),
        ]);

        // Expired OTP
        $expiredResponse = $this->actingAs($user)->post(route('otp.verify'), [
            'otp_code' => '123456',
        ]);
        $expiredResponse->assertSessionHasErrors('otp_code');
        $this->assertNull($user->fresh()->email_verified_at);

        // Resend generates fresh OTP and sends branded HTML mail
        Mail::fake();
        $resendResponse = $this->actingAs($user)->post(route('otp.resend'));
        $resendResponse->assertSessionHas('success');
        $user->refresh();
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $user->otp_code);
        $this->assertTrue($user->otp_expires_at->isFuture());

        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use ($user) {
            $html = $mail->render();
            $mail->assertSeeInHtml("Hello {$user->name},");
            $mail->assertSeeInText("Hello {$user->name}, Your e-Tugon verification code is: {$user->otp_code}. This code expires in 10 minutes.");

            return $mail->hasTo($user->email)
                && ! str_contains($html, '<img')
                && str_contains($html, $user->otp_code)
                && str_contains($html, 'Barangay Dahican, City of Mati');
        });

        // Wrong OTP
        $wrongOtp = $user->otp_code === '000000' ? '111111' : '000000';
        $wrongResponse = $this->actingAs($user)->post(route('otp.verify'), [
            'otp_code' => $wrongOtp,
        ]);
        $wrongResponse->assertSessionHasErrors('otp_code');

        // Valid OTP
        $validResponse = $this->actingAs($user)->post(route('otp.verify'), [
            'otp_code' => $user->otp_code,
        ]);
        $validResponse->assertRedirect(route('account.pending', absolute: false));

        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
        $this->assertNull($user->otp_code);
        $this->assertNull($user->otp_expires_at);
    }

    public function test_pending_approval_and_status_gates_in_dashboard_and_check_role(): void
    {
        $residentRole = $this->createRole('Resident');

        // 1. Unverified OTP user
        $otpUser = User::factory()->unverified()->create([
            'role_id' => $residentRole->role_id,
            'account_status' => 'Pending Approval',
            'otp_code' => '222333',
            'otp_expires_at' => now()->addMinutes(10),
        ]);

        $this->actingAs($otpUser)->get(route('dashboard'))->assertRedirect(route('otp.notice', absolute: false));
        $this->actingAs($otpUser)->get(route('resident.dashboard'))->assertRedirect(route('otp.notice', absolute: false));

        // 2. OTP verified, awaiting staff approval
        $pendingUser = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'account_status' => 'Pending Approval',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($pendingUser)->get(route('dashboard'))->assertRedirect(route('account.pending', absolute: false));
        $this->actingAs($pendingUser)->get(route('resident.dashboard'))->assertRedirect(route('account.pending', absolute: false));
        $this->actingAs($pendingUser)->get(route('account.pending'))->assertOk();

        // 3. Suspended or Inactive user is logged out and redirected to login with error
        $suspendedUser = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'account_status' => 'Suspended',
        ]);

        $this->actingAs($suspendedUser)
            ->get(route('resident.dashboard'))
            ->assertRedirect(route('login', absolute: false))
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $inactiveUser = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'account_status' => 'Inactive',
        ]);

        $this->actingAs($inactiveUser)
            ->get(route('dashboard'))
            ->assertRedirect(route('login', absolute: false))
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // 4. Home page shows Log Out button when authenticated
        $this->actingAs($pendingUser)
            ->get('/')
            ->assertOk()
            ->assertSee('Go to Dashboard')
            ->assertSee('Log Out');
    }

    public function test_staff_can_view_approve_and_reject_verified_pending_residents(): void
    {
        $staffRole = $this->createRole('Barangay Staff');
        $residentRole = $this->createRole('Resident');

        $staff = User::factory()->create([
            'role_id' => $staffRole->role_id,
            'account_status' => 'Active',
        ]);

        $verifiedPending = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'name' => 'Ana Reyes',
            'email' => 'ana@example.com',
            'contact_number' => '0917-111-2222',
            'purok' => 'Purok 2 - Proper',
            'purok_clearance_path' => 'clearances/ana.pdf',
            'account_status' => 'Pending Approval',
            'email_verified_at' => now(),
        ]);

        $unverifiedPending = User::factory()->unverified()->create([
            'role_id' => $residentRole->role_id,
            'name' => 'Unverified Resident',
            'account_status' => 'Pending Approval',
            'otp_code' => '999888',
            'otp_expires_at' => now()->addMinutes(10),
        ]);

        $toReject = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'name' => 'Fake Resident',
            'email' => 'fake@example.com',
            'account_status' => 'Pending Approval',
            'email_verified_at' => now(),
        ]);

        // Staff dashboard shows verified pending residents, not unverified OTP ones
        $staffResponse = $this->actingAs($staff)->get(route('staff.dashboard'));
        $staffResponse->assertOk();
        $staffResponse->assertSee('sticky top-0 z-20 bg-white/95 backdrop-blur-sm border-b border-gray-200', false);
        $staffResponse->assertSee('Ana Reyes');
        $staffResponse->assertSee('View Purok Clearance');
        $staffResponse->assertSee(route('staff.residents.clearance', $verifiedPending), false);
        $staffResponse->assertDontSee('storage/clearances/ana.pdf', false);
        $staffResponse->assertDontSee('Unverified Resident');

        // Non-staff resident cannot approve
        $this->actingAs($verifiedPending)
            ->patch(route('staff.residents.approve', $toReject))
            ->assertRedirect(route('account.pending', absolute: false));

        // Staff approves Ana Reyes
        $approveResponse = $this->actingAs($staff)->patch(route('staff.residents.approve', $verifiedPending));
        $approveResponse->assertRedirect();

        $this->assertSame('Active', $verifiedPending->fresh()->account_status);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $staff->id,
            'action' => 'RESIDENT_APPROVED',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $verifiedPending->id,
            'notification_type' => 'In-App',
        ]);
        $this->assertTrue(AuditLog::where('action', 'RESIDENT_APPROVED')->exists());
        $this->assertTrue(Notification::where('user_id', $verifiedPending->id)->exists());

        // Approved resident can now reach Resident Dashboard
        $this->actingAs($verifiedPending->fresh())->get(route('resident.dashboard'))->assertOk();

        // Staff rejects Fake Resident
        $rejectResponse = $this->actingAs($staff)->patch(route('staff.residents.reject', $toReject));
        $rejectResponse->assertRedirect();

        $this->assertSame('Suspended', $toReject->fresh()->account_status);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $staff->id,
            'action' => 'RESIDENT_REJECTED',
        ]);
    }
}
