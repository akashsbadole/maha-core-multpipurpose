<?php

namespace App\Salon\Services;

use App\Salon\Models\SalonSetting;

/** Singleton salon_settings row (one per tenant via the tenant scope). */
class SettingsService
{
    public function current(): SalonSetting
    {
        return SalonSetting::firstOrCreate([], [
            'earn_points_per_rupee' => 1,
            'redeem_paise_per_point' => 100,
        ]);
    }

    public function update(int $earnPointsPerRupee, int $redeemPaisePerPoint, ?string $reviewUrl = null): SalonSetting
    {
        $settings = $this->current();
        $settings->update([
            'earn_points_per_rupee' => max(0, $earnPointsPerRupee),
            'redeem_paise_per_point' => max(0, $redeemPaisePerPoint),
            'review_url' => filled($reviewUrl) ? trim($reviewUrl) : null,
        ]);

        return $settings->refresh();
    }
}
