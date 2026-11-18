<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfficialDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_official_dashboard_renders_sidebar_kpis_charts_and_category_breakdown(): void
    {
        $officialRole = Role::firstOrCreate(
            ['role_name' => 'Barangay Official'],
            ['description' => 'Executive analytics access']
        );

        $residentRole = Role::firstOrCreate(
            ['role_name' => 'Resident'],
            ['description' => 'Community resident']
        );

        $official = User::factory()->create([
            'role_id' => $officialRole->role_id,
            'name' => 'Punong Barangay',
            'account_status' => 'Active',
        ]);

        $resident = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'account_status' => 'Active',
        ]);

        $streetlight = Category::create([
            'category_name' => 'Broken Streetlight',
            'description' => 'Streetlight issue',
            'is_active' => true,
        ]);

        $drainage = Category::create([
            'category_name' => 'Clogged Drainage / Canal',
            'description' => 'Drainage issue',
            'is_active' => true,
        ]);

        ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $streetlight->category_id,
            'reference_number' => 'ETG-2026-00001',
            'title' => 'Streetlight 1',
            'description' => 'Dark post',
            'location' => 'Purok 1',
            'contact_number' => '0917-111-1111',
            'status' => 'Resolved',
        ]);

        ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $streetlight->category_id,
            'reference_number' => 'ETG-2026-00002',
            'title' => 'Streetlight 2',
            'description' => 'Flickering',
            'location' => 'Purok 2',
            'contact_number' => '0917-111-1111',
            'status' => 'Received',
        ]);

        ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $drainage->category_id,
            'reference_number' => 'ETG-2026-00003',
            'title' => 'Drainage 1',
            'description' => 'Flooded',
            'location' => 'Purok 3',
            'contact_number' => '0917-111-1111',
            'status' => 'In Progress',
        ]);

        ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $drainage->category_id,
            'reference_number' => 'ETG-2026-00004',
            'title' => 'Drainage 2',
            'description' => 'Blocked',
            'location' => 'Purok 4',
            'contact_number' => '0917-111-1111',
            'status' => 'Unable to Complete',
        ]);

        $response = $this->actingAs($official)->get(route('official.dashboard'));

        $response->assertOk();
        $response->assertSee('sticky top-0 z-20 bg-white/95 backdrop-blur-sm border-b border-gray-200', false);
        $response->assertSee('Officials Portal');
        $response->assertSee('Executive Overview');
        $response->assertSee('Category Breakdown');
        $response->assertSee('Export CSV Report');
        $response->assertDontSee('Public Request Tracker');
        $response->assertSee('Signed in as');
        $response->assertSee('Punong Barangay');
        $response->assertSee('Barangay Officials Executive Analytics');
        $response->assertSee('Read-only governance oversight — Barangay Dahican');
        $response->assertSee('Total Requests');
        $response->assertSee('Active / Pending');
        $response->assertSee('Resolved');
        $response->assertSee('Resolution Rate');
        $response->assertSee('25%');
        $response->assertSee('categoryChart', false);
        $response->assertSee('statusChart', false);
        $response->assertSee('#3F6AAE', false);
        $response->assertSee('#EAA635', false);
        $response->assertSee('#1A2F65', false);
        $response->assertSee('#991834', false);
        $response->assertSee('Broken Streetlight');
        $response->assertSee('Clogged Drainage / Canal');
        $response->assertSee('50%');
    }

    public function test_official_can_export_csv_and_resident_is_forbidden(): void
    {
        $officialRole = Role::firstOrCreate(
            ['role_name' => 'Barangay Official'],
            ['description' => 'Executive analytics access']
        );

        $residentRole = Role::firstOrCreate(
            ['role_name' => 'Resident'],
            ['description' => 'Community resident']
        );

        $official = User::factory()->create([
            'role_id' => $officialRole->role_id,
            'account_status' => 'Active',
        ]);

        $resident = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'account_status' => 'Active',
        ]);

        $this->actingAs($resident)
            ->get(route('official.exportCsv'))
            ->assertForbidden();

        $this->actingAs($official)
            ->get(route('official.exportCsv'))
            ->assertOk();
    }
}
