<?php

namespace Tests\Feature;

use App\Mail\PersonnelInvitationMail;
use App\Mail\Transport\BrevoTransport;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mime\Address;
use Tests\TestCase;

class BrevoMailTransportTest extends TestCase
{
    public function test_brevo_mailer_posts_expected_json_payload_and_api_key_header(): void
    {
        Config::set('services.brevo.key', 'xkeysib-test-api-key-12345');
        Config::set('mail.from.address', 'noreply@etugon-dahican.gov.ph');
        Config::set('mail.from.name', 'e-Tugon Portal');
        Mail::purge('brevo');

        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::response([
                'messageId' => '<202612021200.98765@smtp-relay.mailin.fr>',
            ], 201),
        ]);

        $mailable = (new PersonnelInvitationMail(
            'Pedro Reyes',
            'tanod.pedro@dahican.gov.ph',
            'Tanod / Crew',
            'TempPass!2026Abcd'
        ))->replyTo('secretary@dahican.gov.ph', 'Barangay Secretary');

        Mail::mailer('brevo')
            ->to(new Address('tanod.pedro@dahican.gov.ph', 'Pedro Reyes'))
            ->send($mailable);

        Http::assertSentCount(1);

        Http::assertSent(function (HttpClientRequest $request): bool {
            return $request->method() === 'POST'
                && $request->url() === 'https://api.brevo.com/v3/smtp/email'
                && $request->hasHeader('api-key', 'xkeysib-test-api-key-12345')
                && $request->hasHeader('accept', 'application/json')
                && $request['sender'] === [
                    'email' => 'noreply@etugon-dahican.gov.ph',
                    'name' => 'e-Tugon Portal',
                ]
                && $request['to'] === [
                    [
                        'email' => 'tanod.pedro@dahican.gov.ph',
                        'name' => 'Pedro Reyes',
                    ],
                ]
                && $request['replyTo'] === [
                    'email' => 'secretary@dahican.gov.ph',
                    'name' => 'Barangay Secretary',
                ]
                && $request['subject'] === 'Welcome to e-Tugon – Your Barangay Portal Account'
                && is_string($request['htmlContent'])
                && str_contains($request['htmlContent'], 'Pedro Reyes')
                && str_contains($request['htmlContent'], 'TempPass!2026Abcd')
                && is_string($request['textContent'])
                && str_contains($request['textContent'], 'Pedro Reyes')
                && str_contains($request['textContent'], 'TempPass!2026Abcd');
        });
    }

    public function test_brevo_transport_omits_blank_names_and_throws_on_failed_http_response(): void
    {
        $this->assertSame('brevo', (string) new BrevoTransport('xkeysib-key'));

        Config::set('services.brevo.key', 'xkeysib-key');
        Config::set('mail.from.address', 'noreply@etugon-dahican.gov.ph');
        Config::set('mail.from.name', '');
        Mail::purge('brevo');

        Http::fakeSequence('https://api.brevo.com/v3/smtp/email')
            ->push(['messageId' => '<ok@brevo>'], 201)
            ->push(['code' => 'unauthorized', 'message' => 'Key not found'], 401);

        Mail::mailer('brevo')
            ->to('bare.recipient@dahican.gov.ph')
            ->send(new PersonnelInvitationMail(
                'Ana Santos',
                'bare.recipient@dahican.gov.ph',
                'Barangay Staff',
                'TempPass!2026Wxyz'
            ));

        Http::assertSent(function (HttpClientRequest $request): bool {
            $data = $request->data();

            return $data['sender'] === ['email' => 'noreply@etugon-dahican.gov.ph']
                && $data['to'] === [['email' => 'bare.recipient@dahican.gov.ph']]
                && ! array_key_exists('replyTo', $data);
        });

        $this->expectException(RequestException::class);

        Mail::mailer('brevo')
            ->to('bare.recipient@dahican.gov.ph')
            ->send(new PersonnelInvitationMail(
                'Ana Santos',
                'bare.recipient@dahican.gov.ph',
                'Barangay Staff',
                'TempPass!2026Wxyz'
            ));
    }
}
