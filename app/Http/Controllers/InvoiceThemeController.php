<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Support\InvoiceThemeConfig;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvoiceThemeController extends Controller
{
    private const THEME = 'composition';

    public function edit(TenantContext $tenants): View
    {
        $tenant = Tenant::findOrFail($tenants->id());
        $labels = InvoiceThemeConfig::all($tenant, self::THEME);

        return view('settings.invoice-theme', [
            'tenant' => $tenant,
            'theme' => self::THEME,
            'labels' => $labels,
            'keys' => InvoiceThemeConfig::keys(self::THEME),
        ]);
    }

    public function update(Request $request, TenantContext $tenants): RedirectResponse
    {
        Gate::authorize('settings.manage');

        $tenant = Tenant::findOrFail($tenants->id());
        $keys = InvoiceThemeConfig::keys(self::THEME);

        $rules = [];
        foreach ($keys as $key) {
            $rules[$key] = ['nullable', 'string', 'max:500'];
        }
        // amount_in_words may hold longer phrases; allow it explicitly too.
        $rules['amount_in_words'] = ['nullable', 'string', 'max:1000'];

        $data = $request->validate($rules);

        $config = $tenant->invoice_theme_config ?? [];
        if (! is_array($config) || ! isset($config[self::THEME]) || ! is_array($config[self::THEME])) {
            $config[self::THEME] = [];
        }

        foreach ($keys as $key) {
            if (array_key_exists($key, $data) && $data[$key] !== null) {
                $config[self::THEME][$key] = $data[$key];
            } elseif (isset($config[self::THEME][$key])) {
                unset($config[self::THEME][$key]);
            }
        }

        $tenant->update(['invoice_theme_config' => $config]);

        return redirect()->route('invoice-theme.edit')->with('status', __('messages.saved'));
    }
}
