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
        $response->assertSee('Apply Filter');
        $response->assertSee('Reset');
        $response->assertSee('Print / Export PDF');
        $response->assertSee('window.print()', false);
        $response->assertSee('@media print', false);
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

    public function test_official_dashboard_and_csv_export_filter_by_date_range(): void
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

        $beforeRange = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $streetlight->category_id,
            'reference_number' => 'ETG-2026-00501',
            'title' => 'Early November Streetlight',
            'description' => 'Before window',
            'location' => 'Purok 1',
            'contact_number' => '09171111111',
            'status' => 'Resolved',
        ]);
        $beforeRange->forceFill(['submitted_at' => '2026-11-05 10:00:00'])->save();

        $insideRangeResolved = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $streetlight->category_id,
            'reference_number' => 'ETG-2026-00502',
            'title' => 'Mid November Streetlight',
            'description' => 'Inside window',
            'location' => 'Purok 2',
            'contact_number' => '09171111112',
            'status' => 'Resolved',
        ]);
        $insideRangeResolved->forceFill(['submitted_at' => '2026-11-12 09:30:00'])->save();

        $insideRangePending = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $drainage->category_id,
            'reference_number' => 'ETG-2026-00503',
            'title' => 'Mid November Drainage',
            'description' => 'Inside window',
            'location' => 'Purok 3',
            'contact_number' => '09171111113',
            'status' => 'In Progress',
        ]);
        $insideRangePending->forceFill(['submitted_at' => '2026-11-20 23:59:59'])->save();

        $afterRange = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $drainage->category_id,
            'reference_number' => 'ETG-2026-00504',
            'title' => 'Late November Drainage',
            'description' => 'After window',
            'location' => 'Purok 4',
            'contact_number' => '09171111114',
            'status' => 'Received',
        ]);
        $afterRange->forceFill(['submitted_at' => '2026-11-25 00:00:00'])->save();

        $response = $this->actingAs($official)->get(route('official.dashboard', [
            'from_date' => '2026-11-10',
            'to_date'   => '2026-11-20',
        ]));

        $response->assertOk();
        $response->assertViewHas('fromDate', '2026-11-10');
        $response->assertViewHas('toDate', '2026-11-20');
        $response->assertViewHas('stats', [
            'total'    => 2,
            'pending'  => 1,
            'resolved' => 1,
        ]);
        $response->assertViewHas('byCategory', function ($byCategory) use ($streetlight, $drainage) {
            $streetlightRow = $byCategory->firstWhere('category_id', $streetlight->category_id);
            $drainageRow = $byCategory->firstWhere('category_id', $drainage->category_id);

            return $streetlightRow?->service_requests_count === 1
                && $drainageRow?->service_requests_count === 1;
        });
        $response->assertViewHas('byStatus', function ($byStatus) {
            return (int) ($byStatus['Resolved'] ?? 0) === 1
                && (int) ($byStatus['In Progress'] ?? 0) === 1
                && ! isset($byStatus['Received']);
        });
        $response->assertSee('Active Date Range: Nov 10, 2026 – Nov 20, 2026');
        $response->assertSee(route('official.exportCsv', [
            'from_date' => '2026-11-10',
            'to_date'   => '2026-11-20',
        ]));

        $csvResponse = $this->actingAs($official)->get(route('official.exportCsv', [
            'from_date' => '2026-11-10',
            'to_date'   => '2026-11-20',
        ]));

        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString('ETG-2026-00502', $csvContent);
        $this->assertStringContainsString('ETG-2026-00503', $csvContent);
        $this->assertStringNotContainsString('ETG-2026-00501', $csvContent);
        $this->assertStringNotContainsString('ETG-2026-00504', $csvContent);
    }
}
