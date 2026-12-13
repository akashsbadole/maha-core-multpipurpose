<?php

namespace App\Services;

use App\Models\Party;
use App\Support\Phone;

/**
 * Resolve a "customer" from an existing party id, or find-or-create one from
 * a typed name + mobile number. Shared by every module form that accepts a
 * brand-new customer inline. Returns null when neither was supplied.
 */
class PartyResolver
{
    public function resolve(?int $partyId, ?string $name, ?string $phone): ?Party
    {
        if ($partyId) {
            return Party::find($partyId);
        }
        if (! filled($name)) {
            return null;
        }

        $normalized = Phone::normalize($phone);

        return ($normalized ? Party::where('phone', $normalized)->first() : null)
            ?? Party::create(['name' => trim($name), 'phone' => $normalized]);
    }
}
