<?php

namespace App\Http\Controllers;

use App\Models\Otp;
use App\Models\Tenant;
use App\Services\OtpService;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OtpController extends Controller
{
    public function showRequest(Request $request): View
    {
        $tenant = $request->user()->tenant;

        return view('auth.otp-request', [
            'tenant' => $tenant,
            'canSms' => $tenant->isPaid(),
            'canWhatsapp' => $tenant->isPaid() && $tenant->hasWhatsAppApi(),
        ]);
    }

    public function request(Request $request, OtpService $otpService): RedirectResponse
    {
        $tenant = $request->user()->tenant;

        $data = $request->validate([
            'channel' => ['required', 'in:email,sms,whatsapp'],
            'identifier' => ['required', 'string'],
        ]);

        // Free (trial) tenants can only use email
        if (! $tenant->isPaid() && in_array($data['channel'], ['sms', 'whatsapp'], true)) {
            throw ValidationException::withMessages([
                'channel' => __('messages.otp_paid_feature_required'),
            ]);
        }

        if ($data['channel'] === 'email') {
            $request->validate(['identifier' => ['required', 'email', 'max:120']]);
        } else {
            $phone = Phone::normalize($data['identifier']);
            if ($phone === null) {
                throw ValidationException::withMessages(['identifier' => __('messages.phone_invalid')]);
            }
            $data['identifier'] = $phone;
        }

        try {
            $otpService->send($tenant, $data['channel'], $data['identifier']);
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['channel' => $e->getMessage()]);
        }

        return back()->with('status', __('messages.otp_sent', ['channel' => $data['channel']]));
    }

    public function showVerify(Request $request): View
    {
        $tenant = $request->user()->tenant;

        return view('auth.otp-verify', [
            'tenant' => $tenant,
            'canSms' => $tenant->isPaid(),
            'canWhatsapp' => $tenant->isPaid() && $tenant->hasWhatsAppApi(),
        ]);
    }

    public function verify(Request $request, OtpService $otpService): RedirectResponse
    {
        $tenant = $request->user()->tenant;

        $data = $request->validate([
            'channel' => ['required', 'in:email,sms,whatsapp'],
            'identifier' => ['required', 'string'],
            'code' => ['required', 'string', 'size:6'],
        ]);

        // Free (trial) tenants can only use email
        if (! $tenant->isPaid() && in_array($data['channel'], ['sms', 'whatsapp'], true)) {
            throw ValidationException::withMessages([
                'channel' => __('messages.otp_paid_feature_required'),
            ]);
        }

        if ($data['channel'] !== 'email') {
            $phone = Phone::normalize($data['identifier']);
            if ($phone === null) {
                throw ValidationException::withMessages(['identifier' => __('messages.phone_invalid')]);
            }
            $data['identifier'] = $phone;
        }

        $valid = $otpService->verify($tenant, $data['channel'], $data['identifier'], $data['code']);

        if (! $valid) {
            throw ValidationException::withMessages(['code' => __('messages.otp_invalid')]);
        }

        return redirect()->route('dashboard')->with('status', __('messages.otp_verified'));
    }
}
