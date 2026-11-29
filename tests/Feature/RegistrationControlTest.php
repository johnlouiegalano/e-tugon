<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Services\RegistrationControlService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrationControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Config::set('app.admin_email', 'etugon.official@gmail.com');
    }

    /**
     * @return array{admin: User, resident: User, staff: User, tanod: User, official: User}
     */
    private function createUsersForAllRoles(): array
    {
        $roles = [
            'admin' => Role::firstOrCreate(['role_name' => 'Administrator'], ['description' => 'System administrator']),
            'resident' => Role::firstOrCreate(['role_name' => 'Resident'], ['description' => 'Community resident']),
            'staff' => Role::firstOrCreate(['role_name' => 'Barangay Staff'], ['description' => 'Barangay staff']),
            'tanod' => Role::firstOrCreate(['role_name' => 'Tanod / Crew'], ['description' => 'Field crew']),
            'official' => Role::firstOrCreate(['role_name' => 'Barangay Official'], ['description' => 'Barangay official']),
        ];

        return [
            'admin' => User::factory()->create([
                'role_id' => $roles['admin']->role_id,
                'name' => 'System Administrator',
                'email' => 'etugon.official@gmail.com',
                'account_status' => 'Active',
            ]),
            'resident' => User::factory()->create([
                'role_id' => $roles['resident']->role_id,
                'account_status' => 'Active',
            ]),
            'staff' => User::factory()->create([
                'role_id' => $roles['staff']->role_id,
                'account_status' => 'Active',
            ]),
            'tanod' => User::factory()->create([
                'role_id' => $roles['tanod']->role_id,
                'account_status' => 'Active',
            ]),
            'official' => User::factory()->create([
                'role_id' => $roles['official']->role_id,
                'account_status' => 'Active',
            ]),
        ];
    }

    public function test_system_admin_can_pause_and_reopen_registration_and_audit_log_records_actions(): void
    {
        $users = $this->createUsersForAllRoles();
        $admin = $users['admin'];
        $service = app(RegistrationControlService::class);

        $this->assertFalse($service->isPaused());
        $this->assertSame(RegistrationControlService::DEFAULT_MESSAGE, $service->getState()['message']);

        $initialDashboard = $this->actingAs($admin)->get(route('admin.dashboard'));
        $initialDashboard->assertOk();
        $initialDashboard->assertSee('Temporary Registration Restriction');
        $initialDashboard->assertSee('Registration Open');
        $initialDashboard->assertSee('Pause New Registrations');
        $initialDashboard->assertSee('Confirm & Pause Registration');
        $initialDashboard->assertSee('openRegistrationModal($el, true)', false);
        $initialDashboard->assertDontSee('onsubmit="return confirm(', false);
        $initialDashboard->assertDontSee('New resident registration is temporarily paused — existing users may continue signing in normally.');

        $customMessage = 'New resident account verification is temporarily paused until Monday 8:00 AM while Barangay Dahican updates Purok records.';

        $this->actingAs($admin)
            ->from(route('admin.dashboard'))
            ->post(route('admin.registration.toggle'), [
                'paused' => true,
                'message' => $customMessage,
            ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('success');

        Storage::disk('local')->assertExists('registration_control.json');
        $this->assertTrue($service->isPaused());
        $state = $service->getState();
        $this->assertTrue($state['paused']);
        $this->assertSame($customMessage, $state['message']);
        $this->assertSame('System Administrator', $state['updated_by']);
        $this->assertNotNull($state['updated_at']);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'REGISTRATION_PAUSED',
        ]);

        $pausedDashboard = $this->actingAs($admin)->get(route('admin.dashboard'));
        $pausedDashboard->assertOk();
        $pausedDashboard->assertSee('Registration Paused');
        $pausedDashboard->assertSee('New resident registration is temporarily paused — existing users may continue signing in normally.');
        $pausedDashboard->assertSee($customMessage);
        $pausedDashboard->assertSee('Reopen Registration');
        $pausedDashboard->assertSee('Confirm & Reopen Registration');
        $pausedDashboard->assertSee('openRegistrationModal($el, false)', false);

        $this->actingAs($admin)
            ->from(route('admin.dashboard'))
            ->post(route('admin.registration.toggle'), [
                'paused' => false,
                'message' => $customMessage,
            ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('success');

        $this->assertFalse($service->isPaused());
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'REGISTRATION_REOPENED',
        ]);
        $this->assertSame(2, AuditLog::whereIn('action', ['REGISTRATION_PAUSED', 'REGISTRATION_REOPENED'])->count());
    }

    public function test_non_admin_roles_receive_403_when_attempting_to_toggle_registration(): void
    {
        $users = $this->createUsersForAllRoles();
        $service = app(RegistrationControlService::class);

        $adminRole = Role::where('role_name', 'Administrator')->firstOrFail();
        $secondaryAdmin = User::factory()->create([
            'role_id' => $adminRole->role_id,
            'email' => 'secondary-admin@etugon.test',
            'account_status' => 'Active',
        ]);

        $nonAdmins = [
            $users['resident'],
            $users['staff'],
            $users['tanod'],
            $users['official'],
            $secondaryAdmin,
        ];

        foreach ($nonAdmins as $user) {
            $this->actingAs($user)
                ->post(route('admin.registration.toggle'), [
                    'paused' => true,
                    'message' => 'Unauthorized pause attempt',
                ])
                ->assertForbidden();
        }

        $this->assertFalse($service->isPaused());

        $service->pause('Admin-paused registration window.', 'System Administrator');

        foreach ($nonAdmins as $user) {
            $this->actingAs($user)
                ->post(route('admin.registration.toggle'), [
                    'paused' => false,
                ])
                ->assertForbidden();
        }

        $this->assertTrue($service->isPaused());
    }

    public function test_get_and_post_register_are_restricted_when_paused_and_work_again_when_reopened(): void
    {
        Storage::fake('public');
        Mail::fake();

        $this->createUsersForAllRoles();
        $service = app(RegistrationControlService::class);
        $customMessage = 'Registration is temporarily closed for holiday Purok Clearance audit. Existing residents can log in normally.';

        $service->pause($customMessage, 'System Administrator');

        $getResponse = $this->get('/register');
        $getResponse->assertStatus(503);
        $getResponse->assertSee('REGISTRATION PAUSED');
        $getResponse->assertSee('New Resident Registration Temporarily Paused');
        $getResponse->assertSee($customMessage);
        $getResponse->assertSee('Portal Login');
        $getResponse->assertSee('href="' . route('login') . '"', false);
        $getResponse->assertSee('← Back to Home');
        $getResponse->assertSee('href="' . url('/') . '"', false);
        $getResponse->assertDontSee('id="register-form"', false);

        $postResponse = $this->post('/register', [
            'first_name' => 'Pedro',
            'middle_name' => 'Reyes',
            'last_name' => 'Penduko',
            'contact_number' => '09178889999',
            'purok' => 'Purok 2 - Proper',
            'purok_clearance' => UploadedFile::fake()->image('clearance.jpg'),
            'privacy_accepted' => '1',
            'email' => 'pedro.blocked@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $postResponse->assertStatus(503);
        $postResponse->assertSee('REGISTRATION PAUSED');
        $postResponse->assertSee($customMessage);
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'pedro.blocked@example.com']);
        $this->assertSame([], Storage::disk('public')->allFiles('clearances'));
        Mail::assertNothingSent();

        // Reopen registration and confirm sign-up works normally again.
        $service->reopen('System Administrator');

        $this->get('/register')
            ->assertOk()
            ->assertSee('Resident Registration')
            ->assertSee('id="register-form"', false);

        $reopenedPost = $this->post('/register', [
            'first_name' => 'Pedro',
            'middle_name' => 'Reyes',
            'last_name' => 'Penduko',
            'contact_number' => '09178889999',
            'purok' => 'Purok 2 - Proper',
            'purok_clearance' => UploadedFile::fake()->image('clearance.jpg'),
            'privacy_accepted' => '1',
            'email' => 'pedro.reopened@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $reopenedPost->assertRedirect(route('otp.notice', absolute: false));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'pedro.reopened@example.com']);
    }

    public function test_login_public_pages_and_existing_user_dashboards_remain_fully_accessible_when_registration_is_paused(): void
    {
        $users = $this->createUsersForAllRoles();

        app(RegistrationControlService::class)->pause(
            'New sign-ups are paused, but existing accounts remain active.',
            'System Administrator'
        );

        // Public guest pages remain accessible.
        $this->get('/')->assertOk();
        $this->get('/track')->assertOk();
        $this->get('/login')->assertOk();

        // Existing Resident can log in via POST /login and access Resident Dashboard.
        $this->post('/login', [
            'email' => $users['resident']->email,
            'password' => 'password',
            'privacy_accepted' => '1',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($users['resident']);
        $this->get('/resident/dashboard')->assertOk();
        $this->post('/logout')->assertRedirect('/');

        // Existing Barangay Staff can log in via POST /login and access Staff Dashboard.
        $this->post('/login', [
            'email' => $users['staff']->email,
            'password' => 'password',
            'privacy_accepted' => '1',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($users['staff']);
        $this->get('/staff/dashboard')->assertOk();
        $this->post('/logout')->assertRedirect('/');

        // Tanod, Official, and Administrator dashboards also stay 100% accessible.
        $this->actingAs($users['tanod'])->get('/tanod/dashboard')->assertOk();
        $this->actingAs($users['official'])->get('/official/dashboard')->assertOk();
        $this->actingAs($users['admin'])->get('/admin/dashboard')->assertOk();
    }
}
