<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WelcomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_welcome_page_displays_real_database_counts_and_community_sections(): void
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

        ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00001',
            'title' => 'Lamp fixed',
            'description' => 'Replaced bulb',
            'location' => 'Purok 1',
            'contact_number' => '09171234567',
            'status' => 'Resolved',
        ]);

        ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00002',
            'title' => 'Lamp out',
            'description' => 'Needs inspection',
            'location' => 'Purok 2',
            'contact_number' => '09171234567',
            'status' => 'Received',
        ]);

        ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00003',
            'title' => 'Another resolved lamp',
            'description' => 'Fixed wiring',
            'location' => 'Purok 3',
            'contact_number' => '09171234567',
            'status' => 'Resolved',
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertViewHas('totalRequests', 3);
        $response->assertViewHas('resolvedRequests', 2);

        // 1. Emergency banner & Sticky navbar + mobile 5-tab bottom bar
        $response->assertSee('Non-emergency barangay concerns only — for life-threatening emergencies, call');
        $response->assertSee('sticky top-0 z-50 bg-white/95 backdrop-blur-sm border-b border-gray-200', false);
        $response->assertDontSee('mobile-menu-toggle');
        $response->assertDontSee('id="mobile-menu"', false);
        $response->assertSee('hidden md:flex', false);
        $response->assertSee('pb-24 md:pb-0', false);
        $response->assertSee('aria-label="Mobile quick actions"', false);
        $response->assertSee('grid grid-cols-5 items-end pb-2 pt-1.5', false);
        $response->assertSee('-mt-6 w-14 h-14 rounded-full bg-[#1A2F65] text-white border-4 border-white ring-2 ring-[#EAA635] shadow-lg flex items-center justify-center', false);

        // 3. Hero + Quick Ticket Search
        $this->assertFileExists(public_path('images/barangay-dahican-hall.jpg'));
        $response->assertSee(asset('images/barangay-dahican-hall.jpg'), false);
        $response->assertSee('alt="Barangay Dahican Hall, City of Mati"', false);
        $response->assertSee('relative overflow-hidden rounded-2xl shadow-lg bg-[#1A2F65]', false);
        $response->assertSee('bg-gradient-to-r from-[#1A2F65]/95 via-[#1A2F65]/80 to-[#1A2F65]/45', false);
        $response->assertSee('BARANGAY DAHICAN • COMMUNITY SERVICE PORTAL');
        $response->assertSee('Report a problem in your barangay. Know what happens next.');
        $response->assertSee('Report a Concern');
        $response->assertSee('Register as Resident');
        $response->assertSee(route('requests.track'), false);
        $response->assertSee('placeholder="Enter ticket code (e.g. ETG-2026-00001)"', false);
        $response->assertSee('Enter your tracking code starting with');
        $response->assertSee('ETG-2026-00001');
        $response->assertDontSee('ETG-2026-00005');

        // 4. Trust & Credibility Strip
        $response->assertSee('Total Requests Logged');
        $response->assertSee('Issues Resolved');
        $response->assertSee('Barangay Dahican, City of Mati');
        $response->assertSee('RA 10173 Compliant');

        // 5. All 7 exact Milestone 5 Categories
        $response->assertSee('Broken Streetlight');
        $response->assertSee('Clogged Drainage / Canal');
        $response->assertSee('Waste Dump / Sanitation');
        $response->assertSee('Road Hazard / Obstruction');
        $response->assertSee('Noise Complaint');
        $response->assertSee('Public Safety');
        $response->assertSee('Other');

        // 6. 4-Step Process Timeline
        $response->assertSee('>Report</h3>', false);
        $response->assertSee('>Triage</h3>', false);
        $response->assertSee('>Dispatch</h3>', false);
        $response->assertSee('>Resolved</h3>', false);
        $response->assertDontSee('1. Report');
        $response->assertDontSee('2. Triage');
        $response->assertDontSee('3. Dispatch');
        $response->assertDontSee('4. Resolved');

        // 7. Offline Draft Callout
        $response->assertSee('Weak or no signal in your Purok? Save your request as an offline draft and submit once you reconnect.');

        // 8. FAQ Accordion (5 real Q&As)
        $response->assertSee('Who can submit a request?');
        $response->assertSee('Do I need an account to track a ticket?');
        $response->assertSee('What happens after I submit?');
        $response->assertSee('What if there is an immediate emergency?');
        $response->assertSee('Is my personal information kept private?');

        // 9. Footer
        $response->assertDontSee('See something that needs fixing in Barangay Dahican?');
        $response->assertSee('Data Privacy Act of 2012 (RA 10173)');

        // 10. SEO, Open Graph, and Twitter Card meta tags
        $hallImageUrl = asset('images/barangay-dahican-hall.jpg');
        $response->assertSee('<title>e-Tugon Portal | Barangay Dahican Community Service System</title>', false);
        $response->assertSee('<link rel="canonical" href="'.url('/').'">', false);
        $response->assertSee('<meta name="description" content="e-Tugon: Official community service request and real-time ticket tracking portal for Barangay Dahican, City of Mati, Davao Oriental.">', false);
        $response->assertSee('<meta property="og:type" content="website">', false);
        $response->assertSee('<meta property="og:site_name" content="e-Tugon • Barangay Dahican">', false);
        $response->assertSee('<meta property="og:title" content="e-Tugon — Barangay Dahican Community Service Portal">', false);
        $response->assertSee('<meta property="og:description" content="Report non-emergency barangay concerns, pin locations, and track live ticket updates from Barangay Dahican staff and Tanod.">', false);
        $response->assertSee('<meta property="og:url" content="'.url('/').'">', false);
        $response->assertSee('<meta property="og:image" content="'.$hallImageUrl.'">', false);
        $response->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
        $response->assertSee('<meta name="twitter:title" content="e-Tugon — Barangay Dahican Community Service Portal">', false);
        $response->assertSee('<meta name="twitter:description" content="Report non-emergency barangay concerns and track live ticket updates in Barangay Dahican, City of Mati.">', false);
        $response->assertSee('<meta name="twitter:image" content="'.$hallImageUrl.'">', false);

        // Guest layout (/login) also inherits social preview meta tags
        $loginResponse = $this->get(route('login'));
        $loginResponse->assertOk();
        $loginResponse->assertSee('<meta property="og:url" content="'.route('login').'">', false);
        $loginResponse->assertSee('<meta property="og:image" content="'.$hallImageUrl.'">', false);
        $loginResponse->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
    }

    public function test_welcome_mobile_navigation_adapts_for_authenticated_residents(): void
    {
        $residentRole = Role::firstOrCreate(
            ['role_name' => 'Resident'],
            ['description' => 'Community resident']
        );

        $resident = User::factory()->create([
            'role_id' => $residentRole->role_id,
            'account_status' => 'Active',
        ]);

        $response = $this->actingAs($resident)->get('/');

        $response->assertOk();
        $response->assertSee('My Portal');
        $response->assertSee('>Portal</span>', false);
        $response->assertDontSee('mobile-menu-toggle');
    }

    public function test_robots_txt_and_dynamic_sitemap_xml_expose_public_routes_only(): void
    {
        $robots = (string) file_get_contents(public_path('robots.txt'));
        $this->assertStringContainsString('Allow: /', $robots);
        $this->assertStringContainsString('Allow: /track', $robots);
        $this->assertStringContainsString('Disallow: /admin', $robots);
        $this->assertStringContainsString('Disallow: /staff', $robots);
        $this->assertStringContainsString('Disallow: /tanod', $robots);
        $this->assertStringContainsString('Disallow: /official', $robots);
        $this->assertStringContainsString('Disallow: /resident', $robots);
        $this->assertStringContainsString('Disallow: /profile', $robots);
        $this->assertStringContainsString('Disallow: /login', $robots);
        $this->assertStringContainsString('Disallow: /register', $robots);
        $this->assertStringContainsString('Sitemap: /sitemap.xml', $robots);

        $sitemapResponse = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])
            ->withHeaders([
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-Host' => 'spoofed-host.example.com',
                'X-Forwarded-Port' => '443',
            ])
            ->get('http://e-tugon-production.up.railway.app/sitemap.xml');

        $sitemapResponse->assertOk();
        $this->assertStringContainsString('application/xml', (string) $sitemapResponse->headers->get('Content-Type'));

        $xml = simplexml_load_string($sitemapResponse->getContent());
        $this->assertNotFalse($xml);

        $locs = [];
        foreach ($xml->url as $urlNode) {
            $locs[] = (string) $urlNode->loc;
        }

        $this->assertContains('https://e-tugon-production.up.railway.app', $locs);
        $this->assertContains('https://e-tugon-production.up.railway.app/track', $locs);
        $this->assertCount(2, $locs);
    }
}
