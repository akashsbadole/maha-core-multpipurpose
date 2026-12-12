<?php

namespace App\Services\WhatsApp;

use App\Models\Tenant;

class WhatsAppManager
{
    /** Returns null when the tenant has not configured the Cloud API (they use wa.me links instead). */
    public function forTenant(Tenant $tenant): ?Sender
    {
        if (! $tenant->hasWhatsAppApi()) {
            return null;
        }

        return new CloudApiSender(
            $tenant->whatsapp_phone_number_id,
            $tenant->whatsapp_token,
            (string) config('whatsapp.template'),
            (string) config('whatsapp.language'),
        );
    }
}
