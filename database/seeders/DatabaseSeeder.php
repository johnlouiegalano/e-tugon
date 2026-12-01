<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Always seed the 5 Roles idempotently
        $roles = [
            'Administrator' => 'System administrator with full configuration and audit access.',
            'Barangay Official' => 'Punong Barangay / Sangguniang Barangay executive analytics access.',
            'Barangay Staff' => 'Barangay Secretary / desk staff for triage and dispatch.',
            'Tanod / Crew' => 'Field responder updating on-site task status and proof photos.',
            'Resident' => 'Community resident submitting and tracking service requests.',
        ];

        $roleModels = [];
        foreach ($roles as $roleName => $description) {
            $roleModels[$roleName] = Role::firstOrCreate(
                ['role_name' => $roleName],
                ['description' => $description]
            );
        }

        // 2. Always seed the 7 Categories idempotently
        $categories = [
            'Broken Streetlight' => 'Non-functioning or damaged public streetlights.',
            'Clogged Drainage / Canal' => 'Blocked drainage canals causing water buildup.',
            'Waste Dump / Sanitation' => 'Uncollected garbage or illegal dumping.',
            'Road Hazard / Obstruction' => 'Potholes, fallen branches, or blocked pathways.',
            'Noise Complaint' => 'Late-night disturbances or excessive noise.',
            'Public Safety' => 'Non-emergency community safety concerns.',
            'Other' => 'Other barangay community service concerns.',
        ];

        $categoryModels = [];
        foreach ($categories as $categoryName => $description) {
            $categoryModels[$categoryName] = Category::firstOrCreate(
                ['category_name' => $categoryName],
                ['description' => $description, 'is_active' => true]
            );
        }

        // 3. Ensure the single System Administrator exists without resetting an updated password
        $configuredPassword = config('app.admin_initial_password');
        $envInitialPassword = is_string($configuredPassword) && trim($configuredPassword) !== ''
            ? trim($configuredPassword)
            : trim((string) ($_ENV['ADMIN_INITIAL_PASSWORD'] ?? $_SERVER['ADMIN_INITIAL_PASSWORD'] ?? (getenv('ADMIN_INITIAL_PASSWORD') ?: '')));

        if (app()->isProduction()) {
            $adminEmail = trim((string) config('app.admin_email'));

            if ($adminEmail === '') {
                throw new \RuntimeException('ADMIN_EMAIL must be configured in production before running DatabaseSeeder.');
            }

            if (mb_strlen($envInitialPassword) < 12 || strtolower($envInitialPassword) === 'password') {
                throw new \RuntimeException('ADMIN_INITIAL_PASSWORD must be at least 12 characters and must not be "password" in production.');
            }

            $adminInitialPassword = $envInitialPassword;
        } else {
            $adminEmail = trim((string) config('app.admin_email', 'etugon.official@gmail.com')) ?: 'etugon.official@gmail.com';
            $adminInitialPassword = $envInitialPassword !== '' ? $envInitialPassword : 'password';
        }

        $adminUser = User::firstOrCreate(
            ['email' => $adminEmail],
            [
                'role_id' => $roleModels['Administrator']->role_id,
                'name' => 'System Administrator',
                'password' => Hash::make($adminInitialPassword),
                'contact_number' => '09170000001',
                'purok' => 'Purok 1',
                'account_status' => 'Active',
            ]
        );

        if ($adminUser->email_verified_at === null) {
            $adminUser->forceFill(['email_verified_at' => now()])->save();
        }

        // 4. Seed demo accounts and sample requests only outside production
        if (! app()->environment('production')) {
            $staff = User::firstOrCreate(
                ['email' => 'staff@etugon.test'],
                [
                    'role_id' => $roleModels['Barangay Staff']->role_id,
                    'name' => 'Barangay Secretary',
                    'password' => Hash::make('password'),
                    'contact_number' => '09170000002',
                    'purok' => 'Purok 1',
                    'account_status' => 'Active',
                ]
            );

            $tanod = User::firstOrCreate(
                ['email' => 'tanod@etugon.test'],
                [
                    'role_id' => $roleModels['Tanod / Crew']->role_id,
                    'name' => 'Tanod Juan Santos',
                    'password' => Hash::make('password'),
                    'contact_number' => '09170000003',
                    'purok' => 'Purok 3 - Riverside',
                    'account_status' => 'Active',
                ]
            );

            $resident = User::firstOrCreate(
                ['email' => 'resident@etugon.test'],
                [
                    'role_id' => $roleModels['Resident']->role_id,
                    'name' => 'Maria Clara',
                    'password' => Hash::make('password'),
                    'contact_number' => '09178894521',
                    'purok' => 'Purok 3 - Riverside',
                    'account_status' => 'Active',
                ]
            );

            $official = User::firstOrCreate(
                ['email' => 'official@etugon.test'],
                [
                    'role_id' => $roleModels['Barangay Official']->role_id,
                    'name' => 'Punong Barangay',
                    'password' => Hash::make('password'),
                    'contact_number' => '09170000005',
                    'purok' => 'Barangay Hall',
                    'account_status' => 'Active',
                ]
            );

            foreach ([$staff, $tanod, $resident, $official] as $demoUser) {
                if ($demoUser->email_verified_at === null) {
                    $demoUser->forceFill(['email_verified_at' => now()])->save();
                }
            }

            ServiceRequest::firstOrCreate(
                ['reference_number' => 'ETG-2026-00001'],
                [
                    'resident_id' => $resident->id,
                    'category_id' => $categoryModels['Broken Streetlight']->category_id,
                    'title' => 'Busted streetlight near basketball court',
                    'description' => 'The 40W LED bulb in front of the Purok 3 basketball court is not turning on at night.',
                    'location' => 'Purok 3 - Riverside, Near Post #12',
                    'contact_number' => '09178894521',
                    'priority' => 'High',
                    'is_offline_sync' => false,
                    'status' => 'In Progress',
                ]
            );

            ServiceRequest::firstOrCreate(
                ['reference_number' => 'ETG-2026-00002'],
                [
                    'resident_id' => $resident->id,
                    'category_id' => $categoryModels['Clogged Drainage / Canal']->category_id,
                    'title' => 'Clogged drainage along main road',
                    'description' => 'Water overflows onto the street whenever it rains heavily.',
                    'location' => 'Purok 2 - Proper',
                    'contact_number' => '09178894521',
                    'priority' => 'Medium',
                    'is_offline_sync' => false,
                    'status' => 'Received',
                ]
            );
        }
    }
}
