<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Gstin;
use App\Support\IndianStates;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminTenantController extends Controller
{
    public const PLANS = ['trial', 'basic', 'pro'];

    public function index(Request $request): View
    {
        $tenants = Tenant::query()
            ->when(filled($request->input('q')), function ($query) use ($request) {
                $q = '%' . trim((string) $request->input('q')) . '%';
                $query->where(function ($query) use ($q) {
                    $query->where('name', 'like', $q)
                        ->orWhere('phone', 'like', $q)
                        ->orWhere('slug', 'like', $q);
                });
            })
            ->when(filled($request->input('business_type')) && in_array($request->input('business_type'), Tenant::TYPES, true), fn ($query) => $query->where('business_type', $request->input('business_type')))
            ->when(filled($request->input('plan')) && in_array($request->input('plan'), self::PLANS, true), fn ($query) => $query->where('plan', $request->input('plan')))
            ->when($request->input('status') === 'active', fn ($query) => $query->where('is_active', true))
            ->when($request->input('status') === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        $tenantIds = $tenants->getCollection()->pluck('id');
        if ($tenantIds->isNotEmpty()) {
            $counts = User::whereIn('tenant_id', $tenantIds)
                ->selectRaw('tenant_id, count(*) as aggregate')
                ->groupBy('tenant_id')
                ->pluck('aggregate', 'tenant_id');

            $owners = User::whereIn('tenant_id', $tenantIds)
                ->where('role', User::ROLE_OWNER)
                ->orderBy('id')
                ->get()
                ->groupBy('tenant_id')
                ->map(fn ($owners) => $owners->first());

            foreach ($tenants->getCollection() as $tenant) {
                $owner = $owners->get($tenant->id);
                $tenant->setAttribute('users_count', (int) ($counts->get($tenant->id) ?? 0));
                $tenant->setAttribute('owner_name', $owner?->name);
                $tenant->setAttribute('owner_id', $owner?->id);
            }
        }

        return view('admin.tenants.index', [
            'tenants' => $tenants,
            'types' => Tenant::TYPES,
            'plans' => self::PLANS,
        ]);
    }

    public function create(): View
    {
        return view('admin.tenants.create', [
            'types' => Tenant::TYPES,
            'plans' => self::PLANS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $ownerPhone = Phone::normalize($request->input('owner_phone'));
        if ($ownerPhone === null) {
            throw ValidationException::withMessages(['owner_phone' => __('messages.phone_invalid')]);
        }
        $request->merge(['owner_phone' => $ownerPhone]);

        if (filled($request->input('phone'))) {
            $phone = Phone::normalize($request->input('phone'));
            if ($phone === null) {
                throw ValidationException::withMessages(['phone' => __('messages.phone_invalid')]);
            }
            $request->merge(['phone' => $phone]);
        }

        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:120'],
            'business_type' => ['required', Rule::in(Tenant::TYPES)],
            'phone' => ['nullable', 'string', 'max:20'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'plan' => ['nullable', Rule::in(self::PLANS)],
            'owner_name' => ['required', 'string', 'max:80'],
            'owner_phone' => ['required', 'string', Rule::unique('users', 'phone')],
            'owner_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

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

        $plan = $data['plan'] ?? 'trial';

        $tenant = DB::transaction(function () use ($data, $gstin, $plan) {
            $tenant = Tenant::create([
                'name' => trim($data['business_name']),
                'slug' => (Str::slug($data['business_name']) ?: 'biz') . '-' . Str::lower(Str::random(5)),
                'business_type' => $data['business_type'],
                'phone' => filled($data['phone'] ?? null) ? $data['phone'] : null,
                'gstin' => $gstin,
                'address' => $data['address'] ?? null,
                'plan' => $plan,
                'trial_ends_at' => $plan === 'trial' ? now()->addDays(30) : null,
                'is_active' => true,
            ]);

            User::create([
                'tenant_id' => $tenant->id,
                'name' => trim($data['owner_name']),
                'phone' => $data['owner_phone'],
                'role' => User::ROLE_OWNER,
                'password' => $data['owner_password'],
                'is_active' => true,
            ]);

            return $tenant;
        });

        return redirect()->route('admin.tenants.show', $tenant)->with('status', __('messages.saved'));
    }

    public function show(Tenant $tenant): View
    {
        $owner = User::where('tenant_id', $tenant->id)->where('role', User::ROLE_OWNER)->orderBy('id')->first();
        $users = User::where('tenant_id', $tenant->id)->orderBy('name')->orderBy('id')->get();

        $trialStatusText = $this->trialStatusText($tenant);

        return view('admin.tenants.show', [
            'tenant' => $tenant,
            'owner' => $owner,
            'users' => $users,
            'counts' => [
                'parties' => $this->tenantCount('parties', $tenant->id),
                'invoices' => $this->tenantCount('invoices', $tenant->id),
                'payments' => $this->tenantCount('payments', $tenant->id),
            ],
            'trialStatusText' => $trialStatusText,
        ]);
    }

    public function edit(Tenant $tenant): View
    {
        return view('admin.tenants.edit', [
            'tenant' => $tenant,
            'types' => Tenant::TYPES,
            'plans' => self::PLANS,
        ]);
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        if (filled($request->input('phone'))) {
            $phone = Phone::normalize($request->input('phone'));
            if ($phone === null) {
                throw ValidationException::withMessages(['phone' => __('messages.phone_invalid')]);
            }
            $request->merge(['phone' => $phone]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'business_type' => ['required', Rule::in(Tenant::TYPES)],
            'phone' => ['nullable', 'string', 'max:20'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'invoice_prefix' => ['required', 'string', 'regex:/^[A-Za-z0-9]{1,3}$/'],
            'plan' => ['required', Rule::in(self::PLANS)],
            'trial_ends_at' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ]);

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

        $tenant->update([
            'name' => trim($data['name']),
            'business_type' => $data['business_type'],
            'phone' => filled($data['phone'] ?? null) ? $data['phone'] : null,
            'gstin' => $gstin,
            'address' => $data['address'] ?? null,
            'invoice_prefix' => strtoupper(trim($data['invoice_prefix'])),
            'plan' => $data['plan'],
            'trial_ends_at' => $data['trial_ends_at'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.tenants.show', $tenant)->with('status', __('messages.saved'));
    }

    public function toggleActive(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['is_active' => ! $tenant->is_active]);

        return back()->with('status', __('messages.saved'));
    }

    private function tenantCount(string $table, int $tenantId): int
    {
        return Schema::hasTable($table)
            ? (int) DB::table($table)->where('tenant_id', $tenantId)->count()
            : 0;
    }

    private function trialStatusText(Tenant $tenant): string
    {
        if ($tenant->trial_ends_at === null) {
            return __('admin.trial_none');
        }

        $date = $tenant->trial_ends_at->toDateString();

        if ($tenant->trial_ends_at->isPast()) {
            return __('admin.trial_expired', ['date' => $date]);
        }

        return __('admin.trial_ends_on', [
            'date' => $date,
            'days' => (int) now()->diffInDays($tenant->trial_ends_at),
        ]);
    }
}
