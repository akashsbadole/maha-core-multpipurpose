<?php

namespace App\Services;

use App\Models\Otp;
use App\Models\Tenant;
use App\Support\Phone;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class OtpService
{
    /**
     * Generate and send an OTP. Returns the created Otp model.
     *
     * @throws \RuntimeException when SMS/WhatsApp is requested on a free (trial) plan
     */
    public function send(Tenant $tenant, string $channel, string $identifier): Otp
    {
        $this->requirePaidFor($tenant, $channel);

        // Invalidate any previous unused OTPs for this recipient + channel
        Otp::where('tenant_id', $tenant->id)
            ->where('channel', $channel)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->when($channel === 'email', fn ($q) => $q->where('email', $identifier), fn ($q) => $q->where('phone', $identifier))
            ->update(['used_at' => now()]);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = now()->addMinutes((int) config('otp.expires_in_minutes', 10));

        $otp = Otp::create([
            'tenant_id' => $tenant->id,
            'email' => $channel === 'email' ? $identifier : null,
            'phone' => $channel !== 'email' ? Phone::normalize($identifier) : null,
            'channel' => $channel,
            'code' => $code,
            'expires_at' => $expiresAt,
        ]);

        try {
            match ($channel) {
                'email' => $this->sendEmail($otp),
                'sms' => $this->sendSms($otp),
                'whatsapp' => $this->sendWhatsapp($tenant, $otp),
                default => throw new RuntimeException("Unsupported OTP channel: {$channel}"),
            };
        } catch (\Throwable $e) {
            $otp->delete();
            throw $e;
        }

        return $otp;
    }

    /**
     * Verify an OTP code. Marks it as used on success.
     */
    public function verify(Tenant $tenant, string $channel, string $identifier, string $code): bool
    {
        $query = Otp::where('tenant_id', $tenant->id)
            ->where('channel', $channel)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->where('code', $code);

        if ($channel === 'email') {
            $query->where('email', $identifier);
        } else {
            $query->where('phone', Phone::normalize($identifier));
        }

        $otp = $query->first();

        if ($otp === null) {
            return false;
        }

        $otp->markUsed();

        return true;
    }

    /** Throws when SMS or WhatsApp is requested but the tenant is not on a paid plan. */
    private function requirePaidFor(Tenant $tenant, string $channel): void
    {
        if (! in_array($channel, ['sms', 'whatsapp'], true)) {
            return; // email is always available, even on free plans
        }

        if (! $tenant->isPaid()) {
            throw new RuntimeException(__('messages.otp_paid_feature_required'));
        }
    }

    private function sendEmail(Otp $otp): void
    {
        Mail::raw($otp->code, function ($message) use ($otp) {
            $message->to($otp->email)
                ->subject(__('messages.otp_email_subject', ['app' => config('app.name')]));
        });
    }

    private function sendSms(Otp $otp): void
    {
        $config = config('otp.sms');
        $endpoint = $config['endpoint'] ?? null;
        $token = $config['token'] ?? null;

        if (blank($endpoint)) {
            // Development fallback: write the code to the log so it can be read
            Log::info('otp_sms_dev', ['phone' => $otp->phone, 'code' => $otp->code]);
            return;
        }

        Http::withToken($token)
            ->timeout(15)
            ->post($endpoint, [
                'to' => $otp->phone,
                'from' => $config['from'] ?? 'MAHACORE',
                'message' => __('messages.otp_sms_text', ['code' => $otp->code, 'app' => config('app.name')]),
            ]);
    }

    private function sendWhatsapp(Tenant $tenant, Otp $otp): void
    {
        if (! $tenant->hasWhatsAppApi()) {
            throw new RuntimeException(__('messages.whatsapp_not_configured'));
        }

        $config = config('otp.whatsapp');

        $response = Http::withToken($tenant->whatsapp_token)
            ->acceptJson()
            ->timeout(15)
            ->post("https://graph.facebook.com/v21.0/{$tenant->whatsapp_phone_number_id}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $otp->phone,
                'type' => 'template',
                'template' => [
                    'name' => $config['template'] ?? 'otp_code',
                    'language' => ['code' => $config['language'] ?? 'en'],
                    'components' => [[
                        'type' => 'body',
                        'parameters' => [
                            ['type' => 'text', 'text' => $otp->code],
                        ],
                    ]],
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('WhatsApp API error ' . $response->status() . ': ' . mb_substr($response->body(), 0, 300));
        }
    }
}
