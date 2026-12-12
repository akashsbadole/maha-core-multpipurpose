<?php

namespace App\Services\WhatsApp;

interface Sender
{
    /** @throws \RuntimeException when the provider rejects the message */
    public function sendPaymentReminder(string $toDigits, string $customerName, string $businessName, string $amount): void;
}
