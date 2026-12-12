<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Meta WhatsApp Cloud API. Business-initiated messages must use a pre-approved
 * template whose body has three variables: {{1}} customer, {{2}} business, {{3}} amount.
 */
final class CloudApiSender implements Sender
{
    public function __construct(
        private readonly string $phoneNumberId,
        private readonly string $token,
        private readonly string $template,
        private readonly string $language,
    ) {
    }

    public function sendPaymentReminder(string $toDigits, string $customerName, string $businessName, string $amount): void
    {
        $response = Http::withToken($this->token)
            ->acceptJson()
            ->timeout(15)
            ->post("https://graph.facebook.com/v21.0/{$this->phoneNumberId}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $toDigits,
                'type' => 'template',
                'template' => [
                    'name' => $this->template,
                    'language' => ['code' => $this->language],
                    'components' => [[
                        'type' => 'body',
                        'parameters' => [
                            ['type' => 'text', 'text' => $customerName],
                            ['type' => 'text', 'text' => $businessName],
                            ['type' => 'text', 'text' => $amount],
                        ],
                    ]],
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('WhatsApp API error ' . $response->status() . ': ' . mb_substr($response->body(), 0, 300));
        }
    }
}
