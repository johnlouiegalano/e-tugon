<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Services\MaintenanceModeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MaintenanceModeTest extends TestCase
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

    public function test_system_admin_can_enable_and_disable_maintenance_mode_and_audit_log_records_actions(): void
    {
        $users = $this->createUsersForAllRoles();
        $admin = $users['admin'];
        $service = app(MaintenanceModeService::class);

        $this->assertFalse($service->isEnabled());

        $initialDashboard = $this->actingAs($admin)->get(route('admin.dashboard'));
        $initialDashboard->assertOk();
        $initialDashboard->assertSee('System');
        $initialDashboard->assertSee('Maintenance Mode');
        $initialDashboard->assertSee('OFF');
        $initialDashboard->assertSee('System Online');
        $initialDashboard->assertSee('Enable Maintenance Mode');
        $initialDashboard->assertSee('Confirm & Enable Maintenance');
        $initialDashboard->assertSee('openMaintenanceModal($el, true)', false);
        $initialDashboard->assertDontSee('onsubmit="return confirm(', false);
        $initialDashboard->assertDontSee('System Maintenance Mode is currently active');

        $customMessage = 'Scheduled e-Tugon database upgrade from 10:00 PM to 11:30 PM.';

        $this->actingAs($admin)
            ->from(route('admin.dashboard'))
            ->post(route('admin.maintenance.toggle'), [
                'enabled' => true,
                'message' => $customMessage,
            ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('success');

        Storage::disk('local')->assertExists('maintenance_mode.json');
        $this->assertTrue($service->isEnabled());
        $state = $service->getState();
        $this->assertTrue($state['enabled']);
        $this->assertSame($customMessage, $state['message']);
        $this->assertSame('System Administrator', $state['updated_by']);
        $this->assertNotNull($state['updated_at']);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'MAINTENANCE_ENABLED',
        ]);

        $activeDashboard = $this->actingAs($admin)->get(route('admin.dashboard'));
        $activeDashboard->assertOk();
        $activeDashboard->assertSee('ON');
        $activeDashboard->assertSee('Maintenance Active');
        $activeDashboard->assertSee('System Maintenance Mode is currently active');
        $activeDashboard->assertSee($customMessage);
        $activeDashboard->assertSee('Restore System Online');
        $activeDashboard->assertSee('Confirm & Restore Online');
        $activeDashboard->assertSee('openMaintenanceModal($el, false)', false);

        $this->actingAs($admin)
            ->from(route('admin.dashboard'))
            ->post(route('admin.maintenance.toggle'), [
                'enabled' => false,
                'message' => $customMessage,
            ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('success');

        $this->assertFalse($service->isEnabled());
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'MAINTENANCE_DISABLED',
        ]);
        $this->assertSame(2, AuditLog::whereIn('action', ['MAINTENANCE_ENABLED', 'MAINTENANCE_DISABLED'])->count());
    }

    public function test_non_admin_roles_receive_403_when_attempting_to_toggle_maintenance_mode(): void
    {
        $users = $this->createUsersForAllRoles();
        $service = app(MaintenanceModeService::class);

        $nonAdmins = [
            $users['resident'],
            $users['staff'],
            $users['tanod'],
            $users['official'],
        ];

        foreach ($nonAdmins as $user) {
            $this->actingAs($user)
                ->post(route('admin.maintenance.toggle'), [
                    'enabled' => true,
                    'message' => 'Unauthorized enable attempt',
                ])
                ->assertForbidden();
        }

        $this->assertFalse($service->isEnabled());

        $service->enable('Admin-initiated maintenance window.', 'System Administrator');

        foreach ($nonAdmins as $user) {
            $this->actingAs($user)
                ->post(route('admin.maintenance.toggle'), [
                    'enabled' => false,
                ])
                ->assertForbidden();
        }

        $this->assertTrue($service->isEnabled());
    }

    public function test_public_pages_and_non_admin_dashboards_return_503_with_custom_message_when_enabled(): void
    {
        $users = $this->createUsersForAllRoles();
        $customMessage = 'Barangay Dahican server maintenance is underway until 6:00 AM.';

        app(MaintenanceModeService::class)->enable($customMessage, 'System Administrator');

        $guestBlockedPaths = [
            '/',
            '/track',
            '/register',
            '/resident/dashboard',
            '/staff/dashboard',
            '/tanod/dashboard',
            '/official/dashboard',
        ];

        foreach ($guestBlockedPaths as $path) {
            $response = $this->get($path);
            $response->assertStatus(503);
            $response->assertSee('Non-emergency barangay concerns only — for life-threatening emergencies, call 911 immediately.');
            $response->assertSee('MAINTENANCE');
            $response->assertSee('System Under Scheduled Maintenance');
            $response->assertSee($customMessage);
            $response->assertSee('Refresh Status');
            $response->assertSee('Administrator Login');
            $response->assertDontSee('Administrator Login (Switch Account)');
            $response->assertSee(route('login'), false);
        }

        $roleDashboardPairs = [
            [$users['resident'], '/resident/dashboard'],
            [$users['staff'], '/staff/dashboard'],
            [$users['tanod'], '/tanod/dashboard'],
            [$users['official'], '/official/dashboard'],
        ];

        foreach ($roleDashboardPairs as [$user, $dashboardPath]) {
            $response = $this->actingAs($user)->get($dashboardPath);
            $response->assertStatus(503);
            $response->assertSee('System Under Scheduled Maintenance');
            $response->assertSee($customMessage);
            $response->assertSee('Administrator Login (Switch Account)');
            $response->assertSee('action="' . route('logout') . '"', false);
        }

        $this->actingAs($users['tanod'])
            ->post(route('logout'))
            ->assertRedirect('/');

        $this->assertGuest();
        $this->get('/login')->assertOk();
    }

    public function test_login_and_admin_dashboard_remain_accessible_during_maintenance_mode(): void
    {
        $users = $this->createUsersForAllRoles();
        $admin = $users['admin'];

        app(MaintenanceModeService::class)->enable(
            'System upgrade in progress. Administrator access remains active.',
            'System Administrator'
        );

        $this->get('/login')->assertOk();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
            'privacy_accepted' => '1',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('System Administrator Dashboard')
            ->assertSee('Maintenance Active');
    }
}
