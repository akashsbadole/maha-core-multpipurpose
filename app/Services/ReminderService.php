<?php

namespace App\Services;

use App\Models\Party;
use App\Models\Tenant;
use App\Support\Money;

class ReminderService
{
    /** Customer-facing text is always Marathi, regardless of the owner's UI language. */
    public function message(Tenant $tenant, Party $party, int $duePaise): string
    {
        return __('messages.reminder_text', [
            'name' => $party->name,
            'business' => $tenant->name,
            'amount' => Money::inr($duePaise),
        ], 'mr');
    }

    /** Click-to-chat link; works with zero setup and no API cost. */
    public function whatsappLink(Party $party, string $message): ?string
    {
        return $party->phone
            ? 'https://wa.me/' . $party->phone . '?text=' . rawurlencode($message)
            : null;
    }
}
