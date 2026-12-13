<?php

namespace App\Support;

/** Generic one-tap WhatsApp click-to-chat links (zero setup, no API cost). */
final class WhatsAppLink
{
    public static function to(?string $phone, string $message): ?string
    {
        $digits = Phone::normalize($phone);

        return $digits ? 'https://wa.me/' . $digits . '?text=' . rawurlencode($message) : null;
    }
}
