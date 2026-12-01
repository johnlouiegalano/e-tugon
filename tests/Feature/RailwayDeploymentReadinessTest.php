<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RailwayDeploymentReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_trusted_proxies_honor_x_forwarded_proto_https_headers_and_healthcheck(): void
    {
        $healthResponse = $this->get('/up');
        $healthResponse->assertOk();

        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])
            ->withHeaders([
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-Host' => 'e-tugon-production.up.railway.app',
                'X-Forwarded-Port' => '443',
            ])
            ->get('/login');

        $response->assertOk();
        $response->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $this->assertStringStartsWith('https://e-tugon-production.up.railway.app', route('login'));
        $this->assertStringStartsWith('https://e-tugon-production.up.railway.app', asset('favicon.ico'));
    }

    public function test_production_seeder_creates_only_system_admin_and_preserves_updated_password_on_redeploy(): void
    {
        $originalEnv = $this->app['env'];
        Config::set('app.admin_email', '');

        try {
            $this->app['env'] = 'production';

            $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])
                ->assertSuccessful();

            $this->assertSame(5, Role::count());
            $this->assertSame(7, Category::count());
            $this->assertSame(1, User::count());
            $this->assertSame(0, ServiceRequest::count());

            $admin = User::where('email', 'etugon.official@gmail.com')->firstOrFail();
            $this->assertSame('System Administrator', $admin->name);
            $this->assertSame('Active', $admin->account_status);
            $this->assertDatabaseMissing('users', ['email' => 'staff@etugon.test']);
            $this->assertDatabaseMissing('users', ['email' => 'tanod@etugon.test']);
            $this->assertDatabaseMissing('users', ['email' => 'resident@etugon.test']);
            $this->assertDatabaseMissing('users', ['email' => 'official@etugon.test']);

            // Simulate admin updating password and toggling a category in production before a redeploy
            $admin->update(['password' => Hash::make('StrongProdPassword!2026')]);
            $streetlightCategory = Category::where('category_name', 'Broken Streetlight')->firstOrFail();
            $streetlightCategory->update(['is_active' => false]);

            Config::set('app.admin_email', 'etugon.official@gmail.com');
            $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])
                ->assertSuccessful();

            $this->assertSame(5, Role::count());
            $this->assertSame(7, Category::count());
            $this->assertSame(1, User::count());
            $this->assertTrue(Hash::check('StrongProdPassword!2026', $admin->fresh()->password));
            $this->assertFalse((bool) $streetlightCategory->fresh()->is_active);
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_non_production_seeder_seeds_demo_accounts_and_sample_requests_idempotently(): void
    {
        Config::set('app.admin_email', 'etugon.official@gmail.com');

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(5, Role::count());
        $this->assertSame(7, Category::count());
        $this->assertSame(5, User::count());
        $this->assertSame(2, ServiceRequest::count());

        $this->assertDatabaseHas('users', ['email' => 'etugon.official@gmail.com']);
        $this->assertDatabaseHas('users', ['email' => 'staff@etugon.test']);
        $this->assertDatabaseHas('users', ['email' => 'tanod@etugon.test']);
        $this->assertDatabaseHas('users', ['email' => 'resident@etugon.test']);
        $this->assertDatabaseHas('users', ['email' => 'official@etugon.test']);
        $this->assertDatabaseHas('service_requests', ['reference_number' => 'ETG-2026-00001']);
        $this->assertDatabaseHas('service_requests', ['reference_number' => 'ETG-2026-00002']);
    }
}
