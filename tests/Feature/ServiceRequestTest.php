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
}
