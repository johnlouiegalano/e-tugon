<?php

namespace App\Services;

use App\Models\Notification;
use Illuminate\Http\Client\Factory as HttpClientFactory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsGatewayService
{
    private const TRACCAR_DEFAULT_URL = 'https://www.traccar.org/sms/';
    private const PHILSMS_ENDPOINT = 'https://app.philsms.com/api/v3/sms/send';
    private const SEMAPHORE_ENDPOINT = 'https://api.semaphore.co/api/v4/messages';

    /**
     * Format a Philippine mobile number as +639XXXXXXXXX for Traccar SMS Gateway.
     */
    public function formatForTraccar(string $contactNumber): string
    {
        $subscriber = $this->extractPhSubscriberDigits($contactNumber);

        return $subscriber !== null ? '+63' . $subscriber : trim($contactNumber);
    }

    /**
     * Format a Philippine mobile number as 639XXXXXXXXX for PhilSMS API v3.
     */
    public function formatForPhilSms(string $contactNumber): string
    {
        $subscriber = $this->extractPhSubscriberDigits($contactNumber);

        return $subscriber !== null
            ? '63' . $subscriber
            : (preg_replace('/\D+/', '', trim($contactNumber)) ?? '');
    }

    /**
     * Format a Philippine mobile number as 09XXXXXXXXX for Semaphore API v4.
     */
    public function formatForSemaphore(string $contactNumber): string
    {
        $subscriber = $this->extractPhSubscriberDigits($contactNumber);

        return $subscriber !== null ? '0' . $subscriber : trim($contactNumber);
    }

    /**
     * Record an outbound SMS notification and dispatch via Traccar, PhilSMS, or Semaphore.
     */
    public function send(string $contactNumber, string $message, ?int $userId = null, ?int $requestId = null): Notification
    {
        $normalizedContact = trim($contactNumber);
        $trimmedMessage = mb_substr(trim($message), 0, 255);

        $notification = Notification::create([
            'user_id'           => $userId,
            'request_id'        => $requestId,
            'recipient_contact' => $normalizedContact !== '' ? $normalizedContact : null,
            'message'           => $trimmedMessage,
            'notification_type' => 'SMS',
            'is_read'           => false,
        ]);

        $apiKey = trim((string) config('services.sms.api_key', ''));

        if ($apiKey === '' || $normalizedContact === '' || (app()->environment('testing') && ! $this->isHttpFaked())) {
            Log::info("e-Tugon SMS Simulation [{$normalizedContact}]: {$trimmedMessage}");

            return $notification;
        }

        $provider = strtolower(trim((string) config('services.sms.provider', 'traccar'))) ?: 'traccar';
        $senderName = trim((string) config('services.sms.sender_name', 'e-Tugon')) ?: 'e-Tugon';

        try {
            $response = match ($provider) {
                'traccar' => Http::timeout(10)
                    ->withHeaders([
                        'Authorization' => $apiKey,
                        'Content-Type'  => 'application/json',
                    ])
                    ->post(
                        trim((string) config('services.sms.traccar_url', self::TRACCAR_DEFAULT_URL)) ?: self::TRACCAR_DEFAULT_URL,
                        [
                            'to'      => $this->formatForTraccar($normalizedContact),
                            'message' => $trimmedMessage,
                        ]
                    ),
                'philsms' => Http::timeout(10)
                    ->withToken($apiKey)
                    ->acceptJson()
                    ->post(self::PHILSMS_ENDPOINT, [
                        'recipient' => $this->formatForPhilSms($normalizedContact),
                        'sender_id' => $senderName,
                        'type'      => 'plain',
                        'message'   => $trimmedMessage,
                    ]),
                'semaphore' => Http::timeout(10)
                    ->asForm()
                    ->post(self::SEMAPHORE_ENDPOINT, [
                        'apikey'     => $apiKey,
                        'number'     => $this->formatForSemaphore($normalizedContact),
                        'message'    => $trimmedMessage,
                        'sendername' => $senderName,
                    ]),
                default => null,
            };

            if ($response === null) {
                Log::warning("e-Tugon SMS Unsupported Provider [{$provider}] [{$normalizedContact}]: {$trimmedMessage}");
            } elseif ($response->successful()) {
                Log::info("e-Tugon SMS Dispatched via {$provider} [{$normalizedContact}]: {$response->body()}");
            } else {
                Log::warning("e-Tugon SMS HTTP {$response->status()} via {$provider} [{$normalizedContact}]: {$response->body()}");
            }
        } catch (\Throwable $exception) {
            Log::warning("e-Tugon SMS Gateway Exception via {$provider} [{$normalizedContact}]: {$exception->getMessage()}");
        }

        return $notification;
    }

    /**
     * Extract the 10-digit PH subscriber number (9XXXXXXXXX) when valid.
     */
    private function extractPhSubscriberDigits(string $contactNumber): ?string
    {
        $digits = preg_replace('/\D+/', '', trim($contactNumber)) ?? '';

        if (strlen($digits) === 11 && str_starts_with($digits, '09')) {
            return substr($digits, 1);
        }

        if (strlen($digits) === 12 && str_starts_with($digits, '639')) {
            return substr($digits, 2);
        }

        if (strlen($digits) === 10 && str_starts_with($digits, '9')) {
            return $digits;
        }

        return null;
    }

    /**
     * Detect whether Laravel's HTTP client is running under Http::fake() in tests.
     */
    private function isHttpFaked(): bool
    {
        $factory = Http::getFacadeRoot();
        if (! $factory instanceof HttpClientFactory) {
            return false;
        }

        return (fn (): bool => (bool) $this->recording || $this->stubCallbacks->isNotEmpty())->call($factory);
    }
}
