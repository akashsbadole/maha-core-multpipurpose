<?php

namespace App\Clinic\Services;

use App\Clinic\Models\Patient;
use App\Clinic\Support\PatientAge;
use App\Models\Party;
use Illuminate\Support\Facades\DB;

class PatientService
{
    /**
     * A new patient always gets their own record, even if the mobile number matches someone else:
     * families commonly share one phone, and each member needs a separate history.
     */
    /** @param  array{name:string, phone?:?string, age?:mixed, sex?:?string, address?:?string, allergies?:?string}  $data */
    public function createPatient(array $data): Patient
    {
        return $this->create(
            trim((string) $data['name']),
            $data['phone'] ?? null,
            isset($data['age']) && $data['age'] !== '' ? (int) $data['age'] : null,
            $data['sex'] ?? null,
            $data['address'] ?? null,
            $data['allergies'] ?? null,
        );
    }

    public function create(string $name, ?string $phone, ?int $age, ?string $sex, ?string $address = null, ?string $allergies = null): Patient
    {
        return DB::transaction(function () use ($name, $phone, $age, $sex, $address, $allergies) {
            $party = Party::create(['name' => $name, 'phone' => $phone, 'address' => $address]);

            return Patient::create([
                'party_id' => $party->id,
                'birth_year' => $age !== null ? PatientAge::birthYearFromAge($age, (int) now()->format('Y')) : null,
                'sex' => $sex,
                'allergies' => $allergies,
            ]);
        });
    }
}
