<?php

namespace App\Broker\Services;

use App\Models\Party;
use App\Support\Phone;
use App\Broker\Models\Lead;
use App\Broker\Support\DuplicatePhone;
use InvalidArgumentException;

class LeadService
{
    public function create(array $data): Lead
    {
        $phone = Phone::normalize($data['phone'] ?? null);
        if ($phone === null) {
            throw new InvalidArgumentException(__('broker.phone_invalid'));
        }

        if (! ($data['allow_duplicate'] ?? false) && $this->isDuplicate($phone)) {
            throw new InvalidArgumentException('duplicate_phone');
        }

        unset($data['allow_duplicate']);
        $data['phone'] = $phone;

        return Lead::create($data);
    }

    public function isDuplicate(string $normalizedPhone): bool
    {
        $existing = Lead::pluck('phone')->merge(Party::pluck('phone'))->all();

        return DuplicatePhone::isDuplicate($normalizedPhone, $existing);
    }

    /** Normalized phones appearing more than once across leads + parties. */
    public function duplicates(): array
    {
        $all = Lead::pluck('phone')->merge(Party::pluck('phone'))
            ->map(fn ($p) => Phone::normalize($p))->filter()->all();

        $counts = array_count_values($all);

        return array_values(array_filter($counts, fn ($c) => $c > 1));
    }
}
