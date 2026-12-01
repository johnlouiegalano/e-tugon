<?php

namespace Tests\Feature;

use App\Mail\OtpVerificationMail;
use App\Models\Assignment;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserRecycleBinTest extends TestCase
{
    use RefreshDatabase;

    private function seedRoles(): array
    {
        return [
            'admin' => Role::firstOrCreate(['role_name' => 'Administrator'], ['description' => 'System admin']),
            'staff' => Role::firstOrCreate(['role_name' => 'Barangay Staff'], ['description' => 'Barangay staff']),
            'tanod' => Role::firstOrCreate(['role_name' => 'Tanod / Crew'], ['description' => 'Tanod']),
            'resident' => Role::firstOrCreate(['role_name' => 'Resident'], ['description' => 'Resident']),
        ];
    }

    private function createPrimaryAdmin(Role $adminRole): User
    {
        Config::set('app.admin_email', 'etugon.official@gmail.com');

        return User::factory()->create([
            'role_id' => $adminRole->role_id,
            'name' => 'System Administrator',
            'email' => 'etugon.official@gmail.com',
            'account_status' => 'Active',
        ]);
    }

    public function test_admin_can_soft_delete_non_admin_user_and_primary_admin_is_protected(): void
    {
        $roles = $this->seedRoles();
        $admin = $this->createPrimaryAdmin($roles['admin']);

        $resident = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'name' => 'Juan Dela Cruz',
            'email' => 'juan@etugon.test',
            'account_status' => 'Active',
        ]);

        // Non-admin roles cannot access recycle bin routes.
        $this->actingAs($resident)->delete(route('admin.users.destroy', $resident))->assertForbidden();

        // Primary Admin cannot be soft-deleted.
        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertForbidden();
        $this->assertNull($admin->fresh()->deleted_at);

        // Admin moves resident to the 30-day Recycle Bin.
        $this->actingAs($admin)
            ->from(route('admin.dashboard'))
            ->delete(route('admin.users.destroy', $resident))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('users', ['id' => $resident->id]);
        $this->assertTrue(
            AuditLog::where('user_id', $admin->id)
                ->where('action', 'USER_MOVED_TO_BIN')
                ->where('details', 'like', '%juan@etugon.test%')
                ->exists()
        );

        // Soft-deleted user cannot log in.
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'juan@etugon.test',
            'password' => 'password',
            'privacy_accepted' => '1',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Admin dashboard displays the trashed user in the Recycle Bin card.
        $dashboard = $this->actingAs($admin)->get(route('admin.dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('Recycle Bin (30-Day Grace Period)');
        $dashboard->assertSee('Juan Dela Cruz');
        $dashboard->assertSee('days left');
        $dashboard->assertSee(route('admin.users.restore', $resident->id), false);
        $dashboard->assertSee(route('admin.users.forceDelete', $resident->id), false);
    }

    public function test_restored_active_user_receives_new_otp_and_is_blocked_until_otp_verified(): void
    {
        Mail::fake();

        $roles = $this->seedRoles();
        $admin = $this->createPrimaryAdmin($roles['admin']);

        $resident = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'name' => 'Maria Santos',
            'email' => 'maria.santos@etugon.test',
            'account_status' => 'Active',
            'email_verified_at' => now(),
        ]);

        $resident->delete();

        $response = $this->actingAs($admin)
            ->from(route('admin.dashboard'))
            ->post(route('admin.users.restore', $resident->id));

        $response
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('success', "Restored Maria Santos and sent a new 6-digit OTP to maria.santos@etugon.test.");

        $resident->refresh();
        $this->assertNull($resident->deleted_at);
        $this->assertNull($resident->email_verified_at);
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $resident->otp_code);
        $this->assertNotNull($resident->otp_expires_at);
        $this->assertTrue($resident->otp_expires_at->isFuture());

        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use ($resident) {
            return $mail->hasTo($resident->email) && $mail->otpCode === $resident->otp_code;
        });

        $this->assertTrue(
            AuditLog::where('user_id', $admin->id)
                ->where('action', 'USER_RESTORED')
                ->where('details', 'like', '%maria.santos@etugon.test%')
                ->exists()
        );

        // Restored user is blocked from dashboards until verifying the new OTP.
        $this->actingAs($resident)->get(route('dashboard'))->assertRedirect(route('otp.notice', absolute: false));
        $this->actingAs($resident)->get(route('resident.dashboard'))->assertRedirect(route('otp.notice', absolute: false));

        // Wrong OTP is rejected.
        $wrongOtp = $resident->otp_code === '000000' ? '111111' : '000000';
        $this->actingAs($resident)
            ->post(route('otp.verify'), ['otp_code' => $wrongOtp])
            ->assertSessionHasErrors('otp_code');
        $this->assertNull($resident->fresh()->email_verified_at);

        // Valid OTP verifies account and redirects straight to dashboard because account_status is Active.
        $this->actingAs($resident)
            ->post(route('otp.verify'), ['otp_code' => $resident->otp_code])
            ->assertRedirect(route('dashboard', absolute: false));

        $resident->refresh();
        $this->assertNotNull($resident->email_verified_at);
        $this->assertNull($resident->otp_code);
        $this->assertNull($resident->otp_expires_at);

        $this->actingAs($resident)->get(route('resident.dashboard'))->assertOk();
    }

    public function test_admin_can_force_delete_unlinked_user_and_handles_fk_constraints_and_30_day_pruning(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $roles = $this->seedRoles();
        $admin = $this->createPrimaryAdmin($roles['admin']);

        Storage::disk('local')->put('clearances/unlinked-clearance.pdf', '%PDF-1.4 test');
        Storage::disk('public')->put('avatars/unlinked-avatar.jpg', 'avatar-bytes');

        $unlinked = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'email' => 'unlinked@etugon.test',
            'purok_clearance_path' => 'clearances/unlinked-clearance.pdf',
            'avatar' => 'avatars/unlinked-avatar.jpg',
            'account_status' => 'Active',
        ]);
        $unlinked->delete();

        $this->actingAs($admin)
            ->from(route('admin.dashboard'))
            ->delete(route('admin.users.forceDelete', $unlinked->id))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $unlinked->id]);
        Storage::disk('local')->assertMissing('clearances/unlinked-clearance.pdf');
        Storage::disk('public')->assertMissing('avatars/unlinked-avatar.jpg');
        $this->assertTrue(
            AuditLog::where('user_id', $admin->id)
                ->where('action', 'USER_FORCE_DELETED')
                ->where('details', 'like', '%unlinked@etugon.test%')
                ->exists()
        );

        // User linked to historical assignment fails force-delete gracefully with friendly error.
        DB::statement('PRAGMA foreign_keys = ON');
        $staff = User::factory()->create(['role_id' => $roles['staff']->role_id, 'account_status' => 'Active']);
        $tanod = User::factory()->create(['role_id' => $roles['tanod']->role_id, 'account_status' => 'Active']);
        $category = Category::create(['category_name' => 'Drainage', 'description' => 'Drainage', 'is_active' => true]);
        $request = ServiceRequest::create([
            'resident_id' => $admin->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-99999',
            'title' => 'Clogged canal',
            'description' => 'Blocked canal',
            'location' => 'Purok 1',
            'contact_number' => '09171234567',
            'priority' => 'Medium',
            'is_offline_sync' => false,
            'status' => 'Assigned',
        ]);
        Assignment::create([
            'request_id' => $request->request_id,
            'assigned_to' => $tanod->id,
            'assigned_by' => $staff->id,
            'instructions' => 'Inspect site',
            'assignment_status' => 'Pending',
        ]);

        $tanod->delete();

        $this->actingAs($admin)
            ->from(route('admin.dashboard'))
            ->delete(route('admin.users.forceDelete', $tanod->id))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasErrors('user_delete');

        $this->assertNotNull(User::onlyTrashed()->find($tanod->id));

        // Prunable deletes records trashed >= 30 days ago (along with stored files) and keeps newer ones.
        Storage::disk('local')->put('clearances/expired-clearance.png', 'png-bytes');
        Storage::disk('public')->put('avatars/expired-avatar.png', 'avatar-bytes');

        $expiredUser = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'email' => 'expired@etugon.test',
            'purok_clearance_path' => 'clearances/expired-clearance.png',
            'avatar' => 'avatars/expired-avatar.png',
        ]);
        $recentUser = User::factory()->create(['role_id' => $roles['resident']->role_id, 'email' => 'recent@etugon.test']);

        DB::table('users')->where('id', $expiredUser->id)->update(['deleted_at' => now()->subDays(31)]);
        DB::table('users')->where('id', $recentUser->id)->update(['deleted_at' => now()->subDays(10)]);

        $this->artisan('model:prune')->assertExitCode(0);

        $this->assertDatabaseMissing('users', ['id' => $expiredUser->id]);
        Storage::disk('local')->assertMissing('clearances/expired-clearance.png');
        Storage::disk('public')->assertMissing('avatars/expired-avatar.png');
        $this->assertNotNull(User::onlyTrashed()->find($recentUser->id));
    }
}
