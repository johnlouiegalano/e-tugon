<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceRequestTest extends TestCase
{
    use RefreshDatabase;

    private function createResidentAndCategory(): array
    {
        $residentRole = Role::firstOrCreate(
            ['role_name' => 'Resident'],
            ['description' => 'Community resident']
        );

        $resident = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'account_status' => 'Active',
        ]);

        $category = Category::create([
            'category_name' => 'Broken Streetlight',
            'description' => 'Streetlight issue',
            'is_active' => true,
        ]);

        return [$resident, $category];
    }

    public function test_service_request_accepts_and_normalizes_philippine_mobile_numbers(): void
    {
        [$resident, $category] = $this->createResidentAndCategory();

        $cases = [
            '09973243678' => '09973243678',
            '0917-889-4521' => '09178894521',
            '+63 997-324-3678' => '09973243678',
            '+639171234567' => '09171234567',
        ];

        foreach ($cases as $input => $expected) {
            $response = $this
                ->actingAs($resident)
                ->from(route('resident.dashboard'))
                ->post(route('requests.store'), [
                    'category_id' => $category->category_id,
                    'title' => "Issue for {$input}",
                    'description' => 'Streetlight out',
                    'location' => 'Purok 1',
                    'contact_number' => $input,
                ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('resident.dashboard'));

            $this->assertDatabaseHas('service_requests', [
                'title' => "Issue for {$input}",
                'contact_number' => $expected,
            ]);
        }
    }

    public function test_service_request_rejects_invalid_philippine_mobile_numbers(): void
    {
        [$resident, $category] = $this->createResidentAndCategory();

        $invalidNumbers = [
            '123456',
            '0917123456',
            '091712345678',
            '08171234567',
            '+638171234567',
            '639171234567',
            '0917abc4567',
        ];

        foreach ($invalidNumbers as $invalidNumber) {
            $response = $this
                ->actingAs($resident)
                ->from(route('resident.dashboard'))
                ->post(route('requests.store'), [
                    'category_id' => $category->category_id,
                    'title' => 'Broken lamp',
                    'description' => 'Needs fix',
                    'location' => 'Purok 1',
                    'contact_number' => $invalidNumber,
                ]);

            $response
                ->assertRedirect(route('resident.dashboard'))
                ->assertSessionHasErrors([
                    'contact_number' => 'Contact number must be an 11-digit Philippine mobile number starting with 09 (or +639).',
                ]);
        }

        $this->assertSame(0, ServiceRequest::count());
    }

    public function test_other_category_requires_other_category_field_and_prepends_it_to_description(): void
    {
        [$resident, $standardCategory] = $this->createResidentAndCategory();

        $otherCategory = Category::create([
            'category_name' => 'Other',
            'description' => 'Other barangay community service concerns.',
            'is_active' => true,
        ]);

        // Missing other_category fails validation when "Other" is selected.
        $this->actingAs($resident)
            ->from(route('resident.dashboard'))
            ->post(route('requests.store'), [
                'category_id' => $otherCategory->category_id,
                'other_category' => '   ',
                'title' => 'Fallen branch on walkway',
                'description' => 'Blocking pedestrian path near chapel.',
                'location' => 'Purok 4',
                'contact_number' => '09171234567',
            ])
            ->assertRedirect(route('resident.dashboard'))
            ->assertSessionHasErrors('other_category');

        $this->assertSame(0, ServiceRequest::count());

        // Over 100 chars fails validation.
        $this->actingAs($resident)
            ->from(route('resident.dashboard'))
            ->post(route('requests.store'), [
                'category_id' => $otherCategory->category_id,
                'other_category' => str_repeat('a', 101),
                'title' => 'Fallen branch on walkway',
                'description' => 'Blocking pedestrian path near chapel.',
                'location' => 'Purok 4',
                'contact_number' => '09171234567',
            ])
            ->assertRedirect(route('resident.dashboard'))
            ->assertSessionHasErrors('other_category');

        // Valid "Other" submission prepends [Other: ...] to description.
        $this->actingAs($resident)
            ->from(route('resident.dashboard'))
            ->post(route('requests.store'), [
                'category_id' => $otherCategory->category_id,
                'other_category' => 'Stray animal control',
                'title' => 'Stray dogs near plaza',
                'description' => 'Pack of stray dogs barking at passersby.',
                'location' => 'Purok 4 - Plaza',
                'contact_number' => '09171234567',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('resident.dashboard'));

        $this->assertDatabaseHas('service_requests', [
            'category_id' => $otherCategory->category_id,
            'title' => 'Stray dogs near plaza',
            'description' => '[Other: Stray animal control] Pack of stray dogs barking at passersby.',
        ]);

        // Standard category ignores other_category and keeps description unchanged.
        $this->actingAs($resident)
            ->from(route('resident.dashboard'))
            ->post(route('requests.store'), [
                'category_id' => $standardCategory->category_id,
                'other_category' => 'Should be ignored',
                'title' => 'Flickering post light',
                'description' => 'Lamp flickers every night.',
                'location' => 'Purok 1',
                'contact_number' => '09171234567',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('resident.dashboard'));

        $this->assertDatabaseHas('service_requests', [
            'category_id' => $standardCategory->category_id,
            'title' => 'Flickering post light',
            'description' => 'Lamp flickers every night.',
        ]);
    }

    public function test_duplicate_active_request_flashes_warning_without_blocking_submission(): void
    {
        [$resident, $category] = $this->createResidentAndCategory();

        $otherCategory = Category::create([
            'category_name' => 'Waste Collection',
            'description' => 'Garbage pickup',
            'is_active' => true,
        ]);

        $existingActive = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00010',
            'title' => 'Dark lamp near riverside',
            'description' => 'Initial report',
            'location' => 'Purok 3 - Riverside',
            'contact_number' => '09171234567',
            'status' => 'In Progress',
        ]);

        // Matching category + similar/case-insensitive location flashes warning and still saves ticket.
        $duplicateResponse = $this->actingAs($resident)
            ->from(route('resident.dashboard'))
            ->post(route('requests.store'), [
                'category_id' => $category->category_id,
                'title' => 'Second lamp report',
                'description' => 'Still dark near the corner',
                'location' => '  purok 3-riverside, near post #12 ',
                'contact_number' => '09171234567',
            ]);

        $duplicateResponse
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('resident.dashboard'))
            ->assertSessionHas('success')
            ->assertSessionHas(
                'warning',
                "Note: A similar active ticket ({$existingActive->reference_number}) already exists in this area. Barangay Staff will review for duplicates."
            );

        $this->assertDatabaseHas('service_requests', [
            'title' => 'Second lamp report',
            'category_id' => $category->category_id,
        ]);

        // Following redirect renders the warning banner on resident dashboard.
        $this->actingAs($resident)
            ->withSession([
                'warning' => "Note: A similar active ticket ({$existingActive->reference_number}) already exists in this area. Barangay Staff will review for duplicates.",
            ])
            ->get(route('resident.dashboard'))
            ->assertOk()
            ->assertSee("Note: A similar active ticket ({$existingActive->reference_number}) already exists in this area. Barangay Staff will review for duplicates.");

        // Different category at the same location does NOT flash a duplicate warning.
        $this->actingAs($resident)
            ->from(route('resident.dashboard'))
            ->post(route('requests.store'), [
                'category_id' => $otherCategory->category_id,
                'title' => 'Uncollected garbage',
                'description' => 'Bins full',
                'location' => 'Purok 3 - Riverside',
                'contact_number' => '09171234567',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('warning');

        // Resolved / Rejected tickets do NOT trigger duplicate warnings.
        $resolvedTicket = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00011',
            'title' => 'Old fixed lamp',
            'description' => 'Fixed already',
            'location' => 'Purok 1',
            'contact_number' => '09171234567',
            'status' => 'Resolved',
        ]);

        // Purok 1 vs Purok 10 also does not false-match.
        $this->actingAs($resident)
            ->from(route('resident.dashboard'))
            ->post(route('requests.store'), [
                'category_id' => $category->category_id,
                'title' => 'Lamp out in Purok 1',
                'description' => 'New outage',
                'location' => 'Purok 1',
                'contact_number' => '09171234567',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('warning');

        $this->actingAs($resident)
            ->from(route('resident.dashboard'))
            ->post(route('requests.store'), [
                'category_id' => $category->category_id,
                'title' => 'Lamp out in Purok 10',
                'description' => 'Distinct purok',
                'location' => 'Purok 10',
                'contact_number' => '09171234567',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('warning');

        $this->assertNotNull($resolvedTicket->request_id);
    }
}
