<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class PwaSupportTest extends TestCase
{
    use RefreshDatabase;

    public function test_pwa_manifest_service_worker_and_offline_fallback_files_are_valid(): void
    {
        $manifestPath = public_path('manifest.webmanifest');
        $swPath = public_path('sw.js');
        $offlinePath = public_path('offline.html');

        $this->assertFileExists($manifestPath);
        $this->assertFileExists($swPath);
        $this->assertFileExists($offlinePath);

        $manifest = json_decode((string) file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('e-Tugon — Barangay Dahican Service System', $manifest['name']);
        $this->assertSame('e-Tugon', $manifest['short_name']);
        $this->assertSame('/', $manifest['start_url']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('#FFFFFF', $manifest['background_color']);
        $this->assertSame('#1A2F65', $manifest['theme_color']);
        $this->assertIsArray($manifest['icons']);
        $this->assertNotEmpty($manifest['icons']);

        $iconSrcs = array_column($manifest['icons'], 'src');
        $this->assertContains('/images/etugon-icon-no-bg.png', $iconSrcs);
        $this->assertContains('/images/etugon-icon-192.png', $iconSrcs);
        $this->assertContains('/images/etugon-icon-512.png', $iconSrcs);

        foreach ($manifest['icons'] as $icon) {
            $iconFile = public_path(ltrim((string) $icon['src'], '/'));
            $this->assertFileExists($iconFile);

            $dimensions = getimagesize($iconFile);
            $this->assertIsArray($dimensions);
            $this->assertSame($icon['sizes'], $dimensions[0] . 'x' . $dimensions[1]);
        }

        $swContents = (string) file_get_contents($swPath);
        $this->assertStringContainsString('/manifest.webmanifest', $swContents);
        $this->assertStringContainsString('/offline.html', $swContents);
        $this->assertStringContainsString('/images/etugon-icon-no-bg.png', $swContents);
        $this->assertStringContainsString("addEventListener('install'", $swContents);
        $this->assertStringContainsString("addEventListener('fetch'", $swContents);
        $this->assertStringContainsString('fetch(event.request)', $swContents);

        $offlineContents = (string) file_get_contents($offlinePath);
        $this->assertStringContainsString(
            'You are offline — if you are submitting a concern, return to your saved Resident Draft or reconnect to submit.',
            $offlineContents
        );
    }

    public function test_public_auth_and_all_role_dashboards_register_pwa_meta_tags_and_service_worker(): void
    {
        Config::set('app.admin_email', 'etugon.official@gmail.com');

        $roles = [
            'admin' => Role::firstOrCreate(['role_name' => 'Administrator'], ['description' => 'System administrator']),
            'official' => Role::firstOrCreate(['role_name' => 'Barangay Official'], ['description' => 'Barangay official']),
            'staff' => Role::firstOrCreate(['role_name' => 'Barangay Staff'], ['description' => 'Barangay staff']),
            'tanod' => Role::firstOrCreate(['role_name' => 'Tanod / Crew'], ['description' => 'Field crew']),
            'resident' => Role::firstOrCreate(['role_name' => 'Resident'], ['description' => 'Community resident']),
        ];

        $admin = User::factory()->create([
            'role_id' => $roles['admin']->role_id,
            'email' => 'etugon.official@gmail.com',
            'account_status' => 'Active',
        ]);
        $official = User::factory()->create(['role_id' => $roles['official']->role_id, 'account_status' => 'Active']);
        $staff = User::factory()->create(['role_id' => $roles['staff']->role_id, 'account_status' => 'Active']);
        $tanod = User::factory()->create(['role_id' => $roles['tanod']->role_id, 'account_status' => 'Active']);
        $resident = User::factory()->create(['role_id' => $roles['resident']->role_id, 'account_status' => 'Active']);

        $responses = [
            $this->get('/'),
            $this->get(route('requests.track')),
            $this->get(route('login')),
            $this->get(route('register')),
            $this->actingAs($resident)->get(route('resident.dashboard')),
            $this->actingAs($staff)->get(route('staff.dashboard')),
            $this->actingAs($tanod)->get(route('tanod.dashboard')),
            $this->actingAs($official)->get(route('official.dashboard')),
            $this->actingAs($admin)->get(route('admin.dashboard')),
            $this->actingAs($resident)->get(route('profile.edit')),
            $this->actingAs($resident)->get(route('requests.index')),
        ];

        foreach ($responses as $response) {
            $response->assertOk();
            $response->assertSee('rel="manifest"', false);
            $response->assertSee('manifest.webmanifest', false);
            $response->assertSee('<meta name="theme-color" content="#1A2F65">', false);
            $response->assertSee('<meta name="apple-mobile-web-app-capable" content="yes">', false);
            $response->assertSee("navigator.serviceWorker.register('/sw.js')", false);
        }
    }
}
