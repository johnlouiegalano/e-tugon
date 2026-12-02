<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Message;
use Symfony\Component\Mime\MessageConverter;

class BrevoTransport extends AbstractTransport
{
    private const ENDPOINT = 'https://api.brevo.com/v3/smtp/email';

    public function __construct(
        private readonly string $apiKey,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $originalMessage = $message->getOriginalMessage();

        if (! $originalMessage instanceof Message) {
            throw new TransportException('BrevoTransport requires a Symfony Mime Message instance.');
        }

        $email = MessageConverter::toEmail($originalMessage);

        $from = $email->getFrom()[0] ?? null;
        $senderEmail = $from?->getAddress() ?: (string) config('mail.from.address');
        $senderName = $from?->getName() ?: (string) config('mail.from.name');

        $sender = ['email' => $senderEmail];
        if ($senderName !== '') {
            $sender['name'] = $senderName;
        }

        $toAddresses = $email->getTo() ?: $message->getEnvelope()->getRecipients();

        $payload = [
            'sender' => $sender,
            'to' => array_values(array_map($this->formatAddress(...), $toAddresses)),
            'subject' => (string) ($email->getSubject() ?? ''),
        ];

        if ($email->getCc() !== []) {
            $payload['cc'] = array_values(array_map($this->formatAddress(...), $email->getCc()));
        }

        if ($email->getBcc() !== []) {
            $payload['bcc'] = array_values(array_map($this->formatAddress(...), $email->getBcc()));
        }

        $replyTo = $email->getReplyTo()[0] ?? null;
        if ($replyTo !== null) {
            $payload['replyTo'] = $this->formatAddress($replyTo);
        }

        $htmlBody = $this->normalizeBody($email->getHtmlBody());
        if ($htmlBody !== null && $htmlBody !== '') {
            $payload['htmlContent'] = $htmlBody;
        }

        $textBody = $this->normalizeBody($email->getTextBody());
        if ($textBody !== null && $textBody !== '') {
            $payload['textContent'] = $textBody;
        }

        $response = Http::timeout(15)
            ->withHeaders([
                'api-key' => $this->apiKey,
                'accept' => 'application/json',
            ])
            ->post(self::ENDPOINT, $payload)
            ->throw();

        $messageId = $response->json('messageId');
        if (is_string($messageId) && $messageId !== '') {
            $message->setMessageId($messageId);
        }
    }

    public function __toString(): string
    {
        return 'brevo';
    }

    /**
     * @return array{email: string, name?: string}
     */
    private function formatAddress(Address $address): array
    {
        $formatted = ['email' => $address->getAddress()];

        if ($address->getName() !== '') {
            $formatted['name'] = $address->getName();
        }

        return $formatted;
    }

    /**
     * @param  resource|string|null  $body
     */
    private function normalizeBody(mixed $body): ?string
    {
        if (is_resource($body)) {
            $contents = stream_get_contents($body);

            return $contents === false ? null : $contents;
        }

        return is_string($body) ? $body : null;
    }
}
