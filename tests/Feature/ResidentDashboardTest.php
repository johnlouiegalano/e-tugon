<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\Notification;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\StatusHistory;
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
        $staffRole = Role::firstOrCreate(
            ['role_name' => 'Barangay Staff'],
            ['description' => 'Barangay staff']
        );
        $tanodRole = Role::firstOrCreate(
            ['role_name' => 'Tanod / Crew'],
            ['description' => 'Field crew']
        );

        $resident = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'name' => 'Juan Dela Cruz',
            'contact_number' => '0917-889-4521',
            'purok' => 'Purok 3 - Riverside',
            'account_status' => 'Active',
        ]);
        $staff = User::factory()->create([
            'role_id' => $staffRole->role_id,
            'name' => 'Secretary Maria',
            'account_status' => 'Active',
        ]);
        $tanod = User::factory()->create([
            'role_id' => $tanodRole->role_id,
            'name' => 'Tanod Pedro',
            'account_status' => 'Active',
        ]);

        $category = Category::create([
            'category_name' => 'Broken Streetlight',
            'description' => 'Streetlight issue',
            'is_active' => true,
        ]);

        $otherCategory = Category::create([
            'category_name' => 'Other',
            'description' => 'Other concerns',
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

        Assignment::create([
            'request_id' => $resolvedReq->request_id,
            'assigned_to' => $tanod->id,
            'assigned_by' => $staff->id,
            'instructions' => 'Inspect and replace LED bulb.',
            'assignment_status' => 'Completed',
        ]);

        StatusHistory::create([
            'request_id' => $resolvedReq->request_id,
            'updated_by' => $staff->id,
            'previous_status' => 'Received',
            'new_status' => 'Assigned',
            'remarks' => 'Dispatched to Tanod Pedro.',
        ]);

        StatusHistory::create([
            'request_id' => $resolvedReq->request_id,
            'updated_by' => $tanod->id,
            'previous_status' => 'Assigned',
            'new_status' => 'Resolved',
            'remarks' => 'Bulb replaced and tested working.',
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

        $readNotification = Notification::create([
            'user_id' => $resident->id,
            'request_id' => $resolvedReq->request_id,
            'recipient_contact' => '0917-889-4521',
            'message' => 'e-Tugon Alert: Your ticket ETG-2026-00001 was Assigned.',
            'notification_type' => 'In-App',
            'is_read' => true,
        ]);

        $response = $this->actingAs($resident)->get(route('resident.dashboard'));

        $response->assertOk();
        $response->assertSee('sticky top-0 z-20 bg-white/95 backdrop-blur-sm border-b border-gray-200', false);
        $response->assertSee('Resident Portal');
        $response->assertSee('<span>Dashboard</span>', false);
        $response->assertDontSee('<span>Overview</span>', false);
        $response->assertSee('Submit Request');
        $response->assertSee('My Requests');
        $response->assertDontSee("tab = 'notifications'", false);
        $response->assertSee('Notifications (2)');
        $response->assertSee('1 unread');
        $response->assertSee('aria-label="Toggle notifications"', false);
        $response->assertDontSee('Public Request Tracker');
        $response->assertSee('Signed in as');
        $response->assertSee('Juan Dela Cruz');
        $response->assertSee('<div class="text-xs text-blue-200 truncate">Resident</div>', false);
        $response->assertSee('Total Submitted');
        $response->assertSee('Active / Pending');
        $response->assertSee('Resolved');
        $response->assertSee('+ Submit New Service Request');
        $response->assertSee('View My Requests');
        $response->assertSee('Recent Service Requests');
        $response->assertSee('View All Requests →');
        $response->assertSee('Saved Offline Draft Available');
        $response->assertSee('Load Draft');
        $response->assertSee('Discard Draft');
        $response->assertSee('Search ref code, title, or category...');
        $response->assertSee('Track →');
        $response->assertSee('x-show="selectedTicket !== null"', false);
        $response->assertSee('openTicketModal(' . $resolvedReq->request_id . ')', false);
        $response->assertSee('Ticket Tracking Details');
        $response->assertSee('Status Timeline');
        $response->assertSee('Tanod Pedro');
        $response->assertSee('Dispatched to Tanod Pedro.');
        $response->assertSee('Bulb replaced and tested working.');
        $response->assertDontSee(route('requests.track', ['ref' => 'ETG-2026-00001']), false);
        $response->assertSee('x-model="selectedCategory"', false);
        $response->assertSeeText('Service Category *');
        $response->assertSeeText('Contact Number *');
        $response->assertSeeText('Issue Title *');
        $response->assertSeeText('Purok / Sitio Location *');
        $response->assertSeeText('Detailed Description *');
        $response->assertSeeText('Photo Proof ("Before" Image) *');
        $response->assertSee('Pin Exact Location (Barangay Dahican GPS)');
        $response->assertSee('>Required<', false);
        $response->assertDontSee('>Optional<', false);
        $response->assertSee('id="gps-required-alert"', false);
        $response->assertSee('@submit="handleRequestSubmit($event)"', false);
        $response->assertSee('name="photo" id="photo" accept="image/png,image/jpeg" required', false);
        $response->assertSee('Specify Other Category');
        $response->assertSee('name="other_category"', false);
        $response->assertSee("String(selectedCategory) === '{$otherCategory->category_id}'", false);
        $response->assertSee('e.g. Stray animal control, damaged barangay signage, fallen tree...');
        $response->assertSee('value="Purok 3 - Riverside"', false);
        $response->assertSee('value="0917-889-4521"', false);
        $response->assertSee('photo-preview-wrapper', false);
        $response->assertSee('e-Tugon Alert: Your ticket ETG-2026-00001 is now Resolved.');
        $response->assertSee('e-Tugon Alert: Your ticket ETG-2026-00001 was Assigned.');
        $response->assertSee('bg-blue-50/70', false);
        $response->assertSee('bg-white opacity-75', false);
        $response->assertSee(route('notifications.read', $notification), false);
        $response->assertDontSee(route('notifications.read', $readNotification), false);
        $response->assertSee('Mark read');
        $response->assertSee('Before');
        $response->assertSee('After');
        $response->assertSee('Open Full Image →');
        $response->assertSee('lightboxImage = { url: att.url, label: att.type + \' Proof\' }', false);
        $response->assertSee('z-[60] flex items-center justify-center p-4 sm:p-6 bg-slate-950/80 backdrop-blur-sm', false);
        $response->assertSee('@keydown.escape.window="lightboxImage = null"', false);
        $response->assertSee('max-h-[80vh] max-w-full rounded-xl object-contain', false);
        $response->assertDontSee('<a :href="att.url" target="_blank"', false);
        $response->assertSee('bg-emerald-50 text-emerald-700', false);
        $response->assertSee('bg-[#3F6AAE]/15 text-[#3F6AAE]', false);
        $response->assertSee('bg-[#991834]/10 text-[#991834]', false);
        $response->assertSee('md:hidden space-y-3', false);
        $response->assertSee('hidden md:block overflow-x-auto', false);
        $response->assertSee('Broken Streetlight • Purok 3 - Riverside');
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
        $response->assertSee('Notifications (0)');
        $response->assertSee("You're all caught up — no unread notifications.", false);
        $response->assertDontSee('You have 0 unread');
        $response->assertDontSee('You have no unread notifications.');
        $response->assertDontSee('bg-[#991834] text-white text-[10px]', false);
    }

    public function test_resident_dashboard_shows_read_notification_history_with_zero_unread_badge(): void
    {
        $residentRole = Role::firstOrCreate(
            ['role_name' => 'Resident'],
            ['description' => 'Community resident']
        );

        $resident = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'account_status' => 'Active',
        ]);

        $readNotification = Notification::create([
            'user_id' => $resident->id,
            'recipient_contact' => '0917-889-4521',
            'message' => 'Past read alert remains visible in history.',
            'notification_type' => 'In-App',
            'is_read' => true,
        ]);

        $response = $this->actingAs($resident)->get(route('resident.dashboard'));

        $response->assertOk();
        $response->assertSee('Notifications (1)');
        $response->assertSee('Past read alert remains visible in history.');
        $response->assertSee('bg-white opacity-75', false);
        $response->assertDontSee('bg-[#991834] text-white text-[10px]', false);
        $response->assertDontSee(route('notifications.read', $readNotification), false);
        $response->assertDontSee('unread');
    }
}
