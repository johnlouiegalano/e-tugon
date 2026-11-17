<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed 5 Roles
        DB::table('roles')->insert([
            ['role_name' => 'Administrator',     'description' => 'System administrator with full configuration and audit access.'],
            ['role_name' => 'Barangay Official', 'description' => 'Punong Barangay / Sangguniang Barangay executive analytics access.'],
            ['role_name' => 'Barangay Staff',    'description' => 'Barangay Secretary / desk staff for triage and dispatch.'],
            ['role_name' => 'Tanod / Crew',      'description' => 'Field responder updating on-site task status and proof photos.'],
            ['role_name' => 'Resident',          'description' => 'Community resident submitting and tracking service requests.'],
        ]);

        // 2. Seed 7 Categories
        DB::table('categories')->insert([
            ['category_name' => 'Broken Streetlight',        'description' => 'Non-functioning or damaged public streetlights.', 'is_active' => true],
            ['category_name' => 'Clogged Drainage / Canal',  'description' => 'Blocked drainage canals causing water buildup.', 'is_active' => true],
            ['category_name' => 'Waste Dump / Sanitation',   'description' => 'Uncollected garbage or illegal dumping.', 'is_active' => true],
            ['category_name' => 'Road Hazard / Obstruction', 'description' => 'Potholes, fallen branches, or blocked pathways.', 'is_active' => true],
            ['category_name' => 'Noise Complaint',           'description' => 'Late-night disturbances or excessive noise.', 'is_active' => true],
            ['category_name' => 'Public Safety',             'description' => 'Non-emergency community safety concerns.', 'is_active' => true],
            ['category_name' => 'Other',                     'description' => 'Other barangay community service concerns.', 'is_active' => true],
        ]);

        // 3. Seed Sample Users (Password for all: password)
        $now = now();
        DB::table('users')->insert([
            [
                'role_id' => 1, 'name' => 'System Administrator', 'email' => config('app.admin_email') ?: 'admin@etugon.test',
                'password' => Hash::make('password'), 'contact_number' => '09170000001',
                'purok' => 'Purok 1', 'account_status' => 'Active', 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'role_id' => 3, 'name' => 'Barangay Secretary', 'email' => 'staff@etugon.test',
                'password' => Hash::make('password'), 'contact_number' => '09170000002',
                'purok' => 'Purok 1', 'account_status' => 'Active', 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'role_id' => 4, 'name' => 'Tanod Juan Santos', 'email' => 'tanod@etugon.test',
                'password' => Hash::make('password'), 'contact_number' => '09170000003',
                'purok' => 'Purok 3 - Riverside', 'account_status' => 'Active', 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'role_id' => 5, 'name' => 'Maria Clara', 'email' => 'resident@etugon.test',
                'password' => Hash::make('password'), 'contact_number' => '09178894521',
                'purok' => 'Purok 3 - Riverside', 'account_status' => 'Active', 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'role_id' => 2, 'name' => 'Punong Barangay', 'email' => 'official@etugon.test',
                'password' => Hash::make('password'), 'contact_number' => '09170000005',
                'purok' => 'Barangay Hall', 'account_status' => 'Active', 'created_at' => $now, 'updated_at' => $now,
            ],
        ]);

        // 4. Seed Sample Service Requests
        DB::table('service_requests')->insert([
            [
                'resident_id' => 4, 'category_id' => 1, 'reference_number' => 'ETG-2026-00001',
                'title' => 'Busted streetlight near basketball court',
                'description' => 'The 40W LED bulb in front of the Purok 3 basketball court is not turning on at night.',
                'location' => 'Purok 3 - Riverside, Near Post #12', 'contact_number' => '09178894521',
                'priority' => 'High', 'is_offline_sync' => false, 'status' => 'In Progress',
                'submitted_at' => $now, 'updated_at' => $now,
            ],
            [
                'resident_id' => 4, 'category_id' => 2, 'reference_number' => 'ETG-2026-00002',
                'title' => 'Clogged drainage along main road',
                'description' => 'Water overflows onto the street whenever it rains heavily.',
                'location' => 'Purok 2 - Proper', 'contact_number' => '09178894521',
                'priority' => 'Medium', 'is_offline_sync' => false, 'status' => 'Received',
                'submitted_at' => $now, 'updated_at' => $now,
            ],
        ]);
    }
}