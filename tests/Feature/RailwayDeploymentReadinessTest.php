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
use Illuminate\Support\Facades\URL;
use RuntimeException;
use Tests\TestCase;

class RailwayDeploymentReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_trusted_proxies_honor_x_forwarded_proto_https_and_ignore_spoofed_x_forwarded_host(): void
    {
        $healthResponse = $this->get('/up');
        $healthResponse->assertOk();

        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])
            ->withHeaders([
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-Host' => 'evil-phish.example.com',
                'X-Forwarded-Port' => '443',
            ])
            ->get('/login');

        $response->assertOk();
        $response->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $this->assertStringStartsWith('https://', route('login'));
        $this->assertStringStartsWith('https://', asset('favicon.ico'));
        $this->assertStringNotContainsString('evil-phish.example.com', route('login'));
        $this->assertStringNotContainsString('evil-phish.example.com', asset('favicon.ico'));
    }

    public function test_production_seeder_enforces_strong_initial_credentials_and_preserves_updated_password_on_redeploy(): void
    {
        $originalEnv = $this->app['env'];

        try {
            $this->app['env'] = 'production';
            Config::set('app.url', 'https://e-tugon-production.up.railway.app');
            (new \App\Providers\AppServiceProvider($this->app))->boot();

            $this->assertStringStartsWith('https://e-tugon-production.up.railway.app', URL::to('/login'));

            // 1. Missing ADMIN_EMAIL fails closed in production
            Config::set('app.admin_email', '');
            Config::set('app.admin_initial_password', 'InitialAdminPass!2026');

            try {
                $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);
                $this->fail('Expected RuntimeException when ADMIN_EMAIL is empty in production.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('ADMIN_EMAIL', $e->getMessage());
            }

            // 2. Weak or default "password" fails closed in production
            Config::set('app.admin_email', 'etugon.official@gmail.com');
            foreach (['', 'short123', 'password', 'PASSWORD'] as $unsafePassword) {
                Config::set('app.admin_initial_password', $unsafePassword);

                try {
                    $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);
                    $this->fail("Expected RuntimeException for unsafe ADMIN_INITIAL_PASSWORD [{$unsafePassword}].");
                } catch (RuntimeException $e) {
                    $this->assertStringContainsString('ADMIN_INITIAL_PASSWORD', $e->getMessage());
                }
            }

            // 3. Valid production credentials create only the System Administrator and never use "password"
            Config::set('app.admin_initial_password', 'InitialAdminPass!2026');

            $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])
                ->assertSuccessful();

            $this->assertSame(5, Role::count());
            $this->assertSame(7, Category::count());
            $this->assertSame(1, User::count());
            $this->assertSame(0, ServiceRequest::count());

            $admin = User::where('email', 'etugon.official@gmail.com')->firstOrFail();
            $this->assertSame('System Administrator', $admin->name);
            $this->assertSame('Active', $admin->account_status);
            $this->assertNotNull($admin->email_verified_at);
            $this->assertFalse(Hash::check('password', $admin->password));
            $this->assertTrue(Hash::check('InitialAdminPass!2026', $admin->password));
            $this->assertDatabaseMissing('users', ['email' => 'staff@etugon.test']);
            $this->assertDatabaseMissing('users', ['email' => 'tanod@etugon.test']);
            $this->assertDatabaseMissing('users', ['email' => 'resident@etugon.test']);
            $this->assertDatabaseMissing('users', ['email' => 'official@etugon.test']);

            // Simulate admin updating password and toggling a category in production before a redeploy
            $admin->update(['password' => Hash::make('StrongProdPassword!2026')]);
            $streetlightCategory = Category::where('category_name', 'Broken Streetlight')->firstOrFail();
            $streetlightCategory->update(['is_active' => false]);

            $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])
                ->assertSuccessful();

            $this->assertSame(5, Role::count());
            $this->assertSame(7, Category::count());
            $this->assertSame(1, User::count());
            $this->assertTrue(Hash::check('StrongProdPassword!2026', $admin->fresh()->password));
            $this->assertFalse((bool) $streetlightCategory->fresh()->is_active);
        } finally {
            URL::forceRootUrl(null);
            URL::forceScheme(null);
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
