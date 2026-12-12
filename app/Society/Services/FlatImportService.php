<?php

namespace App\Society\Services;

use App\Models\Party;
use App\Society\Models\Flat;
use Illuminate\Support\Facades\DB;

class FlatImportService
{
    /**
     * Upsert flats (and their members) from rows validated by FlatCsv::parse().
     * Members are matched by mobile number, or by exact name when no number is given.
     *
     * @param  array<int, array{wing:string, number:string, name:?string, phone:?string, area:?float}>  $rows
     * @return array{flats_created:int, flats_updated:int, members_created:int}
     */
    public function import(array $rows): array
    {
        return DB::transaction(function () use ($rows) {
            $out = ['flats_created' => 0, 'flats_updated' => 0, 'members_created' => 0];

            foreach ($rows as $row) {
                $party = null;

                if ($row['name'] !== null) {
                    $party = $row['phone'] !== null
                        ? Party::where('phone', $row['phone'])->first()
                        : Party::where('name', $row['name'])->first();

                    if ($party === null) {
                        $party = Party::create(['name' => $row['name'], 'phone' => $row['phone']]);
                        $out['members_created']++;
                    }
                }

                $flat = Flat::where('wing', $row['wing'])->where('number', $row['number'])->first();

                if ($flat === null) {
                    Flat::create([
                        'wing' => $row['wing'], 'number' => $row['number'],
                        'area_sqft' => $row['area'], 'party_id' => $party?->id, 'occupancy' => 'owner',
                    ]);
                    $out['flats_created']++;
                } else {
                    $flat->update([
                        'area_sqft' => $row['area'] ?? $flat->area_sqft,
                        'party_id' => $party?->id ?? $flat->party_id,
                    ]);
                    $out['flats_updated']++;
                }
            }

            return $out;
        });
    }
}
