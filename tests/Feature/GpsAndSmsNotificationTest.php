<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Category;
use App\Models\Notification;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\SmsGatewayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GpsAndSmsNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function seedRolesAndCategory(): array
    {
        $residentRole = Role::firstOrCreate(
            ['role_name' => 'Resident'],
            ['description' => 'Community resident']
        );
        $staffRole = Role::firstOrCreate(
            ['role_name' => 'Barangay Staff'],
            ['description' => 'Dispatch staff']
        );
        $tanodRole = Role::firstOrCreate(
            ['role_name' => 'Tanod / Crew'],
            ['description' => 'Field response crew']
        );

        $category = Category::create([
            'category_name' => 'Broken Streetlight',
            'description' => 'Streetlight issue',
            'is_active' => true,
        ]);

        return [$residentRole, $staffRole, $tanodRole, $category];
    }

    public function test_submitting_request_saves_gps_coordinates_and_records_sms_notification(): void
    {
        Storage::fake('public');
        [$residentRole, , , $category] = $this->seedRolesAndCategory();

        $resident = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'contact_number' => '09178894521',
            'purok' => 'Purok 3 - Dahican',
            'account_status' => 'Active',
        ]);

        Log::spy();

        $response = $this->actingAs($resident)
            ->from(route('resident.dashboard'))
            ->post(route('requests.store'), [
                'category_id' => $category->category_id,
                'title' => 'Dark lamp post near beachfront',
                'description' => 'Lamp post #8 has been out for two nights.',
                'location' => 'Purok 3 - Dahican Beachfront',
                'latitude' => '6.921400',
                'longitude' => '126.254000',
                'contact_number' => '0917-889-4521',
                'photo' => UploadedFile::fake()->image('before.jpg'),
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('resident.dashboard'));

        $ticket = ServiceRequest::firstOrFail();

        $this->assertEqualsWithDelta(6.9214, (float) $ticket->latitude, 0.000001);
        $this->assertEqualsWithDelta(126.2540, (float) $ticket->longitude, 0.000001);

        $this->assertDatabaseHas('attachments', [
            'request_id' => $ticket->request_id,
            'attachment_type' => 'Before',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $resident->id,
            'request_id' => $ticket->request_id,
            'recipient_contact' => '09178894521',
            'notification_type' => 'SMS',
            'message' => "e-Tugon Alert: Your request {$ticket->reference_number} has been received by Barangay Dahican.",
        ]);

        Log::shouldHaveReceived('info')
            ->once()
            ->withArgs(fn (string $log) => str_contains($log, 'e-Tugon SMS Simulation [09178894521]')
                && str_contains($log, $ticket->reference_number));
    }

    public function test_service_request_validates_gps_coordinate_ranges_and_requires_coordinates(): void
    {
        Storage::fake('public');
        [$residentRole, , , $category] = $this->seedRolesAndCategory();

        $resident = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'account_status' => 'Active',
        ]);

        // Out-of-bounds coordinates fail validation.
        $this->actingAs($resident)
            ->from(route('resident.dashboard'))
            ->post(route('requests.store'), [
                'category_id' => $category->category_id,
                'title' => 'Invalid coordinates check',
                'description' => 'Out of bounds lat/lng.',
                'location' => 'Purok 1',
                'latitude' => '95.1234',
                'longitude' => '-185.5678',
                'contact_number' => '09171234567',
                'photo' => UploadedFile::fake()->image('before.jpg'),
            ])
            ->assertRedirect(route('resident.dashboard'))
            ->assertSessionHasErrors(['latitude', 'longitude']);

        $this->assertSame(0, ServiceRequest::count());

        // Blank/omitted coordinates are rejected with custom required messages.
        $this->actingAs($resident)
            ->from(route('resident.dashboard'))
            ->post(route('requests.store'), [
                'category_id' => $category->category_id,
                'title' => 'Request without GPS pin',
                'description' => 'Submitted with Purok text only.',
                'location' => 'Purok 2 - Proper',
                'latitude' => '',
                'longitude' => '',
                'contact_number' => '09171234567',
                'photo' => UploadedFile::fake()->image('before.jpg'),
            ])
            ->assertRedirect(route('resident.dashboard'))
            ->assertSessionHasErrors([
                'latitude' => 'Please pin the exact location on the map or click "Use My GPS Location".',
                'longitude' => 'Please pin the exact location on the map or click "Use My GPS Location".',
            ]);

        $this->assertSame(0, ServiceRequest::count());
    }

    public function test_gps_picker_and_view_gps_pin_badges_render_on_resident_staff_and_tanod_portals(): void
    {
        [$residentRole, $staffRole, $tanodRole, $category] = $this->seedRolesAndCategory();

        $resident = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'account_status' => 'Active',
        ]);
        $staff = User::factory()->create([
            'role_id' => $staffRole->role_id,
            'account_status' => 'Active',
        ]);
        $tanod = User::factory()->create([
            'role_id' => $tanodRole->role_id,
            'account_status' => 'Active',
        ]);

        // Before any pinned ticket exists, View GPS Pin badge is absent while Resident GPS picker controls render.
        $this->actingAs($resident)
            ->get(route('resident.dashboard'))
            ->assertOk()
            ->assertSee('Pin Exact Location (Barangay Dahican GPS)')
            ->assertSee('Required')
            ->assertDontSee('>Optional<', false)
            ->assertSee('Use My GPS Location')
            ->assertSee('Clear Pin')
            ->assertDontSee('📍 View GPS Pin');

        $pinnedTicket = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00501',
            'title' => 'Roadside pothole near coastal road',
            'description' => 'Deep pothole posing hazard to tricycles.',
            'location' => 'Purok 4 - Coastal Road, Dahican',
            'latitude' => 6.92140000,
            'longitude' => 126.25400000,
            'contact_number' => '09178894521',
            'priority' => 'High',
            'status' => 'Assigned',
        ]);

        Assignment::create([
            'request_id' => $pinnedTicket->request_id,
            'assigned_to' => $tanod->id,
            'assigned_by' => $staff->id,
            'instructions' => 'Place warning cone and patch asphalt.',
            'assignment_status' => 'Assigned',
        ]);

        $expectedOsmUrl = 'https://www.openstreetmap.org/?mlat=6.921400&mlon=126.254000#map=17/6.921400/126.254000';

        // Resident dashboard & tracking modal payload
        $this->actingAs($resident)
            ->get(route('resident.dashboard'))
            ->assertOk()
            ->assertSee('📍 View GPS Pin')
            ->assertSee('6.921400, 126.254000');

        // Staff Dispatch Queue
        $this->actingAs($staff)
            ->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee('📍 View GPS Pin')
            ->assertSee($expectedOsmUrl);

        // Tanod Field Task card
        $this->actingAs($tanod)
            ->get(route('tanod.dashboard'))
            ->assertOk()
            ->assertSee('📍 View GPS Pin')
            ->assertSee($expectedOsmUrl);
    }

    public function test_dispatch_and_status_updates_record_sms_notifications_and_render_masked_alerts_on_public_tracker(): void
    {
        [$residentRole, $staffRole, $tanodRole, $category] = $this->seedRolesAndCategory();

        $resident = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'name' => 'Private Resident Maria',
            'contact_number' => '09179998888',
            'account_status' => 'Active',
        ]);
        $staff = User::factory()->create([
            'role_id' => $staffRole->role_id,
            'account_status' => 'Active',
        ]);
        $tanod = User::factory()->create([
            'role_id' => $tanodRole->role_id,
            'name' => 'Private Tanod Jose',
            'contact_number' => '09187776666',
            'account_status' => 'Active',
        ]);

        $ticket = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00600',
            'title' => 'Overflowing canal near market',
            'description' => 'Needs clearing before heavy rain.',
            'location' => 'Purok 2 - Market, Lot 9 Private Compound',
            'contact_number' => '09179998888',
            'status' => 'Received',
        ]);

        // 1. Staff dispatches ticket -> notifies both Resident and Tanod via SMS + In-App
        $this->actingAs($staff)
            ->post(route('requests.assign', $ticket), [
                'assigned_to' => $tanod->id,
                'priority' => 'High',
                'instructions' => 'Bring shovel and clearing tools.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $tanod->id,
            'request_id' => $ticket->request_id,
            'recipient_contact' => '09187776666',
            'notification_type' => 'SMS',
            'message' => 'e-Tugon Dispatch: New task assigned: ETG-2026-00600 (Overflowing canal near market).',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $resident->id,
            'request_id' => $ticket->request_id,
            'recipient_contact' => '09179998888',
            'notification_type' => 'SMS',
            'message' => 'e-Tugon Alert: Your ticket ETG-2026-00600 has been Assigned.',
        ]);

        // 2. Tanod updates status to Resolved -> records SMS alongside In-App notification
        Storage::fake('public');

        $this->actingAs($tanod)
            ->patch(route('requests.updateStatus', $ticket), [
                'status' => 'Resolved',
                'remarks' => 'Canal cleared and water flowing.',
                'after_photo' => UploadedFile::fake()->image('resolved.jpg'),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $resident->id,
            'request_id' => $ticket->request_id,
            'recipient_contact' => '09179998888',
            'notification_type' => 'In-App',
            'message' => 'e-Tugon Alert: Your ticket ETG-2026-00600 is now Resolved.',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $resident->id,
            'request_id' => $ticket->request_id,
            'recipient_contact' => '09179998888',
            'notification_type' => 'SMS',
            'message' => 'e-Tugon Alert: Your ticket ETG-2026-00600 is now Resolved.',
        ]);

        // 3. Public Tracker shows Automated SMS & System Alerts log while masking raw mobile numbers (RA 10173)
        $trackerResponse = $this->get(route('requests.track', ['ref' => 'ETG-2026-00600']));
        $trackerResponse
            ->assertOk()
            ->assertSee('Automated SMS & System Alerts')
            ->assertSee('SMS Dispatched')
            ->assertSee('e-Tugon Alert: Your ticket ETG-2026-00600 is now Resolved.')
            ->assertSee('e-Tugon Alert: Your ticket ETG-2026-00600 has been Assigned.')
            ->assertSee('0917••••888')
            ->assertDontSee('09179998888')
            ->assertDontSee('09187776666');
    }

    public function test_sms_gateway_service_returns_persisted_sms_notification_record(): void
    {
        config(['services.sms.api_key' => '']);
        Log::spy();

        $service = app(SmsGatewayService::class);

        $notification = $service->send('09171234567', 'e-Tugon Alert: Test outbound SMS.');

        $this->assertInstanceOf(Notification::class, $notification);
        $this->assertSame('SMS', $notification->notification_type);
        $this->assertSame('09171234567', $notification->recipient_contact);
        $this->assertSame('e-Tugon Alert: Test outbound SMS.', $notification->message);

        Log::shouldHaveReceived('info')
            ->once()
            ->with('e-Tugon SMS Simulation [09171234567]: e-Tugon Alert: Test outbound SMS.');
    }

    public function test_sms_gateway_service_dispatches_traccar_philsms_and_semaphore_payloads_via_http_fake(): void
    {
        $service = app(SmsGatewayService::class);

        // Verify PH mobile number formatting across all 3 providers
        $this->assertSame('+639178894521', $service->formatForTraccar('0917-889-4521'));
        $this->assertSame('+639178894521', $service->formatForTraccar('639178894521'));
        $this->assertSame('639178894521', $service->formatForPhilSms('09178894521'));
        $this->assertSame('639178894521', $service->formatForPhilSms('+63 917-889-4521'));
        $this->assertSame('09178894521', $service->formatForSemaphore('+639178894521'));
        $this->assertSame('09178894521', $service->formatForSemaphore('639178894521'));

        Http::fake([
            'https://www.traccar.org/sms/*' => Http::response(['ok' => true], 200),
            'https://app.philsms.com/api/v3/sms/send' => Http::response(['status' => 'success'], 200),
            'https://api.semaphore.co/api/v4/messages' => Http::response([['message_id' => 101]], 200),
        ]);

        // 1. Traccar SMS Gateway (default provider)
        config([
            'services.sms.provider' => 'traccar',
            'services.sms.api_key' => 'traccar-token-abc',
            'services.sms.traccar_url' => 'https://www.traccar.org/sms/',
            'services.sms.sender_name' => 'e-Tugon',
        ]);

        $traccarNotification = $service->send('09178894521', 'e-Tugon Alert: Traccar test.', null, null);
        $this->assertSame('SMS', $traccarNotification->notification_type);
        $this->assertDatabaseHas('notifications', [
            'notification_id' => $traccarNotification->notification_id,
            'notification_type' => 'SMS',
            'recipient_contact' => '09178894521',
            'message' => 'e-Tugon Alert: Traccar test.',
        ]);

        Http::assertSent(function (HttpClientRequest $request): bool {
            return $request->url() === 'https://www.traccar.org/sms/'
                && $request->hasHeader('Authorization', 'traccar-token-abc')
                && $request->hasHeader('Content-Type', 'application/json')
                && $request['to'] === '+639178894521'
                && $request['message'] === 'e-Tugon Alert: Traccar test.';
        });

        // 2. PhilSMS API v3
        config([
            'services.sms.provider' => 'philsms',
            'services.sms.api_key' => 'philsms-bearer-xyz',
            'services.sms.sender_name' => 'e-Tugon',
        ]);

        $philsmsNotification = $service->send('+63 917-889-4521', 'e-Tugon Alert: PhilSMS test.');
        $this->assertSame('SMS', $philsmsNotification->notification_type);

        Http::assertSent(function (HttpClientRequest $request): bool {
            return $request->url() === 'https://app.philsms.com/api/v3/sms/send'
                && $request->hasHeader('Authorization', 'Bearer philsms-bearer-xyz')
                && $request->hasHeader('Accept', 'application/json')
                && $request['recipient'] === '639178894521'
                && $request['sender_id'] === 'e-Tugon'
                && $request['type'] === 'plain'
                && $request['message'] === 'e-Tugon Alert: PhilSMS test.';
        });

        // 3. Semaphore API v4
        config([
            'services.sms.provider' => 'semaphore',
            'services.sms.api_key' => 'semaphore-key-789',
            'services.sms.sender_name' => 'e-Tugon',
        ]);

        $semaphoreNotification = $service->send('+639178894521', 'e-Tugon Alert: Semaphore test.');
        $this->assertSame('SMS', $semaphoreNotification->notification_type);

        Http::assertSent(function (HttpClientRequest $request): bool {
            return $request->url() === 'https://api.semaphore.co/api/v4/messages'
                && $request['apikey'] === 'semaphore-key-789'
                && $request['number'] === '09178894521'
                && $request['sendername'] === 'e-Tugon'
                && $request['message'] === 'e-Tugon Alert: Semaphore test.';
        });
    }
}
