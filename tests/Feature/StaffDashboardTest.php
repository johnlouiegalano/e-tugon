<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function seedRoles(): array
    {
        return [
            'staff' => Role::firstOrCreate(['role_name' => 'Barangay Staff'], ['description' => 'Staff']),
            'tanod' => Role::firstOrCreate(['role_name' => 'Tanod / Crew'], ['description' => 'Tanod']),
            'resident' => Role::firstOrCreate(['role_name' => 'Resident'], ['description' => 'Resident']),
        ];
    }

    public function test_staff_dashboard_renders_renamed_dashboard_summary_and_searchable_residents_directory(): void
    {
        $roles = $this->seedRoles();

        $staff = User::factory()->create([
            'role_id' => $roles['staff']->role_id,
            'name' => 'Secretary Maria',
            'email' => 'secretary.maria@dahican.ph',
            'account_status' => 'Active',
        ]);

        $tanod = User::factory()->create([
            'role_id' => $roles['tanod']->role_id,
            'name' => 'Tanod Pedro',
            'email' => 'tanod.pedro@dahican.ph',
            'account_status' => 'Active',
        ]);

        $activeResident = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'name' => 'Carlos Mendoza',
            'email' => 'carlos@dahican.ph',
            'contact_number' => '09171234567',
            'purok' => 'Purok 1 - Centro',
            'purok_clearance_path' => 'clearances/carlos.pdf',
            'account_status' => 'Active',
        ]);

        $pendingResident = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'name' => 'Elena Bautista',
            'email' => 'elena@dahican.ph',
            'contact_number' => '09182223333',
            'purok' => 'Purok 2 - Proper',
            'purok_clearance_path' => null,
            'account_status' => 'Pending Approval',
            'email_verified_at' => now(),
        ]);

        $suspendedResident = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'name' => 'Ramon Cruz',
            'email' => 'ramon@dahican.ph',
            'contact_number' => '09193334444',
            'purok' => 'Purok 5 - Seaside',
            'purok_clearance_path' => null,
            'account_status' => 'Suspended',
        ]);

        $deletedResident = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'name' => 'Deleted Resident',
            'email' => 'deleted@dahican.ph',
            'account_status' => 'Active',
        ]);
        $deletedResident->delete();

        $category = Category::create([
            'category_name' => 'Broken Streetlight',
            'description' => 'Streetlight concern',
            'is_active' => true,
        ]);

        $request = ServiceRequest::create([
            'resident_id' => $activeResident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00101',
            'title' => 'Busted lamp at crossing',
            'description' => 'Dark intersection at night',
            'location' => 'Purok 1 - Centro',
            'contact_number' => '09171234567',
            'priority' => 'High',
            'status' => 'Received',
        ]);

        $response = $this->actingAs($staff)->get(route('staff.dashboard'));

        $response->assertOk();

        // Sidebar navigation renamed Overview (All) -> Dashboard and added Residents Directory
        $response->assertSee('<span>Dashboard</span>', false);
        $response->assertDontSee('Overview (All)');
        $response->assertSee('Resident Approvals');
        $response->assertSee('Dispatch Queue');
        $response->assertSee('Residents Directory');
        $response->assertSee('Invite Personnel');

        // Tab 1 Dashboard summary elements
        $response->assertSee('Total Requests');
        $response->assertSee('New / Received');
        $response->assertSee('Dispatched / Active');
        $response->assertSee('Resolved');
        $response->assertSee('View All Approvals →');
        $response->assertSee('Open Dispatch Queue →');
        $response->assertSee($request->reference_number);
        $response->assertSee($request->title);

        // Residents Directory view data & UI controls
        $response->assertViewHas('residents', function ($residents) use ($activeResident, $pendingResident, $suspendedResident, $deletedResident, $tanod) {
            return $residents->count() === 3
                && $residents->contains('id', $activeResident->id)
                && $residents->contains('id', $pendingResident->id)
                && $residents->contains('id', $suspendedResident->id)
                && ! $residents->contains('id', $deletedResident->id)
                && ! $residents->contains('id', $tanod->id);
        });

        $response->assertSee('Search by name, email, or Purok...');
        $response->assertSee('x-model="residentSearch"', false);
        $response->assertSee('RESIDENT');
        $response->assertSee('CONTACT NUMBER');
        $response->assertSee('PUROK / SITIO');
        $response->assertSee('STATUS');
        $response->assertSee('CLEARANCE');

        $response->assertSee($activeResident->name);
        $response->assertSee($activeResident->email);
        $response->assertSee($activeResident->contact_number);
        $response->assertSee($activeResident->purok);
        $response->assertSee('View Purok Clearance');

        $response->assertSee($pendingResident->name);
        $response->assertSee($pendingResident->email);
        $response->assertSee($suspendedResident->name);
        $response->assertSee($suspendedResident->email);
        $response->assertDontSee($deletedResident->email);
    }

    public function test_staff_dashboard_shows_clean_empty_state_when_no_pending_approvals(): void
    {
        $roles = $this->seedRoles();

        $staff = User::factory()->create([
            'role_id' => $roles['staff']->role_id,
            'account_status' => 'Active',
        ]);

        $response = $this->actingAs($staff)->get(route('staff.dashboard'));

        $response->assertOk();
        $response->assertSee('All caught up');
        $response->assertSee('No verified resident registrations awaiting approval.');
        $response->assertSee('View All Approvals →');
        $response->assertSee('Open Dispatch Queue →');
    }
}
