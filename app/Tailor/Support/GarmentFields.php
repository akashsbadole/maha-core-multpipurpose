<?php

namespace App\Tailor\Support;

/** Pure measurement field sets per garment type. */
final class GarmentFields
{
    public const TYPES = ['blouse', 'kurta', 'pant', 'other'];

    /** @var array<string, array<int, string>> */
    private const FIELDS = [
        'blouse' => ['bust', 'waist', 'shoulder', 'sleeve', 'blouse_length', 'front_neck', 'back_neck'],
        'kurta' => ['chest', 'waist', 'shoulder', 'sleeve', 'kurta_length', 'collar'],
        'pant' => ['waist', 'hip', 'thigh', 'inseam', 'pant_length', 'bottom'],
        'other' => [],
    ];

    /** @return array<int, string> measurement field keys for the garment (empty for other/unknown) */
    public static function for(string $type): array
    {
        return self::FIELDS[$type] ?? [];
    }
}
