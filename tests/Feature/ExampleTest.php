<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_public_request_tracker_screen_can_be_rendered(): void
    {
        $response = $this->get(route('requests.track'));

        $response->assertStatus(200);
        $response->assertSee('Public Request Tracker');
        $response->assertSee('Enter Reference (e.g. ETG-2026-00001)');
        $response->assertSee('mobile-menu-toggle');
    }
}
