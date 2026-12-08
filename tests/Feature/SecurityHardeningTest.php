<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\Notification;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, Role> */
    private function seedRoles(): array
    {
        return [
            'admin'    => Role::firstOrCreate(['role_name' => 'Administrator'], ['description' => 'System administrator']),
            'official' => Role::firstOrCreate(['role_name' => 'Barangay Official'], ['description' => 'Barangay official']),
            'staff'    => Role::firstOrCreate(['role_name' => 'Barangay Staff'], ['description' => 'Barangay staff']),
            'tanod'    => Role::firstOrCreate(['role_name' => 'Tanod / Crew'], ['description' => 'Field crew']),
            'resident' => Role::firstOrCreate(['role_name' => 'Resident'], ['description' => 'Community resident']),
        ];
    }

    public function test_security_headers_are_present_on_public_and_authenticated_responses(): void
    {
        $roles = $this->seedRoles();
        $resident = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'account_status' => 'Active',
        ]);

        $responses = [
            $this->get('/'),
            $this->get(route('login')),
            $this->get(route('requests.track')),
            $this->actingAs($resident)->get(route('resident.dashboard')),
        ];

        foreach ($responses as $response) {
            $response->assertOk();
            $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
            $response->assertHeader('X-Content-Type-Options', 'nosniff');
            $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
            $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)');
        }
    }

    public function test_rate_limiting_protects_otp_password_reset_and_public_tracker(): void
    {
        $roles = $this->seedRoles();
        $unverifiedResident = User::factory()->unverified()->create([
            'role_id' => $roles['resident']->role_id,
            'account_status' => 'Pending Approval',
            'otp_code' => '654321',
            'otp_expires_at' => now()->addMinutes(10),
        ]);

        for ($i = 0; $i < 6; $i++) {
            $this->actingAs($unverifiedResident)
                ->post(route('otp.verify'), ['otp_code' => '000000'])
                ->assertSessionHasErrors('otp_code');
        }

        $this->actingAs($unverifiedResident)
            ->post(route('otp.verify'), ['otp_code' => '000000'])
            ->assertStatus(429);

        $this->post('/logout');

        for ($i = 0; $i < 6; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.10'])
                ->post(route('password.email'), ['email' => 'nonexistent@dahican.ph']);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.10'])
            ->post(route('password.email'), ['email' => 'nonexistent@dahican.ph'])
            ->assertStatus(429);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
            ->get('/track?ref[]=malformed')
            ->assertOk();

        for ($i = 1; $i <= 29; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
                ->get(route('requests.track', ['ref' => sprintf('ETG-2026-%05d', $i)]))
                ->assertOk();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
            ->get(route('requests.track', ['ref' => 'ETG-2026-99999']))
            ->assertStatus(429);
    }

    public function test_idor_resident_cannot_access_or_modify_another_residents_requests_or_notifications(): void
    {
        $roles = $this->seedRoles();

        $residentA = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'name' => 'Resident Alpha',
            'account_status' => 'Active',
        ]);
        $residentB = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'name' => 'Resident Bravo',
            'account_status' => 'Active',
        ]);
        $pendingResident = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'account_status' => 'Pending Approval',
            'email_verified_at' => now(),
        ]);

        $category = Category::create([
            'category_name' => 'Broken Streetlight',
            'description' => 'Streetlight issue',
            'is_active' => true,
        ]);

        $residentATicket = ServiceRequest::create([
            'resident_id' => $residentA->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00701',
            'title' => 'Private Alley Streetlight Outage',
            'description' => 'Resident A private concern',
            'location' => 'Purok 1',
            'contact_number' => '09171110001',
            'status' => 'Received',
        ]);

        $residentANotification = Notification::create([
            'user_id' => $residentA->id,
            'request_id' => $residentATicket->request_id,
            'message' => 'Private notification for Resident A.',
            'notification_type' => 'In-App',
            'is_read' => false,
        ]);

        $this->actingAs($residentB)
            ->get(route('resident.dashboard'))
            ->assertOk()
            ->assertDontSee('ETG-2026-00701')
            ->assertDontSee('Private Alley Streetlight Outage');

        $this->actingAs($residentB)
            ->get(route('requests.index'))
            ->assertOk()
            ->assertDontSee('ETG-2026-00701');

        $this->actingAs($residentB)
            ->patch(route('requests.updateStatus', $residentATicket), [
                'status' => 'Resolved',
                'remarks' => 'IDOR attempt',
            ])
            ->assertForbidden();

        $this->actingAs($residentB)
            ->post(route('requests.assign', $residentATicket), [
                'assigned_to' => $residentB->id,
                'priority' => 'High',
            ])
            ->assertForbidden();

        $this->assertSame('Received', $residentATicket->fresh()->status);

        $this->actingAs($residentB)
            ->post(route('notifications.read', $residentANotification))
            ->assertForbidden();

        $this->assertFalse((bool) $residentANotification->fresh()->is_read);

        Storage::fake('public');
        $this->actingAs($pendingResident)
            ->post(route('requests.store'), [
                'category_id' => $category->category_id,
                'title' => 'Bypass attempt',
                'description' => 'Trying to submit while Pending Approval',
                'location' => 'Purok 2',
                'latitude' => '6.921400',
                'longitude' => '126.254000',
                'contact_number' => '09171234567',
                'photo' => UploadedFile::fake()->image('before.jpg'),
            ])
            ->assertRedirect(route('account.pending', absolute: false));
    }

    public function test_idor_tanod_b_cannot_update_tanod_as_task_or_unassigned_or_locked_tickets(): void
    {
        Storage::fake('public');
        $roles = $this->seedRoles();

        $staff = User::factory()->create([
            'role_id' => $roles['staff']->role_id,
            'account_status' => 'Active',
        ]);
        $tanodA = User::factory()->create([
            'role_id' => $roles['tanod']->role_id,
            'name' => 'Tanod Alpha',
            'account_status' => 'Active',
        ]);
        $tanodB = User::factory()->create([
            'role_id' => $roles['tanod']->role_id,
            'name' => 'Tanod Bravo',
            'account_status' => 'Active',
        ]);
        $resident = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'account_status' => 'Active',
        ]);

        $category = Category::create([
            'category_name' => 'Clogged Drainage',
            'description' => 'Drainage concern',
            'is_active' => true,
        ]);

        $tanodATask = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00801',
            'title' => 'Canal Blockage Assigned to Tanod A',
            'description' => 'Needs clearing',
            'location' => 'Purok 2',
            'contact_number' => '09171110002',
            'status' => 'Assigned',
        ]);

        Assignment::create([
            'request_id' => $tanodATask->request_id,
            'assigned_to' => $tanodA->id,
            'assigned_by' => $staff->id,
            'assignment_status' => 'Assigned',
        ]);

        $unassignedTask = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00802',
            'title' => 'Unassigned Incoming Ticket',
            'description' => 'Awaiting dispatch',
            'location' => 'Purok 3',
            'contact_number' => '09171110003',
            'status' => 'Received',
        ]);

        $this->actingAs($tanodB)
            ->patch(route('requests.updateStatus', $tanodATask), [
                'status' => 'In Progress',
                'remarks' => 'Unauthorized takeover attempt',
            ])
            ->assertForbidden();

        $this->assertSame('Assigned', $tanodATask->fresh()->status);

        $this->actingAs($tanodB)
            ->patch(route('requests.updateStatus', $unassignedTask), [
                'status' => 'In Progress',
                'remarks' => 'Unauthorized unassigned update',
            ])
            ->assertForbidden();

        $this->assertSame('Received', $unassignedTask->fresh()->status);

        $this->actingAs($tanodB)
            ->get(route('tanod.dashboard'))
            ->assertOk()
            ->assertDontSee('ETG-2026-00801')
            ->assertDontSee('ETG-2026-00802');

        $this->actingAs($tanodB)
            ->get(route('requests.index'))
            ->assertOk()
            ->assertDontSee('ETG-2026-00801')
            ->assertDontSee('ETG-2026-00802');

        $this->actingAs($tanodA)
            ->patch(route('requests.updateStatus', $tanodATask), [
                'status' => 'Rejected',
                'remarks' => 'Attempted staff-only rejection',
            ])
            ->assertForbidden();

        $this->assertSame('Assigned', $tanodATask->fresh()->status);

        $this->actingAs($tanodA)
            ->patch(route('requests.updateStatus', $tanodATask), [
                'status' => 'Resolved',
                'remarks' => 'Cleared canal.',
                'after_photo' => UploadedFile::fake()->image('after.jpg'),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame('Resolved', $tanodATask->fresh()->status);

        $this->actingAs($tanodA)
            ->from(route('tanod.dashboard'))
            ->patch(route('requests.updateStatus', $tanodATask), [
                'status' => 'In Progress',
                'remarks' => 'Trying to reopen locked ticket',
            ])
            ->assertRedirect(route('tanod.dashboard'))
            ->assertSessionHasErrors('status');

        $this->assertSame('Resolved', $tanodATask->fresh()->status);
    }

    public function test_staff_cannot_delete_or_modify_system_admin_or_promote_users(): void
    {
        Config::set('app.admin_email', 'etugon.official@gmail.com');
        $roles = $this->seedRoles();

        $admin = User::factory()->create([
            'role_id' => $roles['admin']->role_id,
            'name' => 'Primary System Admin',
            'email' => 'etugon.official@gmail.com',
            'account_status' => 'Active',
        ]);
        $staff = User::factory()->create([
            'role_id' => $roles['staff']->role_id,
            'name' => 'Barangay Staff',
            'account_status' => 'Active',
        ]);
        $resident = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'account_status' => 'Active',
        ]);

        $this->actingAs($staff)->delete(route('admin.users.destroy', $admin))->assertForbidden();
        $this->actingAs($staff)->delete(route('admin.users.forceDelete', $admin->id))->assertForbidden();
        $this->actingAs($staff)->delete(route('admin.users.destroy', $resident))->assertForbidden();

        $this->actingAs($staff)
            ->patch(route('admin.users.update', $resident), [
                'role_id' => $roles['admin']->role_id,
                'account_status' => 'Active',
            ])
            ->assertForbidden();

        $this->actingAs($staff)->patch(route('staff.residents.approve', $admin))->assertForbidden();
        $this->actingAs($staff)->patch(route('staff.residents.reject', $admin))->assertForbidden();

        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertForbidden();
        $this->actingAs($admin)->delete('/profile', ['password' => 'password'])->assertForbidden();

        $this->actingAs($admin)
            ->from(route('admin.dashboard'))
            ->patch(route('admin.users.update', $admin), [
                'role_id' => $roles['staff']->role_id,
                'account_status' => 'Suspended',
            ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasErrors('user_update');

        $admin->refresh();
        $this->assertNull($admin->deleted_at);
        $this->assertSame($roles['admin']->role_id, $admin->role_id);
        $this->assertSame('Active', $admin->account_status);
    }

    public function test_file_uploads_enforce_strict_mimes_size_limits_and_safe_filenames(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $roles = $this->seedRoles();

        $resident = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'account_status' => 'Active',
        ]);
        $category = Category::create([
            'category_name' => 'Waste Collection',
            'description' => 'Garbage pickup',
            'is_active' => true,
        ]);

        $this->from('/register')
            ->post('/register', [
                'first_name' => 'Evil',
                'last_name' => 'Uploader',
                'contact_number' => '09171234567',
                'purok' => 'Purok 1',
                'purok_clearance' => UploadedFile::fake()->create('shell.php', 20, 'text/x-php'),
                'privacy_accepted' => '1',
                'email' => 'evil@dahican.ph',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors('purok_clearance');

        $this->actingAs($resident)
            ->from('/profile')
            ->patch('/profile', [
                'avatar' => UploadedFile::fake()->create('xss.svg', 20, 'image/svg+xml'),
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrors('avatar');

        $this->actingAs($resident)
            ->from('/profile')
            ->patch('/profile', [
                'avatar' => UploadedFile::fake()->image('huge.png')->size(2500),
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrors('avatar');

        $traversalPhoto = UploadedFile::fake()->image('../../evil-name.jpg');

        $this->actingAs($resident)
            ->from(route('resident.dashboard'))
            ->post(route('requests.store'), [
                'category_id' => $category->category_id,
                'title' => 'Safe upload test',
                'description' => 'Testing filename sanitization',
                'location' => 'Purok 1',
                'latitude' => '6.921400',
                'longitude' => '126.254000',
                'contact_number' => '09171234567',
                'photo' => $traversalPhoto,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('resident.dashboard'));

        $attachment = Attachment::firstOrFail();
        $this->assertSame('evil-name.jpg', $attachment->file_name);
        $this->assertStringStartsWith('attachments/requests/', $attachment->file_path);
        $this->assertStringNotContainsString('..', $attachment->file_path);
        Storage::disk('public')->assertExists($attachment->file_path);
    }

    public function test_private_purok_clearance_route_enforces_role_access_and_security_headers(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Config::set('app.admin_email', 'etugon.official@gmail.com');

        $roles = $this->seedRoles();

        $admin = User::factory()->create([
            'role_id' => $roles['admin']->role_id,
            'email' => 'etugon.official@gmail.com',
            'account_status' => 'Active',
        ]);
        $staff = User::factory()->create([
            'role_id' => $roles['staff']->role_id,
            'account_status' => 'Active',
        ]);
        $official = User::factory()->create([
            'role_id' => $roles['official']->role_id,
            'account_status' => 'Active',
        ]);
        $tanod = User::factory()->create([
            'role_id' => $roles['tanod']->role_id,
            'account_status' => 'Active',
        ]);
        $otherResident = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'account_status' => 'Active',
        ]);

        $clearanceFile = UploadedFile::fake()->create('clearance.pdf', 64, 'application/pdf');
        $storedPath = $clearanceFile->store('clearances', 'local');

        $targetResident = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'purok_clearance_path' => $storedPath,
            'account_status' => 'Pending Approval',
            'email_verified_at' => now(),
        ]);

        Storage::disk('local')->assertExists($storedPath);
        Storage::disk('public')->assertMissing($storedPath);

        $clearanceUrl = route('staff.residents.clearance', $targetResident);

        $this->getJson($clearanceUrl)->assertUnauthorized();
        $this->get($clearanceUrl)->assertRedirect(route('login', absolute: false));

        $this->actingAs($otherResident)->get($clearanceUrl)->assertForbidden();
        $this->actingAs($tanod)->get($clearanceUrl)->assertForbidden();
        $this->actingAs($official)->get($clearanceUrl)->assertForbidden();

        foreach ([$staff, $admin] as $authorizedViewer) {
            $okResponse = $this->actingAs($authorizedViewer)->get($clearanceUrl);
            $okResponse->assertOk();
            $okResponse->assertHeader('X-Content-Type-Options', 'nosniff');
            $okResponse->assertHeader('Content-Security-Policy', "default-src 'none'; img-src 'self'; sandbox");

            $cacheControl = (string) $okResponse->headers->get('Cache-Control');
            $this->assertStringContainsString('private', $cacheControl);
            $this->assertStringContainsString('no-store', $cacheControl);
        }

        Storage::disk('local')->delete($storedPath);
        $this->actingAs($staff)->get($clearanceUrl)->assertNotFound();
    }

    public function test_official_cannot_access_unmasked_requests_index_and_unverified_pending_or_suspended_users_cannot_use_profile_or_send_phone_otp(): void
    {
        Storage::fake('public');
        $roles = $this->seedRoles();

        $official = User::factory()->create([
            'role_id' => $roles['official']->role_id,
            'account_status' => 'Active',
        ]);

        $this->actingAs($official)
            ->get(route('requests.index'))
            ->assertForbidden();

        $otpUnverified = User::factory()->unverified()->create([
            'role_id' => $roles['resident']->role_id,
            'account_status' => 'Pending Approval',
            'otp_code' => '123456',
            'otp_expires_at' => now()->addMinutes(10),
        ]);

        $this->actingAs($otpUnverified)
            ->get(route('profile.edit'))
            ->assertRedirect(route('otp.notice', absolute: false));

        $this->actingAs($otpUnverified)
            ->post(route('profile.phone.send-otp'), ['new_contact_number' => '09182223333'])
            ->assertRedirect(route('otp.notice', absolute: false));

        $pendingResident = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'account_status' => 'Pending Approval',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($pendingResident)
            ->patch(route('profile.update'), [
                'avatar' => UploadedFile::fake()->image('pending.jpg'),
            ])
            ->assertRedirect(route('account.pending', absolute: false));

        $this->actingAs($pendingResident)
            ->post(route('profile.phone.send-otp'), ['new_contact_number' => '09182223333'])
            ->assertRedirect(route('account.pending', absolute: false));

        $suspendedResident = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'account_status' => 'Suspended',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($suspendedResident)
            ->post(route('profile.phone.send-otp'), ['new_contact_number' => '09182223333'])
            ->assertRedirect(route('login', absolute: false));

        $this->assertGuest();
        $this->assertDatabaseCount('notifications', 0);
        $this->assertSame([], Storage::disk('public')->allFiles('avatars'));
    }

    public function test_sessions_are_purged_on_password_update_and_admin_suspension_or_deletion_and_leaflet_popups_use_text_content(): void
    {
        Config::set('app.admin_email', 'etugon.official@gmail.com');
        $roles = $this->seedRoles();

        $admin = User::factory()->create([
            'role_id' => $roles['admin']->role_id,
            'email' => 'etugon.official@gmail.com',
            'account_status' => 'Active',
        ]);
        $staff = User::factory()->create([
            'role_id' => $roles['staff']->role_id,
            'account_status' => 'Active',
        ]);
        $residentA = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'account_status' => 'Active',
        ]);
        $residentB = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'account_status' => 'Active',
        ]);
        $residentC = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'account_status' => 'Active',
        ]);

        foreach ([
            ['id' => 'sess-res-a', 'user_id' => $residentA->id],
            ['id' => 'sess-res-b', 'user_id' => $residentB->id],
            ['id' => 'sess-res-c', 'user_id' => $residentC->id],
        ] as $row) {
            DB::table('sessions')->insert([
                'id' => $row['id'],
                'user_id' => $row['user_id'],
                'ip_address' => '127.0.0.1',
                'user_agent' => 'PHPUnit',
                'payload' => 'dGVzdA==',
                'last_activity' => now()->timestamp,
            ]);
        }

        $this->actingAs($residentA)
            ->from('/profile')
            ->put(route('password.update'), [
                'current_password' => 'password',
                'password' => 'UpdatedPass!2026',
                'password_confirmation' => 'UpdatedPass!2026',
            ])
            ->assertRedirect('/profile');

        $this->assertDatabaseMissing('sessions', ['id' => 'sess-res-a']);

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $residentB), [
                'role_id' => $roles['resident']->role_id,
                'account_status' => 'Suspended',
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('sessions', ['id' => 'sess-res-b']);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $residentC))
            ->assertRedirect();

        $this->assertDatabaseMissing('sessions', ['id' => 'sess-res-c']);

        $staffHtml = $this->actingAs($staff)->get(route('staff.dashboard'))->getContent();
        $this->assertIsString($staffHtml);
        $this->assertStringContainsString('el.textContent = popupLabel;', $staffHtml);
        $this->assertStringContainsString('sandbox=""', $staffHtml);

        $residentHtml = $this->actingAs($residentA->fresh())->get(route('resident.dashboard'))->getContent();
        $this->assertIsString($residentHtml);
        $this->assertStringContainsString('el.textContent = `${this.selectedTicket.reference_number} • ${this.selectedTicket.location}`;', $residentHtml);
    }
}
