<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Category;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

    private function validPayload(Category $category, array $overrides = []): array
    {
        return array_merge([
            'category_id' => $category->category_id,
            'title' => 'Broken streetlight near basketball court',
            'description' => 'Streetlight out for two nights.',
            'location' => 'Purok 1',
            'latitude' => '6.921400',
            'longitude' => '126.254000',
            'contact_number' => '09171234567',
            'photo' => UploadedFile::fake()->image('before.jpg'),
        ], $overrides);
    }

    public function test_service_request_accepts_and_normalizes_philippine_mobile_numbers(): void
    {
        Storage::fake('public');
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
                ->post(route('requests.store'), $this->validPayload($category, [
                    'title' => "Issue for {$input}",
                    'description' => 'Streetlight out',
                    'location' => 'Purok 1',
                    'contact_number' => $input,
                ]));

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
        Storage::fake('public');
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
                ->post(route('requests.store'), $this->validPayload($category, [
                    'title' => 'Broken lamp',
                    'description' => 'Needs fix',
                    'location' => 'Purok 1',
                    'contact_number' => $invalidNumber,
                ]));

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
        Storage::fake('public');
        [$resident, $standardCategory] = $this->createResidentAndCategory();

        $otherCategory = Category::create([
            'category_name' => 'Other',
            'description' => 'Other barangay community service concerns.',
            'is_active' => true,
        ]);

        // Missing other_category fails validation when "Other" is selected.
        $this->actingAs($resident)
            ->from(route('resident.dashboard'))
            ->post(route('requests.store'), $this->validPayload($otherCategory, [
                'other_category' => '   ',
                'title' => 'Fallen branch on walkway',
                'description' => 'Blocking pedestrian path near chapel.',
                'location' => 'Purok 4',
            ]))
            ->assertRedirect(route('resident.dashboard'))
            ->assertSessionHasErrors('other_category');

        $this->assertSame(0, ServiceRequest::count());

        // Over 100 chars fails validation.
        $this->actingAs($resident)
            ->from(route('resident.dashboard'))
            ->post(route('requests.store'), $this->validPayload($otherCategory, [
                'other_category' => str_repeat('a', 101),
                'title' => 'Fallen branch on walkway',
                'description' => 'Blocking pedestrian path near chapel.',
                'location' => 'Purok 4',
            ]))
            ->assertRedirect(route('resident.dashboard'))
            ->assertSessionHasErrors('other_category');

        // Valid "Other" submission prepends [Other: ...] to description.
        $this->actingAs($resident)
            ->from(route('resident.dashboard'))
            ->post(route('requests.store'), $this->validPayload($otherCategory, [
                'other_category' => 'Stray animal control',
                'title' => 'Stray dogs near plaza',
                'description' => 'Pack of stray dogs barking at passersby.',
                'location' => 'Purok 4 - Plaza',
            ]))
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
            ->post(route('requests.store'), $this->validPayload($standardCategory, [
                'other_category' => 'Should be ignored',
                'title' => 'Flickering post light',
                'description' => 'Lamp flickers every night.',
                'location' => 'Purok 1',
            ]))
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
        Storage::fake('public');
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
            ->post(route('requests.store'), $this->validPayload($category, [
                'title' => 'Second lamp report',
                'description' => 'Still dark near the corner',
                'location' => '  purok 3-riverside, near post #12 ',
            ]));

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
            ->post(route('requests.store'), $this->validPayload($otherCategory, [
                'title' => 'Uncollected garbage',
                'description' => 'Bins full',
                'location' => 'Purok 3 - Riverside',
            ]))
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
            ->post(route('requests.store'), $this->validPayload($category, [
                'title' => 'Lamp out in Purok 1',
                'description' => 'New outage',
                'location' => 'Purok 1',
            ]))
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('warning');

        $this->actingAs($resident)
            ->from(route('resident.dashboard'))
            ->post(route('requests.store'), $this->validPayload($category, [
                'title' => 'Lamp out in Purok 10',
                'description' => 'Distinct purok',
                'location' => 'Purok 10',
            ]))
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('warning');

        $this->assertNotNull($resolvedTicket->request_id);
    }

    public function test_service_request_requires_before_photo_and_gps_coordinates(): void
    {
        Storage::fake('public');
        [$resident, $category] = $this->createResidentAndCategory();

        // 1. Missing photo returns custom validation error and does not save ticket.
        $payloadWithoutPhoto = $this->validPayload($category);
        unset($payloadWithoutPhoto['photo']);

        $this->actingAs($resident)
            ->from(route('resident.dashboard'))
            ->post(route('requests.store'), $payloadWithoutPhoto)
            ->assertRedirect(route('resident.dashboard'))
            ->assertSessionHasErrors([
                'photo' => 'Please attach a "Before" photo proof (JPEG/PNG, max 2MB).',
            ]);

        // 2. Non-image or oversized file also fails photo validation.
        $this->actingAs($resident)
            ->from(route('resident.dashboard'))
            ->post(route('requests.store'), $this->validPayload($category, [
                'photo' => UploadedFile::fake()->create('document.pdf', 120, 'application/pdf'),
            ]))
            ->assertRedirect(route('resident.dashboard'))
            ->assertSessionHasErrors('photo');

        $this->actingAs($resident)
            ->from(route('resident.dashboard'))
            ->post(route('requests.store'), $this->validPayload($category, [
                'photo' => UploadedFile::fake()->image('oversized.jpg')->size(2500),
            ]))
            ->assertRedirect(route('resident.dashboard'))
            ->assertSessionHasErrors('photo');

        // 3. Missing latitude / longitude returns custom validation errors.
        $this->actingAs($resident)
            ->from(route('resident.dashboard'))
            ->post(route('requests.store'), $this->validPayload($category, [
                'latitude' => '',
                'longitude' => '',
            ]))
            ->assertRedirect(route('resident.dashboard'))
            ->assertSessionHasErrors([
                'latitude' => 'Please pin the exact location on the map or click "Use My GPS Location".',
                'longitude' => 'Please pin the exact location on the map or click "Use My GPS Location".',
            ]);

        $this->assertSame(0, ServiceRequest::count());
        $this->assertSame(0, Attachment::count());

        // 4. Complete submission with GPS + Before photo succeeds and stores attachment.
        $this->actingAs($resident)
            ->from(route('resident.dashboard'))
            ->post(route('requests.store'), $this->validPayload($category, [
                'title' => 'Verified complete submission',
                'latitude' => '6.921400',
                'longitude' => '126.254000',
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('resident.dashboard'));

        $ticket = ServiceRequest::where('title', 'Verified complete submission')->firstOrFail();
        $attachment = Attachment::where('request_id', $ticket->request_id)->firstOrFail();

        $this->assertSame('Before', $attachment->attachment_type);
        Storage::disk('public')->assertExists($attachment->file_path);
    }

    public function test_consecutive_service_requests_generate_unique_non_sequential_reference_numbers(): void
    {
        Storage::fake('public');
        [$resident, $category] = $this->createResidentAndCategory();

        $this->actingAs($resident)
            ->from(route('resident.dashboard'))
            ->post(route('requests.store'), $this->validPayload($category, [
                'title' => 'First consecutive request',
                'location' => 'Purok 1',
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('resident.dashboard'));

        $this->actingAs($resident)
            ->from(route('resident.dashboard'))
            ->post(route('requests.store'), $this->validPayload($category, [
                'title' => 'Second consecutive request',
                'location' => 'Purok 2',
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('resident.dashboard'));

        $firstTicket = ServiceRequest::where('title', 'First consecutive request')->firstOrFail();
        $secondTicket = ServiceRequest::where('title', 'Second consecutive request')->firstOrFail();

        $this->assertMatchesRegularExpression('/^ETG-\d{4}-\d{5}$/', $firstTicket->reference_number);
        $this->assertMatchesRegularExpression('/^ETG-\d{4}-\d{5}$/', $secondTicket->reference_number);
        $this->assertNotSame($firstTicket->reference_number, $secondTicket->reference_number);

        $firstDigits = (int) substr($firstTicket->reference_number, -5);
        $secondDigits = (int) substr($secondTicket->reference_number, -5);

        $this->assertGreaterThanOrEqual(10000, $firstDigits);
        $this->assertGreaterThanOrEqual(10000, $secondDigits);
        $this->assertNotSame($firstDigits + 1, $secondDigits);
    }
}
