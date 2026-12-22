<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Tenant;
use App\Services\AuditLogger;
use App\Support\Email;
use App\Support\Gstin;
use App\Support\IndianStates;
use App\Support\InvoiceThemeConfig;
use App\Support\Phone;
use App\Support\UserSessions;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(TenantContext $tenants): View
    {
        $tenant = Tenant::findOrFail($tenants->id());
        $termsTitle = InvoiceThemeConfig::get($tenant, 'driving-school', 'terms_title');
        $termsBody = InvoiceThemeConfig::get($tenant, 'driving-school', 'terms_body');
        $signatoryLabel = InvoiceThemeConfig::get($tenant, 'driving-school', 'signatory_label');
        $bankDetails = $tenant->bank_details ?: InvoiceThemeConfig::get($tenant, 'driving-school', 'bank_details');
        $signatoryName = $tenant->signatory_name ?: InvoiceThemeConfig::get($tenant, 'driving-school', 'signatory_name');

        $fy = \App\Support\FinancialYear::label(now());
        $seq = \App\Models\InvoiceSequence::where('fy', $fy)->first();
        $nextSeq = ($seq?->last ?? 0) + 1;
        $prefix = filled($tenant->invoice_prefix) ? strtoupper($tenant->invoice_prefix) : 'INV';
        $nextNumberPreview = sprintf('%s/%s/%04d', $prefix, $fy, $nextSeq);

        return view('settings.edit', [
            'biz' => $tenant,
            'hasInvoices' => Invoice::exists(),
            'termsTitle' => $termsTitle,
            'termsBody' => $termsBody,
            'signatoryLabel' => $signatoryLabel,
            'bankDetails' => $bankDetails,
            'signatoryName' => $signatoryName,
            'nextNumberPreview' => $nextNumberPreview,
            'invoiceFy' => $fy,
            'requireCompleteProfileForShare' => (bool) $tenant->require_complete_profile_for_share,
        ]);
    }

    public function passwordForm(): View
    {
        return view('account.password', ['user' => Auth::user()]);
    }

    public function updateEmail(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $rawEmail = $request->input('email');
        $email = is_string($rawEmail) ? Email::normalize($rawEmail) : $rawEmail;
        $request->merge(['email' => $email]);

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'email' => ['nullable', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user->id)],
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => __('settings.current_password_wrong')]);
        }

        $newEmail = $data['email'] ?? null;
        if ($user->email !== $newEmail) {
            $user->update(['email' => $newEmail]);
        }

        return back()->with('status', __('messages.saved'));
    }

    public function update(Request $request, TenantContext $tenants): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required_unless:theme_only,1', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'invoice_prefix' => ['required_unless:theme_only,1', 'string', 'regex:/^[A-Za-z0-9]{1,3}$/'],
            'default_invoice_theme' => ['nullable', 'string', Rule::in(['default', 'minimal', 'colorful', 'modern', 'driving-school', 'composition'])],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'clear_logo' => ['nullable', 'boolean'],
            'stamp_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'clear_stamp_image' => ['nullable', 'boolean'],
            'signature_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'clear_signature_image' => ['nullable', 'boolean'],
            'whatsapp_phone_number_id' => ['nullable', 'string', 'max:40', 'regex:/^\d+$/'],
            'whatsapp_token' => ['nullable', 'string', 'max:1000'],
            'clear_whatsapp' => ['nullable', 'boolean'],
            'terms_title' => ['nullable', 'string', 'max:100'],
            'terms_body' => ['nullable', 'string', 'max:2000'],
            'signatory_label' => ['nullable', 'string', 'max:100'],
            'bank_details' => ['nullable', 'string', 'max:1000'],
            'signatory_name' => ['nullable', 'string', 'max:120'],
            'upi_id' => ['nullable', 'string', 'max:120', 'regex:/^[a-zA-Z0-9.\-_]{2,}@[a-zA-Z]{2,}$/'],
            'require_complete_profile_for_share' => ['nullable', 'boolean'],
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

        $update = [];
        if (array_key_exists('name', $data)) {
            $update['name'] = trim($data['name']);
        }
        if (filled($data['phone'] ?? null)) {
            $update['phone'] = $phone;
        }
        if (array_key_exists('address', $data)) {
            $update['address'] = $data['address'];
        }
        if (array_key_exists('gstin', $data)) {
            $update['gstin'] = $gstin;
        }
        if (array_key_exists('invoice_prefix', $data)) {
            $update['invoice_prefix'] = strtoupper($data['invoice_prefix']);
        }
        if (array_key_exists('default_invoice_theme', $data)) {
            $update['default_invoice_theme'] = $data['default_invoice_theme'] ?: null;
        }
        if (array_key_exists('bank_details', $data)) {
            $update['bank_details'] = $data['bank_details'];
        }
        if (array_key_exists('signatory_name', $data)) {
            $update['signatory_name'] = $data['signatory_name'];
        }
        if (array_key_exists('upi_id', $data)) {
            $update['upi_id'] = $data['upi_id'] ?: null;
        }
        $update['require_complete_profile_for_share'] = $request->boolean('require_complete_profile_for_share');

        if ($request->boolean('clear_logo')) {
            $update['logo'] = null;
        } elseif ($request->hasFile('logo')) {
            $update['logo'] = $request->file('logo')->store('tenant-logos/'.$biz->id, 'public');
        }

        if ($request->boolean('clear_stamp_image')) {
            $update['stamp_image'] = null;
        } elseif ($request->hasFile('stamp_image')) {
            $update['stamp_image'] = $request->file('stamp_image')->store('tenant-stamps/'.$biz->id, 'public');
        }

        if ($request->boolean('clear_signature_image')) {
            $update['signature_image'] = null;
        } elseif ($request->hasFile('signature_image')) {
            $update['signature_image'] = $request->file('signature_image')->store('tenant-signatures/'.$biz->id, 'public');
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

        $themeConfig = $biz->invoice_theme_config ?? [];
        if (! is_array($themeConfig)) {
            $themeConfig = [];
        }
        if (! isset($themeConfig['driving-school']) || ! is_array($themeConfig['driving-school'])) {
            $themeConfig['driving-school'] = [];
        }
        if (array_key_exists('terms_title', $data) && $data['terms_title'] !== null) {
            $themeConfig['driving-school']['terms_title'] = $data['terms_title'];
        }
        if (array_key_exists('terms_body', $data) && $data['terms_body'] !== null) {
            $themeConfig['driving-school']['terms_body'] = $data['terms_body'];
        }
        if (array_key_exists('signatory_label', $data) && $data['signatory_label'] !== null) {
            $themeConfig['driving-school']['signatory_label'] = $data['signatory_label'];
        }
        if (array_key_exists('bank_details', $data) && $data['bank_details'] !== null) {
            $themeConfig['driving-school']['bank_details'] = $data['bank_details'];
        }
        if (array_key_exists('signatory_name', $data) && $data['signatory_name'] !== null) {
            $themeConfig['driving-school']['signatory_name'] = $data['signatory_name'];
        }
        $biz->update(['invoice_theme_config' => $themeConfig]);

        return redirect()->route('settings.edit')->with('status', __('messages.saved'));
    }

    public function password(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = Auth::user();

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => __('settings.current_password_wrong')]);
        }

        $user->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
        ])->save();

        UserSessions::forgetUser($user->id, $request->session()->getId());
        $request->session()->regenerate();

        $audit->record(AuditLog::EVENT_PASSWORD_CHANGED, $user);

        return back()->with('status', __('settings.password_changed'));
    }
}
