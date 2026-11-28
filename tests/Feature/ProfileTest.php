<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create([
            'contact_number' => '09171234567',
        ]);

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
        $response->assertSee('Account Profile');
        $response->assertSee('Back to Dashboard');
        $response->assertSee('Verified name and email are locked and cannot be changed.');
        $response->assertSee('Verified mobile number is locked. Use Change Number to verify a new number via SMS.');
        $response->assertSee('Change / Verify Number');
        $response->assertSee('Send SMS Code');
        $response->assertSee('readonly', false);
        $response->assertSee('disabled', false);
        $response->assertSee('id="contact-counter"', false);
        $response->assertSee('placeholder="e.g. 09987654321"', false);
        $response->assertSee('11-digit PH mobile (09... or +639...).');
    }

    public function test_profile_information_can_be_updated_while_contact_number_stays_locked(): void
    {
        $user = User::factory()->create([
            'contact_number' => '09171112222',
        ]);
        $originalName = $user->name;
        $originalEmail = $user->email;
        $originalContactNumber = $user->contact_number;
        $originalVerifiedAt = $user->email_verified_at;

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'contact_number' => '0917-555-1234',
                'purok' => 'Purok 2 - Proper',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame($originalName, $user->name);
        $this->assertSame($originalEmail, $user->email);
        $this->assertSame($originalContactNumber, $user->contact_number);
        $this->assertSame('Purok 2 - Proper', $user->purok);
        $this->assertEquals($originalVerifiedAt, $user->email_verified_at);
    }

    public function test_locked_name_email_and_contact_number_cannot_be_changed_via_profile_update(): void
    {
        $user = User::factory()->create([
            'contact_number' => '09171112222',
        ]);
        $originalName = $user->name;
        $originalEmail = $user->email;

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Tampered Name',
                'email' => 'tampered@example.com',
                'contact_number' => '0917-889-4521',
                'purok' => 'Purok 3 - Riverside',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame($originalName, $user->name);
        $this->assertSame($originalEmail, $user->email);
        $this->assertSame('09171112222', $user->contact_number);
        $this->assertSame('Purok 3 - Riverside', $user->purok);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_profile_purok_validation_rules_apply_and_null_contact_number_is_ignored(): void
    {
        $user = User::factory()->create([
            'contact_number' => '09171112222',
            'purok' => 'Purok 1',
        ]);

        // Oversized Purok fails validation while contact_number stays untouched
        $invalidResponse = $this
            ->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'contact_number' => '09189990000',
                'purok' => str_repeat('a', 51),
            ]);

        $invalidResponse
            ->assertSessionHasErrors(['purok'])
            ->assertRedirect('/profile');

        // Nullable purok is accepted cleanly without wiping locked contact_number
        $nullResponse = $this
            ->actingAs($user)
            ->patch('/profile', [
                'contact_number' => null,
                'purok' => null,
            ]);

        $nullResponse
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();
        $this->assertSame('09171112222', $user->contact_number);
        $this->assertNull($user->purok);
    }

    public function test_send_phone_otp_normalizes_plus63_rejects_invalid_or_unchanged_numbers_and_triggers_sms_gateway(): void
    {
        $user = User::factory()->create([
            'contact_number' => '09171112222',
        ]);

        // Same as current verified number is rejected
        $this->actingAs($user)
            ->from('/profile')
            ->post(route('profile.phone.send-otp'), [
                'new_contact_number' => '+63 917-111-2222',
            ])
            ->assertSessionHasErrors('new_contact_number')
            ->assertRedirect('/profile');

        // Invalid Philippine mobile formats are rejected before sending SMS
        $invalidNumbers = [
            '123456',
            '0917123456',
            '091712345678',
            '08171234567',
            '+638171234567',
        ];

        foreach ($invalidNumbers as $invalidNumber) {
            $this->actingAs($user)
                ->from('/profile')
                ->post(route('profile.phone.send-otp'), [
                    'new_contact_number' => $invalidNumber,
                ])
                ->assertSessionHasErrors([
                    'new_contact_number' => 'Contact number must be an 11-digit Philippine mobile number starting with 09 (or +639).',
                ])
                ->assertRedirect('/profile');
        }

        // 7th request within 1 minute hits throttle:6,1 rate limit
        $this->actingAs($user)
            ->from('/profile')
            ->post(route('profile.phone.send-otp'), [
                'new_contact_number' => '639171234567',
            ])
            ->assertTooManyRequests();

        // Advance past the 1-minute rate-limit window to verify remaining invalid cases and valid OTP dispatch
        $this->travel(61)->seconds();

        foreach (['639171234567', '0917abc4567'] as $invalidNumber) {
            $this->actingAs($user)
                ->from('/profile')
                ->post(route('profile.phone.send-otp'), [
                    'new_contact_number' => $invalidNumber,
                ])
                ->assertSessionHasErrors([
                    'new_contact_number' => 'Contact number must be an 11-digit Philippine mobile number starting with 09 (or +639).',
                ])
                ->assertRedirect('/profile');
        }

        $this->assertDatabaseCount('notifications', 0);

        // Valid +63 formatted number normalizes to 09XXXXXXXXX, stores hashed OTP in session, and triggers SmsGatewayService
        $sendResponse = $this
            ->actingAs($user)
            ->from('/profile')
            ->post(route('profile.phone.send-otp'), [
                'new_contact_number' => '+63 997-324-3678',
            ]);

        $sendResponse
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'phone-otp-sent')
            ->assertSessionHas('pending_phone_verification');

        $pending = session('pending_phone_verification');
        $this->assertIsArray($pending);
        $this->assertSame('09973243678', $pending['number']);
        $this->assertNotEmpty($pending['otp_hash']);
        $this->assertGreaterThan(now()->timestamp, $pending['expires_at']);
        $this->assertSame('09171112222', $user->fresh()->contact_number);

        $smsNotification = Notification::where('user_id', $user->id)
            ->where('notification_type', 'SMS')
            ->latest('notification_id')
            ->first();

        $this->assertNotNull($smsNotification);
        $this->assertSame('09973243678', $smsNotification->recipient_contact);
        $this->assertMatchesRegularExpression(
            '/^e-Tugon Verification: Your 6-digit mobile number change code is (\d{6})\. Valid for 10 minutes\.$/',
            $smsNotification->message
        );

        preg_match('/(\d{6})/', $smsNotification->message, $matches);
        $otp = $matches[1];

        $this->assertTrue(Hash::check($otp, $pending['otp_hash']));
        $this->assertStringNotContainsString($otp, $sendResponse->getContent());
    }

    public function test_verify_phone_otp_updates_contact_number_logs_audit_and_rejects_wrong_or_expired_otps(): void
    {
        $user = User::factory()->create([
            'contact_number' => '09171112222',
        ]);

        // Rejects verify attempt when no pending verification exists in session
        $this->actingAs($user)
            ->from('/profile')
            ->post(route('profile.phone.verify-otp'), [
                'otp_code' => '123456',
            ])
            ->assertSessionHasErrors('otp_code')
            ->assertRedirect('/profile');

        // Send OTP to start verification
        $this->actingAs($user)
            ->from('/profile')
            ->post(route('profile.phone.send-otp'), [
                'new_contact_number' => '0918-222-3333',
            ])
            ->assertSessionHas('status', 'phone-otp-sent');

        // Step B renders automatically when pending verification is active
        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertSee('Verify & Update Number');

        $smsNotification = Notification::where('user_id', $user->id)
            ->where('notification_type', 'SMS')
            ->latest('notification_id')
            ->firstOrFail();

        preg_match('/(\d{6})/', $smsNotification->message, $matches);
        $validOtp = $matches[1];
        $wrongOtp = $validOtp === '000000' ? '999999' : '000000';

        // Rejects wrong 6-digit OTP without updating contact_number
        $this->actingAs($user)
            ->from('/profile')
            ->post(route('profile.phone.verify-otp'), [
                'otp_code' => $wrongOtp,
            ])
            ->assertSessionHasErrors('otp_code')
            ->assertRedirect('/profile');

        $this->assertSame('09171112222', $user->fresh()->contact_number);
        $this->assertDatabaseMissing('audit_logs', [
            'user_id' => $user->id,
            'action' => 'MOBILE_NUMBER_UPDATED',
        ]);

        // Valid 6-digit OTP updates contact_number, clears pending session, and records AuditLog
        $verifyResponse = $this
            ->actingAs($user)
            ->from('/profile')
            ->post(route('profile.phone.verify-otp'), [
                'otp_code' => $validOtp,
            ]);

        $verifyResponse
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'phone-updated')
            ->assertSessionMissing('pending_phone_verification');

        $this->assertSame('09182223333', $user->fresh()->contact_number);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'MOBILE_NUMBER_UPDATED',
            'details' => 'Verified and updated mobile number to 0918****333.',
        ]);

        // Expired OTP in session is rejected and cleared
        $expiredOtp = '654321';
        $this->actingAs($user)
            ->withSession([
                'pending_phone_verification' => [
                    'user_id' => $user->id,
                    'number' => '09194445555',
                    'otp_hash' => Hash::make($expiredOtp),
                    'expires_at' => now()->subMinute()->timestamp,
                ],
            ])
            ->from('/profile')
            ->post(route('profile.phone.verify-otp'), [
                'otp_code' => $expiredOtp,
            ])
            ->assertSessionHasErrors('otp_code')
            ->assertSessionMissing('pending_phone_verification')
            ->assertRedirect('/profile');

        $this->assertSame('09182223333', $user->fresh()->contact_number);
    }

    public function test_resident_request_intake_locks_verified_contact_number_with_profile_link_and_allows_empty_fallback(): void
    {
        $residentRole = Role::firstOrCreate(
            ['role_name' => 'Resident'],
            ['description' => 'Community resident']
        );

        Category::create([
            'category_name' => 'Broken Streetlight',
            'description' => 'Streetlight issue',
            'is_active' => true,
        ]);

        $residentWithPhone = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'contact_number' => '09178894521',
            'account_status' => 'Active',
        ]);

        $lockedResponse = $this->actingAs($residentWithPhone)->get(route('resident.dashboard'));
        $lockedResponse->assertOk();
        $lockedResponse->assertSee('value="09178894521"', false);
        $lockedResponse->assertSee('bg-slate-100 text-slate-600', false);
        $lockedResponse->assertSee('Change via Profile');
        $lockedResponse->assertSee(route('profile.edit'), false);

        $residentWithoutPhone = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'contact_number' => null,
            'account_status' => 'Active',
        ]);

        $editableResponse = $this->actingAs($residentWithoutPhone)->get(route('resident.dashboard'));
        $editableResponse->assertOk();
        $editableResponse->assertDontSee('Change via Profile');
        $editableResponse->assertSee('11-digit PH mobile (09... or +639...).');
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $this->assertNull(User::find($user->id));
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_profile_renders_hero_card_initials_fallback_and_three_tab_switcher(): void
    {
        $user = User::factory()->create([
            'name' => 'Maria Clara',
            'email' => 'maria@dahican.ph',
            'purok' => 'Purok 4',
            'account_status' => 'Active',
        ]);

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
        $response->assertSee('Personal Information');
        $response->assertSee('Update Password');
        $response->assertSee('Delete Account');
        $response->assertSee('MC');
        $response->assertSee('Purok 4');
        $response->assertSee('Active');
        $response->assertDontSee('<span class="text-etugon-blue/50">&bull;</span>', false);
        $response->assertSee('from-[#1A2F65] to-[#3F6AAE]', false);
        $response->assertSee('enctype="multipart/form-data"', false);
        $response->assertSee("x-data=\"{ tab: 'info' }\"", false);

        // Password update error selects the password tab initially.
        $passwordErrorResponse = $this
            ->actingAs($user)
            ->from('/profile')
            ->followingRedirects()
            ->put('/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ]);
        $passwordErrorResponse->assertSee("x-data=\"{ tab: 'password' }\"", false);

        // Deletion error selects the delete tab initially.
        $deleteErrorResponse = $this
            ->actingAs($user)
            ->from('/profile')
            ->followingRedirects()
            ->delete('/profile', ['password' => 'wrong-password']);
        $deleteErrorResponse->assertSee("x-data=\"{ tab: 'delete' }\"", false);

        // Successful password update flashes status 'password-updated' and selects the password tab.
        $passwordUpdatedResponse = $this
            ->actingAs($user)
            ->from('/profile')
            ->followingRedirects()
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ]);
        $passwordUpdatedResponse->assertSee("x-data=\"{ tab: 'password' }\"", false);
    }

    public function test_user_can_upload_replace_and_remove_profile_avatar(): void
    {
        Storage::fake('public');

        $user = User::factory()->create([
            'name' => 'Pedro Penduko',
        ]);

        $this->assertNull($user->avatar_url);

        // Upload initial avatar
        $firstAvatar = UploadedFile::fake()->image('first-avatar.png', 200, 200);

        $uploadResponse = $this
            ->actingAs($user)
            ->patch('/profile', [
                'avatar' => $firstAvatar,
                'contact_number' => '09171234567',
                'purok' => 'Purok 1',
            ]);

        $uploadResponse
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();
        $firstPath = $user->avatar;

        $this->assertNotNull($firstPath);
        $this->assertStringStartsWith('avatars/', $firstPath);
        $this->assertSame(asset('storage/' . $firstPath), $user->avatar_url);
        Storage::disk('public')->assertExists($firstPath);

        // Replace with a new avatar and verify old file is deleted
        $secondAvatar = UploadedFile::fake()->image('second-avatar.jpg', 200, 200);

        $replaceResponse = $this
            ->actingAs($user)
            ->patch('/profile', [
                'avatar' => $secondAvatar,
            ]);

        $replaceResponse
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();
        $secondPath = $user->avatar;

        $this->assertNotNull($secondPath);
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        // Non-image upload is rejected
        $invalidFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
        $this->actingAs($user)
            ->from('/profile')
            ->patch('/profile', ['avatar' => $invalidFile])
            ->assertSessionHasErrors('avatar')
            ->assertRedirect('/profile');

        // Remove avatar deletes file and resets avatar & avatar_url to null
        $removeResponse = $this
            ->actingAs($user)
            ->patch('/profile', [
                'remove_avatar' => '1',
            ]);

        $removeResponse
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();
        $this->assertNull($user->avatar);
        $this->assertNull($user->avatar_url);
        Storage::disk('public')->assertMissing($secondPath);
    }

    public function test_system_administrator_cannot_delete_own_account_and_delete_tab_is_hidden(): void
    {
        Config::set('app.admin_email', 'etugon.official@gmail.com');

        $adminRole = Role::firstOrCreate(
            ['role_name' => 'Administrator'],
            ['description' => 'System administrator']
        );

        $residentRole = Role::firstOrCreate(
            ['role_name' => 'Resident'],
            ['description' => 'Resident account']
        );

        $admin = User::factory()->create([
            'role_id' => $adminRole->role_id,
            'name' => 'System Administrator',
            'email' => 'etugon.official@gmail.com',
        ]);

        // System Administrator profile shows only Personal Information and Update Password tabs.
        $profileResponse = $this
            ->actingAs($admin)
            ->get('/profile');

        $profileResponse->assertOk();
        $profileResponse->assertSee('Personal Information');
        $profileResponse->assertSee('Update Password');
        $profileResponse->assertDontSee('Delete Account');
        $profileResponse->assertDontSee('confirm-user-deletion');

        // Direct DELETE /profile request is blocked with 403 without logging out or deleting the account.
        $deleteResponse = $this
            ->actingAs($admin)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $deleteResponse->assertForbidden();
        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'deleted_at' => null,
        ]);
        $this->assertNotNull(User::find($admin->id));

        // Account with Administrator role alone is also protected even if email differs from config.
        $roleOnlyAdmin = User::factory()->create([
            'role_id' => $adminRole->role_id,
            'email' => 'role-admin@example.com',
        ]);

        $this->actingAs($roleOnlyAdmin)
            ->get('/profile')
            ->assertOk()
            ->assertDontSee('Delete Account');

        $this->actingAs($roleOnlyAdmin)
            ->delete('/profile', ['password' => 'wrong-password'])
            ->assertForbidden();

        $this->assertAuthenticatedAs($roleOnlyAdmin);
        $this->assertDatabaseHas('users', [
            'id' => $roleOnlyAdmin->id,
            'deleted_at' => null,
        ]);

        // Account matching configured admin_email (case-insensitive) is also protected even before password validation.
        Config::set('app.admin_email', 'primary.admin@example.com');

        $emailProtectedUser = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'email' => 'PRIMARY.ADMIN@example.com',
        ]);

        $this->actingAs($emailProtectedUser)
            ->get('/profile')
            ->assertOk()
            ->assertDontSee('Delete Account');

        $this->actingAs($emailProtectedUser)
            ->delete('/profile', ['password' => 'wrong-password'])
            ->assertForbidden();

        $this->assertAuthenticatedAs($emailProtectedUser);
        $this->assertDatabaseHas('users', [
            'id' => $emailProtectedUser->id,
            'deleted_at' => null,
        ]);

        // Non-admin users still see the Delete Account tab and can delete their accounts normally.
        $resident = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'email' => 'resident@example.com',
        ]);

        $this->actingAs($resident)
            ->get('/profile')
            ->assertOk()
            ->assertSee('Delete Account');

        $residentDeleteResponse = $this
            ->actingAs($resident)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $residentDeleteResponse
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertSoftDeleted('users', ['id' => $resident->id]);
    }
}
