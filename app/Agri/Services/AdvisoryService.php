<?php

namespace App\Agri\Services;

use App\Support\WhatsAppLink;
use App\Agri\Models\Advisory;
use App\Agri\Models\FarmerProfile;

class AdvisoryService
{
    /** Farmers (optionally one village) with a one-tap Marathi WhatsApp advisory link. */
    public function recipients(Advisory $advisory): array
    {
        $text = $advisory->title . "\n" . $advisory->body;
        $profiles = FarmerProfile::with('party')
            ->when($advisory->village, fn ($q) => $q->where('village', $advisory->village))
            ->orderBy('village')->get();

        return $profiles->map(fn (FarmerProfile $p) => [
            'profile' => $p,
            'farmer' => $p->party,
            'link' => $p->party ? WhatsAppLink::to($p->party->phone, $text) : null,
        ])->values()->all();
    }
}
