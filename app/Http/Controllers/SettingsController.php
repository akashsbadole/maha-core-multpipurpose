<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Tenant;
use App\Support\Gstin;
use App\Support\IndianStates;
use App\Support\Phone;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(TenantContext $tenants): View
    {
        return view('settings.edit', [
            'biz' => Tenant::findOrFail($tenants->id()),
            'hasInvoices' => Invoice::exists(),
        ]);
    }

    public function passwordForm(): View
    {
        return view('account.password', ['user' => Auth::user()]);
    }

    public function update(Request $request, TenantContext $tenants): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'invoice_prefix' => ['required', 'string', 'regex:/^[A-Za-z0-9]{1,3}$/'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:2048'],
            'clear_logo' => ['nullable', 'boolean'],
            'whatsapp_phone_number_id' => ['nullable', 'string', 'max:40', 'regex:/^\d+$/'],
            'whatsapp_token' => ['nullable', 'string', 'max:1000'],
            'clear_whatsapp' => ['nullable', 'boolean'],
        ]);

        $phone = null;
        if (filled($data['phone'] ?? null)) {
            $phone = Phone::normalize($data['phone']);
            if ($phone === null) {
                throw ValidationException::withMessages(['phone' => __('messages.phone_invalid')]);
            }
        }

        $gstin = Gstin::normalize($data['gstin'] ?? null);
        if ($gstin !== null && ! Gstin::isValid($gstin)) {
            throw ValidationException::withMessages(['gstin' => __('settings.gstin_invalid')]);
        }
        if ($gstin !== null && ! IndianStates::contains(Gstin::stateCode($gstin))) {
            throw ValidationException::withMessages(['gstin' => __('settings.gstin_invalid')]);
        }
        if ($gstin !== null && blank($data['address'] ?? null)) {
            throw ValidationException::withMessages(['address' => __('settings.gst_address_required')]);
        }

        $biz = Tenant::findOrFail($tenants->id());

        $update = [
            'name' => trim($data['name']),
            'phone' => $phone,
            'address' => $data['address'] ?? null,
            'gstin' => $gstin,
            'invoice_prefix' => strtoupper($data['invoice_prefix']),
        ];

        if ($request->boolean('clear_logo')) {
            $update['logo'] = null;
        } elseif ($request->hasFile('logo')) {
            $update['logo'] = $request->file('logo')->store('tenant-logos/'.$biz->id, 'public');
        }

        if ($request->boolean('clear_whatsapp')) {
            $update['whatsapp_phone_number_id'] = null;
            $update['whatsapp_token'] = null;
        } else {
            if (filled($data['whatsapp_phone_number_id'] ?? null)) {
                $update['whatsapp_phone_number_id'] = $data['whatsapp_phone_number_id'];
            }
            if (filled($data['whatsapp_token'] ?? null)) { // write-only: blank keeps the stored token
                $update['whatsapp_token'] = $data['whatsapp_token'];
            }
        }

        $biz->update($update);

        return redirect()->route('settings.edit')->with('status', __('messages.saved'));
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = Auth::user();

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => __('settings.current_password_wrong')]);
        }

        $user->update(['password' => $data['password']]);

        return back()->with('status', __('settings.password_changed'));
    }
}
