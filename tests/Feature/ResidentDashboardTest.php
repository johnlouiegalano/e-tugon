<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Category;
use App\Models\Notification;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResidentDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_resident_dashboard_renders_sidebar_kpis_prefilled_form_notifications_and_requests(): void
    {
        $residentRole = Role::firstOrCreate(
            ['role_name' => 'Resident'],
            ['description' => 'Community resident']
        );

        $resident = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'name' => 'Juan Dela Cruz',
            'contact_number' => '0917-889-4521',
            'purok' => 'Purok 3 - Riverside',
            'account_status' => 'Active',
        ]);

        $category = Category::create([
            'category_name' => 'Broken Streetlight',
            'description' => 'Streetlight issue',
            'is_active' => true,
        ]);

        $resolvedReq = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00001',
            'title' => 'Fixed Lamp Post',
            'description' => 'Repaired bulb',
            'location' => 'Purok 3 - Riverside',
            'contact_number' => '0917-889-4521',
            'status' => 'Resolved',
        ]);

        Attachment::create([
            'request_id' => $resolvedReq->request_id,
            'attachment_type' => 'Before',
            'file_name' => 'before.jpg',
            'file_path' => 'attachments/requests/before.jpg',
        ]);

        Attachment::create([
            'request_id' => $resolvedReq->request_id,
            'attachment_type' => 'After',
            'file_name' => 'after.jpg',
            'file_path' => 'attachments/completions/after.jpg',
        ]);

        ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00002',
            'title' => 'Active Lamp Check',
            'description' => 'Needs inspection',
            'location' => 'Purok 3 - Riverside',
            'contact_number' => '0917-889-4521',
            'status' => 'In Progress',
        ]);

        ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00003',
            'title' => 'Unreachable Site',
            'description' => 'Road closed',
            'location' => 'Purok 3 - Riverside',
            'contact_number' => '0917-889-4521',
            'status' => 'Unable to Complete',
        ]);

        $notification = Notification::create([
            'user_id' => $resident->id,
            'request_id' => $resolvedReq->request_id,
            'recipient_contact' => '0917-889-4521',
            'message' => 'e-Tugon Alert: Your ticket ETG-2026-00001 is now Resolved.',
            'notification_type' => 'In-App',
            'is_read' => false,
        ]);

        $response = $this->actingAs($resident)->get(route('resident.dashboard'));

        $response->assertOk();
        $response->assertSee('Resident Portal');
        $response->assertSee('Overview');
        $response->assertSee('Submit Request');
        $response->assertSee('My Requests');
        $response->assertSee('Notifications');
        $response->assertSee('Public Request Tracker');
        $response->assertSee('Signed in as');
        $response->assertSee('Juan Dela Cruz');
        $response->assertSee('Total Submitted');
        $response->assertSee('Active / Pending');
        $response->assertSee('Resolved');
        $response->assertSee('value="Purok 3 - Riverside"', false);
        $response->assertSee('value="0917-889-4521"', false);
        $response->assertSee('photo-preview-wrapper', false);
        $response->assertSee('e-Tugon Alert: Your ticket ETG-2026-00001 is now Resolved.');
        $response->assertSee(route('notifications.read', $notification), false);
        $response->assertSee(route('requests.track', ['ref' => 'ETG-2026-00001']), false);
        $response->assertSee('Before');
        $response->assertSee('After');
        $response->assertSee('bg-emerald-50 text-emerald-700', false);
        $response->assertSee('bg-[#3F6AAE]/15 text-[#3F6AAE]', false);
        $response->assertSee('bg-[#991834]/10 text-[#991834]', false);
    }

    public function test_resident_dashboard_hides_notification_banner_when_no_unread_notifications(): void
    {
        $residentRole = Role::firstOrCreate(
            ['role_name' => 'Resident'],
            ['description' => 'Community resident']
        );

        $resident = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'account_status' => 'Active',
        ]);

        $response = $this->actingAs($resident)->get(route('resident.dashboard'));

        $response->assertOk();
        $response->assertSee('You have no unread notifications.');
        $response->assertDontSee('You have 0 unread');
    }
}
