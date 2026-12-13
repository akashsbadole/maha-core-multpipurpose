<?php

namespace App\Tailor\Services;

use App\Tailor\Models\Profile;
use App\Tailor\Support\GarmentFields;

/** Measurement profiles: one per party + garment type (unique in the database). */
class ProfileService
{
    /**
     * @param  array<string, mixed>  $fields  measurement values keyed by field name
     */
    public function save(int $partyId, string $garmentType, array $fields, ?string $notes = null): Profile
    {
        $allowed = GarmentFields::for($garmentType);

        $clean = [];
        foreach ($allowed as $key) {
            if (array_key_exists($key, $fields)) {
                $value = trim((string) $fields[$key]);
                if ($value !== '') {
                    $clean[$key] = $value;
                }
            }
        }

        return Profile::updateOrCreate(
            ['party_id' => $partyId, 'garment_type' => $garmentType],
            [
                'fields' => $clean !== [] ? $clean : null,
                'design_notes' => filled($notes) ? trim((string) $notes) : null,
            ],
        );
    }
}
