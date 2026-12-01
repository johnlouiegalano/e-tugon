<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_renders_sidebar_kpis_search_categories_and_audit_logs(): void
    {
        Config::set('app.admin_email', 'etugon.official@gmail.com');

        $adminRole = Role::firstOrCreate(
            ['role_name' => 'Administrator'],
            ['description' => 'System administrator']
        );

        $residentRole = Role::firstOrCreate(
            ['role_name' => 'Resident'],
            ['description' => 'Community resident']
        );

        $admin = User::factory()->create([
            'role_id' => $adminRole->role_id,
            'name' => 'System Administrator',
            'email' => 'etugon.official@gmail.com',
            'account_status' => 'Active',
        ]);

        $resident = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'name' => 'Maria Clara',
            'email' => 'maria@etugon.test',
            'account_status' => 'Suspended',
        ]);

        $activeCat = Category::create([
            'category_name' => 'Broken Streetlight',
            'description' => 'Streetlight issue',
            'is_active' => true,
        ]);

        $inactiveCat = Category::create([
            'category_name' => 'Archived Category',
            'description' => 'Archived',
            'is_active' => false,
        ]);

        AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'USER_UPDATE',
            'details' => 'Updated Maria Clara account status.',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('sticky top-0 z-20 bg-white/95 backdrop-blur-sm border-b border-gray-200', false);
        $response->assertSee('System Admin');
        $response->assertSee('Main Menu');
        $response->assertSee('<span>Dashboard</span>', false);
        $response->assertDontSee('Overview (All)');
        $response->assertSee('Management');
        $response->assertSee('Portal Access');
        $response->assertSee('Users & Roles');
        $response->assertSee('Service Categories');
        $response->assertSee('Audit Logs');
        $response->assertSee('Invite Personnel');
        $response->assertSee('Invite Barangay Personnel');
        $response->assertSee('Temporary password:');
        $response->assertSee('Auto-generated (16-char random)');
        $response->assertDontSee('123456');
        $response->assertSee('Send Invitation');
        $response->assertSee(route('staff.invitePersonnel'), false);
        $response->assertSee('Staff Console');
        $response->assertSee('Officials Analytics');
        $response->assertSee('Signed in as');
        $response->assertSee('System Administrator');
        $response->assertSee('Primary Admin (Protected)');
        $response->assertDontSee(route('admin.users.update', $admin), false);
        $response->assertDontSee('<option value="' . $adminRole->role_id . '"', false);
        $response->assertSee('Total Users');
        $response->assertSee('Active Accounts');
        $response->assertSee('Active Categories');
        $response->assertSee('1 / 2');
        $response->assertSee('Recent Audit Events');
        $response->assertSee('x-model="userSearch"', false);
        $response->assertSee(route('admin.users.update', $resident), false);
        $response->assertSee(route('admin.categories.toggle', $activeCat), false);
        $response->assertSee(route('admin.categories.toggle', $inactiveCat), false);
        $response->assertSee('Active (Disable)');
        $response->assertSee('Inactive (Enable)');
        $response->assertSee('USER_UPDATE');
        $response->assertSee('Updated Maria Clara account status.');
    }

    public function test_admin_can_update_user_and_toggle_category_and_resident_is_forbidden(): void
    {
        Config::set('app.admin_email', 'etugon.official@gmail.com');

        $adminRole = Role::firstOrCreate(
            ['role_name' => 'Administrator'],
            ['description' => 'System administrator']
        );

        $staffRole = Role::firstOrCreate(
            ['role_name' => 'Barangay Staff'],
            ['description' => 'Barangay staff']
        );

        $residentRole = Role::firstOrCreate(
            ['role_name' => 'Resident'],
            ['description' => 'Community resident']
        );

        $admin = User::factory()->create([
            'role_id' => $adminRole->role_id,
            'email' => 'etugon.official@gmail.com',
            'account_status' => 'Active',
        ]);

        $targetUser = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'account_status' => 'Active',
        ]);

        $category = Category::create([
            'category_name' => 'Noise Complaint',
            'description' => 'Noise',
            'is_active' => true,
        ]);

        $this->actingAs($targetUser)
            ->patch(route('admin.users.update', $targetUser), [
                'role_id' => $adminRole->role_id,
                'account_status' => 'Active',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $targetUser), [
                'role_id' => $staffRole->role_id,
                'account_status' => 'Inactive',
            ])
            ->assertRedirect();

        $targetUser->refresh();
        $this->assertSame($staffRole->role_id, $targetUser->role_id);
        $this->assertSame('Inactive', $targetUser->account_status);

        $this->actingAs($admin)
            ->patch(route('admin.categories.toggle', $category))
            ->assertRedirect();

        $this->assertFalse((bool) $category->fresh()->is_active);
    }

    public function test_only_configured_primary_admin_email_can_access_admin_routes_and_dashboard_redirect(): void
    {
        Config::set('app.admin_email', 'etugon.official@gmail.com');

        $adminRole = Role::firstOrCreate(
            ['role_name' => 'Administrator'],
            ['description' => 'System administrator']
        );

        $staffRole = Role::firstOrCreate(
            ['role_name' => 'Barangay Staff'],
            ['description' => 'Barangay staff']
        );

        $residentRole = Role::firstOrCreate(
            ['role_name' => 'Resident'],
            ['description' => 'Community resident']
        );

        $secondaryAdmin = User::factory()->create([
            'role_id' => $adminRole->role_id,
            'email' => 'rogue-admin@etugon.test',
            'account_status' => 'Active',
        ]);

        $staffUser = User::factory()->create([
            'role_id' => $staffRole->role_id,
            'account_status' => 'Active',
        ]);

        $resident = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'account_status' => 'Active',
        ]);

        $category = Category::create([
            'category_name' => 'Broken Streetlight',
            'description' => 'Streetlight issue',
            'is_active' => true,
        ]);

        $this->actingAs($secondaryAdmin)->get(route('dashboard'))->assertForbidden();
        $this->actingAs($secondaryAdmin)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($secondaryAdmin)->get(route('staff.dashboard'))->assertForbidden();
        $this->actingAs($secondaryAdmin)
            ->patch(route('admin.users.update', $resident), [
                'role_id' => $staffRole->role_id,
                'account_status' => 'Active',
            ])
            ->assertForbidden();
        $this->actingAs($secondaryAdmin)
            ->patch(route('admin.categories.toggle', $category))
            ->assertForbidden();

        // Non-admin roles allowed on shared routes are unaffected.
        $this->actingAs($staffUser)->get(route('staff.dashboard'))->assertOk();

        // Case-insensitive match works for the configured primary admin email.
        $primaryAdminUpper = User::factory()->create([
            'role_id' => $adminRole->role_id,
            'email' => 'ETUGON.OFFICIAL@GMAIL.COM',
            'account_status' => 'Active',
        ]);

        $this->actingAs($primaryAdminUpper)
            ->get(route('dashboard'))
            ->assertRedirect(route('admin.dashboard', absolute: false));
        $this->actingAs($primaryAdminUpper)
            ->get(route('admin.dashboard'))
            ->assertOk();

        // Blank config fails closed.
        Config::set('app.admin_email', '');
        $this->actingAs($primaryAdminUpper)->get(route('dashboard'))->assertForbidden();
        $this->actingAs($primaryAdminUpper)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_admin_cannot_assign_administrator_role_to_other_users_or_modify_primary_admin(): void
    {
        Config::set('app.admin_email', 'etugon.official@gmail.com');

        $adminRole = Role::firstOrCreate(
            ['role_name' => 'Administrator'],
            ['description' => 'System administrator']
        );

        $staffRole = Role::firstOrCreate(
            ['role_name' => 'Barangay Staff'],
            ['description' => 'Barangay staff']
        );

        $residentRole = Role::firstOrCreate(
            ['role_name' => 'Resident'],
            ['description' => 'Community resident']
        );

        $admin = User::factory()->create([
            'role_id' => $adminRole->role_id,
            'email' => 'etugon.official@gmail.com',
            'account_status' => 'Active',
        ]);

        $resident = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'account_status' => 'Active',
        ]);

        // Block promoting another user to Administrator.
        $this->actingAs($admin)
            ->from(route('admin.dashboard'))
            ->patch(route('admin.users.update', $resident), [
                'role_id' => $adminRole->role_id,
                'account_status' => 'Active',
            ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasErrors('user_update');

        $this->assertSame($residentRole->role_id, $resident->fresh()->role_id);

        // Block demoting or suspending the primary Administrator account.
        $this->actingAs($admin)
            ->from(route('admin.dashboard'))
            ->patch(route('admin.users.update', $admin), [
                'role_id' => $staffRole->role_id,
                'account_status' => 'Suspended',
            ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasErrors('user_update');

        $admin->refresh();
        $this->assertSame($adminRole->role_id, $admin->role_id);
        $this->assertSame('Active', $admin->account_status);
    }
}
