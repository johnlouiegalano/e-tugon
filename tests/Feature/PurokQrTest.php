<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class PurokQrTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_page_prefills_purok_from_query_and_ignores_array_injection(): void
    {
        $prefilledResponse = $this->get('/register?purok=Purok+Masagana');

        $prefilledResponse->assertOk();
        $prefilledResponse->assertSee('name="purok"', false);
        $prefilledResponse->assertSee('value="Purok Masagana"', false);

        $arrayInjectionResponse = $this->get('/register?purok[]=bad');

        $arrayInjectionResponse->assertOk();
        $arrayInjectionResponse->assertDontSee('value="bad"', false);
        $arrayInjectionResponse->assertDontSee('Array');
    }

    public function test_register_page_trims_and_caps_purok_query_length_to_100_characters(): void
    {
        $longPurok = '   '.str_repeat('A', 125).'   ';
        $expected = str_repeat('A', 100);

        $response = $this->get('/register?purok='.urlencode($longPurok));

        $response->assertOk();
        $response->assertSee('value="'.$expected.'"', false);
        $response->assertDontSee('value="'.str_repeat('A', 101), false);
    }

    public function test_resident_dashboard_prefills_location_from_purok_query_for_active_verified_resident(): void
    {
        $residentRole = Role::firstOrCreate(
            ['role_name' => 'Resident'],
            ['description' => 'Community resident']
        );

        $resident = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'purok' => 'Purok 3 - Riverside',
            'account_status' => 'Active',
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($resident)->get('/resident/dashboard?purok=Phase+8+Martinez');

        $response->assertOk();
        $response->assertSee('name="location"', false);
        $response->assertSee('value="Phase 8 Martinez"', false);

        $arrayInjectionResponse = $this->actingAs($resident)->get('/resident/dashboard?purok[]=bad');

        $arrayInjectionResponse->assertOk();
        $arrayInjectionResponse->assertSee('value="Purok 3 - Riverside"', false);
        $arrayInjectionResponse->assertDontSee('value="bad"', false);
    }

    public function test_staff_and_admin_dashboards_render_purok_qr_poster_generator(): void
    {
        Config::set('app.admin_email', 'etugon.official@gmail.com');

        $staffRole = Role::firstOrCreate(
            ['role_name' => 'Barangay Staff'],
            ['description' => 'Barangay staff']
        );
        $adminRole = Role::firstOrCreate(
            ['role_name' => 'Administrator'],
            ['description' => 'System administrator']
        );

        $staff = User::factory()->create([
            'role_id' => $staffRole->role_id,
            'account_status' => 'Active',
        ]);
        $admin = User::factory()->create([
            'role_id' => $adminRole->role_id,
            'email' => 'etugon.official@gmail.com',
            'account_status' => 'Active',
        ]);

        $dashboards = [
            [$staff, route('staff.dashboard')],
            [$admin, route('admin.dashboard')],
        ];

        foreach ($dashboards as [$actor, $url]) {
            $response = $this->actingAs($actor)->get($url);

            $response->assertOk();
            $response->assertSee('Purok QR Codes');
            $response->assertSee('Printable Purok QR Code Generator');
            $response->assertSee('Resident Registration (/register?purok=...)');
            $response->assertSee('Submit Request Form (/resident/dashboard?purok=...)');
            $response->assertSee('Public Request Tracker (/track)');
            $response->assertSee('Purok Kinhason 3');
            $response->assertSee('Purok Masagana');
            $response->assertSee('Phase 8, Martinez Subd.');
            $response->assertSee('e-Tugon • Barangay Dahican');
            $response->assertSee('Scan with your phone camera to report or track Barangay Dahican concerns');
            $response->assertSee('Download QR PNG');
            $response->assertSee('Print Poster');
            $response->assertSee('window.print()', false);
        }
    }
}
