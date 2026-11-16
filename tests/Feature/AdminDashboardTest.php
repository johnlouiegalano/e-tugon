<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_renders_sidebar_kpis_search_categories_and_audit_logs(): void
    {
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
            'name' => 'Admin User',
            'email' => 'admin@etugon.test',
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
        $response->assertSee('System Admin');
        $response->assertSee('Overview (All)');
        $response->assertSee('Users & Roles');
        $response->assertSee('Service Categories');
        $response->assertSee('Audit Logs');
        $response->assertSee('Staff Console');
        $response->assertSee('Officials Analytics');
        $response->assertSee('Signed in as');
        $response->assertSee('Admin User');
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
}
