<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\Notification;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TanodDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_tanod_dashboard_renders_sidebar_notifications_kpis_filters_and_deduplicated_task_cards(): void
    {
        $tanodRole = Role::firstOrCreate(
            ['role_name' => 'Tanod / Crew'],
            ['description' => 'Field response crew']
        );
        $staffRole = Role::firstOrCreate(
            ['role_name' => 'Barangay Staff'],
            ['description' => 'Dispatch staff']
        );
        $residentRole = Role::firstOrCreate(
            ['role_name' => 'Resident'],
            ['description' => 'Community resident']
        );

        $tanod = User::factory()->create([
            'role_id' => $tanodRole->role_id,
            'name' => 'Tanod Pedro',
            'account_status' => 'Active',
        ]);
        $staff = User::factory()->create([
            'role_id' => $staffRole->role_id,
            'name' => 'Secretary Maria',
            'account_status' => 'Active',
        ]);
        $resident = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'name' => 'Juan Dela Cruz',
            'account_status' => 'Active',
        ]);

        $category = Category::create([
            'category_name' => 'Broken Streetlight',
            'description' => 'Streetlight issue',
            'is_active' => true,
        ]);

        $activeRequest = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00011',
            'title' => 'Flickering Lamp Near Market',
            'description' => 'Needs bulb check',
            'location' => 'Purok 2 - Market',
            'contact_number' => '09171110001',
            'priority' => 'High',
            'status' => 'In Progress',
        ]);

        Attachment::create([
            'request_id' => $activeRequest->request_id,
            'attachment_type' => 'Before',
            'file_name' => 'before.jpg',
            'file_path' => 'attachments/requests/before.jpg',
        ]);

        // Simulate reopened reassignment for the same request to ensure deduplication shows only the latest assignment.
        Assignment::create([
            'request_id' => $activeRequest->request_id,
            'assigned_to' => $tanod->id,
            'assigned_by' => $staff->id,
            'instructions' => 'Old initial instruction should not duplicate.',
            'assignment_status' => 'Assigned',
        ]);

        Assignment::create([
            'request_id' => $activeRequest->request_id,
            'assigned_to' => $tanod->id,
            'assigned_by' => $staff->id,
            'instructions' => 'Bring ladder and spare LED unit.',
            'assignment_status' => 'Assigned',
        ]);

        $resolvedRequest = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00012',
            'title' => 'Dark Alley Post',
            'description' => 'Replaced fixture',
            'location' => 'Purok 4',
            'contact_number' => '09171110002',
            'priority' => 'Medium',
            'status' => 'Resolved',
        ]);

        Attachment::create([
            'request_id' => $resolvedRequest->request_id,
            'attachment_type' => 'After',
            'file_name' => 'after.jpg',
            'file_path' => 'attachments/completions/after.jpg',
        ]);

        Assignment::create([
            'request_id' => $resolvedRequest->request_id,
            'assigned_to' => $tanod->id,
            'assigned_by' => $staff->id,
            'instructions' => 'Inspect corner lamp post.',
            'assignment_status' => 'Assigned',
        ]);

        Notification::create([
            'user_id' => $tanod->id,
            'request_id' => $activeRequest->request_id,
            'message' => 'New task assigned: ETG-2026-00011 (Flickering Lamp Near Market).',
            'notification_type' => 'In-App',
            'is_read' => false,
        ]);

        Notification::create([
            'user_id' => $tanod->id,
            'request_id' => $resolvedRequest->request_id,
            'message' => 'New task assigned: ETG-2026-00012 (Dark Alley Post).',
            'notification_type' => 'In-App',
            'is_read' => true,
        ]);

        $response = $this->actingAs($tanod)->get(route('tanod.dashboard'));

        $response->assertOk();
        $response->assertSee('Tanod / Crew Portal');
        $response->assertSee('All Field Tasks');
        $response->assertSee('Active Tasks');
        $response->assertSee('Completed / Locked');
        $response->assertSee('Signed in as');
        $response->assertSee('Tanod Pedro');
        $response->assertSee('Tanod / Crew Field Tasks');
        $response->assertSee('Field dispatch & on-site resolution — Barangay Dahican');
        $response->assertSee('aria-label="Toggle notifications"', false);
        $response->assertSee('Notifications (2)');
        $response->assertSee('1 unread');
        $response->assertSee('Total Assigned');
        $response->assertSee('Active / In Progress');
        $response->assertSee('Unable to Complete');
        $response->assertSee('All Active');
        $response->assertSee('All Completed');
        $response->assertSee('Search ticket, title, category, or purok...');
        $response->assertSee('w-full sm:w-80', false);
        $response->assertSee('bg-slate-50/80 border border-slate-200/70 rounded-xl p-4 mt-4', false);
        $response->assertSee('ETG-2026-00011');
        $response->assertSee('ETG-2026-00012');
        $response->assertSee('Bring ladder and spare LED unit.');
        $response->assertDontSee('Old initial instruction should not duplicate.');
        $response->assertSee('View Before Photo →');
        $response->assertSee('View After Photo →');
        $response->assertSee('z-[60] flex items-center justify-center p-4 sm:p-6 bg-slate-950/80 backdrop-blur-sm', false);
        $response->assertSee('@keydown.escape.window="lightboxImage = null"', false);
        $response->assertSee('Task Locked (Resolved). Contact Barangay Staff if this ticket needs to be reopened.');
        $response->assertSee(route('requests.updateStatus', $activeRequest), false);
        $response->assertDontSee(route('requests.updateStatus', $resolvedRequest), false);

        // Verify the active ticket card renders only once (not duplicated by two assignments).
        $this->assertSame(1, substr_count($response->getContent(), '>Flickering Lamp Near Market</h3>'));
    }

    public function test_tanod_can_mark_notification_read_and_update_active_task(): void
    {
        $tanodRole = Role::firstOrCreate(
            ['role_name' => 'Tanod / Crew'],
            ['description' => 'Field response crew']
        );
        $residentRole = Role::firstOrCreate(
            ['role_name' => 'Resident'],
            ['description' => 'Community resident']
        );

        $tanod = User::factory()->create([
            'role_id' => $tanodRole->role_id,
            'account_status' => 'Active',
        ]);
        $resident = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'account_status' => 'Active',
        ]);
        $category = Category::create([
            'category_name' => 'Clogged Drainage',
            'description' => 'Drainage issue',
            'is_active' => true,
        ]);
        $serviceRequest = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00099',
            'title' => 'Blocked Culvert',
            'description' => 'Water overflowing',
            'location' => 'Purok 5',
            'contact_number' => '09171119999',
            'status' => 'Assigned',
        ]);

        Assignment::create([
            'request_id' => $serviceRequest->request_id,
            'assigned_to' => $tanod->id,
            'assigned_by' => $tanod->id,
            'assignment_status' => 'Assigned',
        ]);

        $notification = Notification::create([
            'user_id' => $tanod->id,
            'request_id' => $serviceRequest->request_id,
            'message' => 'New task assigned: ETG-2026-00099.',
            'notification_type' => 'In-App',
            'is_read' => false,
        ]);

        $this->actingAs($tanod)
            ->post(route('notifications.read', $notification))
            ->assertRedirect();

        $this->assertTrue((bool) $notification->fresh()->is_read);

        Storage::fake('public');

        $this->actingAs($tanod)
            ->patch(route('requests.updateStatus', $serviceRequest), [
                'status' => 'Resolved',
                'remarks' => 'Cleared debris.',
                'after_photo' => UploadedFile::fake()->image('after.jpg'),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame('Resolved', $serviceRequest->fresh()->status);
        $this->assertDatabaseHas('attachments', [
            'request_id' => $serviceRequest->request_id,
            'attachment_type' => 'After',
        ]);
    }

    public function test_resolving_ticket_requires_after_photo_unless_one_already_exists(): void
    {
        $tanodRole = Role::firstOrCreate(
            ['role_name' => 'Tanod / Crew'],
            ['description' => 'Field response crew']
        );
        $staffRole = Role::firstOrCreate(
            ['role_name' => 'Barangay Staff'],
            ['description' => 'Dispatch staff']
        );
        $residentRole = Role::firstOrCreate(
            ['role_name' => 'Resident'],
            ['description' => 'Community resident']
        );

        $tanod = User::factory()->create([
            'role_id' => $tanodRole->role_id,
            'account_status' => 'Active',
        ]);
        $staff = User::factory()->create([
            'role_id' => $staffRole->role_id,
            'account_status' => 'Active',
        ]);
        $resident = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'account_status' => 'Active',
        ]);

        $category = Category::create([
            'category_name' => 'Clogged Drainage',
            'description' => 'Drainage issue',
            'is_active' => true,
        ]);

        $ticketWithoutAfter = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00201',
            'title' => 'Blocked Canal',
            'description' => 'Needs clearing',
            'location' => 'Purok 2',
            'contact_number' => '09171112222',
            'status' => 'Assigned',
        ]);

        Assignment::create([
            'request_id' => $ticketWithoutAfter->request_id,
            'assigned_to' => $tanod->id,
            'assigned_by' => $staff->id,
            'assignment_status' => 'Assigned',
        ]);

        $dashboardResponse = $this->actingAs($tanod)->get(route('tanod.dashboard'));
        $dashboardResponse->assertOk();
        $dashboardResponse->assertSee('"After" Proof Photo (Required for Resolved)', false);
        $dashboardResponse->assertSee('x-bind:required="selectedStatus === \'Resolved\' && !hasAfterPhoto"', false);

        // Resolving without an After photo fails validation and keeps status unchanged.
        $this->actingAs($tanod)
            ->from(route('tanod.dashboard'))
            ->followingRedirects()
            ->patch(route('requests.updateStatus', $ticketWithoutAfter), [
                'submitted_request_id' => $ticketWithoutAfter->request_id,
                'status' => 'Resolved',
                'remarks' => 'Attempted resolve without photo',
            ])
            ->assertOk()
            ->assertSee('An &quot;After&quot; completion photo is required before marking a ticket as Resolved (BR-03).', false);

        $this->assertSame('Assigned', $ticketWithoutAfter->fresh()->status);

        // In Progress and Unable to Complete remain optional for after_photo.
        $this->actingAs($tanod)
            ->patch(route('requests.updateStatus', $ticketWithoutAfter), [
                'status' => 'In Progress',
                'remarks' => 'Clearing underway.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $this->assertSame('In Progress', $ticketWithoutAfter->fresh()->status);

        $this->actingAs($tanod)
            ->patch(route('requests.updateStatus', $ticketWithoutAfter), [
                'status' => 'Unable to Complete',
                'remarks' => 'Flooded road.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $this->assertSame('Unable to Complete', $ticketWithoutAfter->fresh()->status);

        // Staff rejecting a ticket does not require an After photo.
        $ticketToReject = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00202',
            'title' => 'Duplicate Report',
            'description' => 'Duplicate',
            'location' => 'Purok 2',
            'contact_number' => '09171112223',
            'status' => 'Received',
        ]);

        $this->actingAs($staff)
            ->patch(route('requests.updateStatus', $ticketToReject), [
                'status' => 'Rejected',
                'remarks' => 'Duplicate ticket.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $this->assertSame('Rejected', $ticketToReject->fresh()->status);

        // Resolving a ticket that already has an After attachment succeeds without re-uploading.
        $ticketWithExistingAfter = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00203',
            'title' => 'Already Photographed Canal',
            'description' => 'Photo already uploaded earlier',
            'location' => 'Purok 3',
            'contact_number' => '09171112224',
            'status' => 'In Progress',
        ]);

        Assignment::create([
            'request_id' => $ticketWithExistingAfter->request_id,
            'assigned_to' => $tanod->id,
            'assigned_by' => $staff->id,
            'assignment_status' => 'Assigned',
        ]);

        Attachment::create([
            'request_id' => $ticketWithExistingAfter->request_id,
            'attachment_type' => 'After',
            'file_name' => 'existing-after.jpg',
            'file_path' => 'attachments/completions/existing-after.jpg',
        ]);

        $this->actingAs($tanod)
            ->patch(route('requests.updateStatus', $ticketWithExistingAfter), [
                'status' => 'Resolved',
                'remarks' => 'Finalized using existing After proof.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $this->assertSame('Resolved', $ticketWithExistingAfter->fresh()->status);
    }
}
