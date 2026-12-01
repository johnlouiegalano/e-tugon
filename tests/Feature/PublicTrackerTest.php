<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Category;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\StatusHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicTrackerTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_tracker_empty_state_renders_search_helpers_and_status_guide(): void
    {
        $response = $this->get(route('requests.track'));

        $response->assertOk();
        $response->assertSee('Non-emergency barangay concerns only — for life-threatening emergencies, call');
        $response->assertSee('← Back to e-Tugon');
        $response->assertSee("Check your report's status.", false);
        $response->assertSee('Where do I find my code?');
        $response->assertSee('Lost your code?');
        $response->assertSee('Check Status');
        $response->assertSee('Paste');
        $response->assertSee('ETG-2026-00001');
        $response->assertSee('etugon_recent_tracks');
        $response->assertSee('How Ticket Statuses Work');
        $response->assertSee('Received');
        $response->assertSee('Assigned');
        $response->assertSee('In Progress');
        $response->assertSee('Resolved');
        $response->assertSee('Unable to Complete / Rejected');
        $response->assertDontSee('h-1.5 w-1.5 rounded-full bg-emerald-600', false);
        $response->assertDontSee('mobile-menu-toggle');
        $response->assertSee('pb-24 md:pb-0', false);
        $response->assertSee('grid grid-cols-5 items-end pb-2 pt-1.5', false);
        $response->assertSee(url('/#faq'), false);
        $response->assertSee('<link rel="canonical" href="'.route('requests.track').'">', false);
        $response->assertSee('<meta property="og:url" content="'.route('requests.track').'">', false);
        $response->assertSee('<meta property="og:image" content="'.asset('images/barangay-dahican-hall.jpg').'">', false);
        $response->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
    }

    public function test_public_tracker_found_ticket_displays_progress_photos_activity_and_masks_personal_info(): void
    {
        $residentRole = Role::firstOrCreate(['role_name' => 'Resident'], ['description' => 'Resident']);
        $staffRole = Role::firstOrCreate(['role_name' => 'Barangay Staff'], ['description' => 'Staff']);
        $tanodRole = Role::firstOrCreate(['role_name' => 'Tanod / Crew'], ['description' => 'Tanod']);

        $resident = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'name' => 'Private Resident Juan',
            'email' => 'private.juan@dahican.ph',
            'contact_number' => '09179998888',
            'account_status' => 'Active',
        ]);

        $staff = User::factory()->create([
            'role_id' => $staffRole->role_id,
            'name' => 'Private Staff Elena',
            'account_status' => 'Active',
        ]);

        $tanod = User::factory()->create([
            'role_id' => $tanodRole->role_id,
            'name' => 'Private Tanod Mario',
            'account_status' => 'Active',
        ]);

        $category = Category::create([
            'category_name' => 'Broken Streetlight',
            'description' => 'Streetlight issue',
            'is_active' => true,
        ]);

        $ticket = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00042',
            'title' => 'Unlit streetlamp along alley',
            'description' => 'Bulb went out last night.',
            'location' => 'Purok 3 - Riverside, House #14 Private Residence',
            'contact_number' => '09179998888',
            'status' => 'Resolved',
        ]);

        Attachment::create([
            'request_id' => $ticket->request_id,
            'attachment_type' => 'Before',
            'file_name' => 'before.jpg',
            'file_path' => 'attachments/requests/before.jpg',
        ]);

        Attachment::create([
            'request_id' => $ticket->request_id,
            'attachment_type' => 'After',
            'file_name' => 'after.jpg',
            'file_path' => 'attachments/completions/after.jpg',
        ]);

        StatusHistory::create([
            'request_id' => $ticket->request_id,
            'updated_by' => $staff->id,
            'previous_status' => 'Received',
            'new_status' => 'Assigned',
            'remarks' => 'Dispatched field responder to check fixture.',
        ]);

        StatusHistory::create([
            'request_id' => $ticket->request_id,
            'updated_by' => $tanod->id,
            'previous_status' => 'Assigned',
            'new_status' => 'Resolved',
            'remarks' => 'Replaced LED bulb and verified lighting.',
        ]);

        $response = $this->get(route('requests.track', ['ref' => 'ETG-2026-00042']));

        $response->assertOk();
        $response->assertSee('ETG-2026-00042');
        $response->assertSee('Unlit streetlamp along alley');
        $response->assertSee('Broken Streetlight');
        $response->assertSee('Purok 3 - Riverside, Brgy. Dahican');
        $response->assertSee('Copy Link');
        $response->assertSee('Ticket Progress');
        $response->assertSee('What happens next');
        $response->assertSee('Before & After Photos');
        $response->assertSee('Before Proof');
        $response->assertSee('After Proof');
        $response->assertSee('openLightbox(', false);
        $response->assertSee('Activity Log (Newest First)');
        $response->assertSee('Updated by Barangay Staff');
        $response->assertSee('Updated by Barangay Tanod / Crew');
        $response->assertSee('Dispatched field responder to check fixture.');
        $response->assertSee('Replaced LED bulb and verified lighting.');
        $response->assertSee('Report a New Concern');
        $response->assertSee('Check Another Code');

        // RA 10173 privacy masking: never leak resident/staff personal details or exact house numbers
        $response->assertDontSee('Private Resident Juan');
        $response->assertDontSee('private.juan@dahican.ph');
        $response->assertDontSee('09179998888');
        $response->assertDontSee('Private Staff Elena');
        $response->assertDontSee('Private Tanod Mario');
        $response->assertDontSee('House #14 Private Residence');
    }

    public function test_public_tracker_not_found_state_renders_calm_retry_card(): void
    {
        $response = $this->get(route('requests.track', ['ref' => 'ETG-2026-99999']));

        $response->assertOk();
        $response->assertSee('No ticket found for');
        $response->assertSee('ETG-2026-99999');
        $response->assertSee('Try Another Code');
        $response->assertSee('Go to Resident Portal');
    }
}
