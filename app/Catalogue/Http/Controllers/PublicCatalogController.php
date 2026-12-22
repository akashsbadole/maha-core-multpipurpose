<?php

namespace App\Catalogue\Http\Controllers;

use App\Catalogue\Models\Entry;
use App\Catalogue\Services\CatalogueService;
use App\Catalogue\Services\EnquiryService;
use App\Clinic\Models\ClinicService;
use App\Clinic\Models\Department;
use App\Clinic\Models\Doctor;
use App\Http\Controllers\Controller;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicCatalogController extends Controller
{
    public function __construct(private CatalogueService $catalogue, private EnquiryService $enquiries) {}

    public function show(string $slug): View
    {
        $tenant = $this->catalogue->publishedTenantBySlug($slug);
        $entries = Entry::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->orderBy('sort_order')->orderBy('profile_name')
            ->get();

        $departments = collect();
        $doctors = collect();
        $clinicServices = collect();

        if ($tenant->business_type === 'clinic') {
            [$departments, $doctors, $clinicServices] = $this->hospitalProfile($tenant->id);
        }

        return view('catalogue.public', compact('tenant', 'entries', 'departments', 'doctors', 'clinicServices'));
    }

    public function store(Request $request, string $slug): RedirectResponse
    {
        $tenant = $this->catalogue->publishedTenantBySlug($slug);

        if (filled($request->input('website'))) {
            return redirect()->route('catalogue.public.show', $slug)->with('status', __('catalogue.thank_you'));
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:20', function ($attribute, $value, $fail) {
                if (Phone::normalize((string) $value) === null) {
                    $fail(__('catalogue.invalid_phone'));
                }
            }],
            'message' => ['required', 'string', 'max:2000'],
            'catalogue_entry_id' => ['nullable', 'integer'],
        ]);

        if (! empty($data['catalogue_entry_id'])) {
            $entry = Entry::withoutGlobalScopes()
                ->where('id', $data['catalogue_entry_id'])
                ->where('tenant_id', $tenant->id)
                ->where('is_active', true)
                ->firstOrFail();
            $this->enquiries->submitPublic($entry, $data);
        } else {
            $this->enquiries->submitGeneral($tenant, $data);
        }

        return redirect()->route('catalogue.public.show', $slug)->with('status', __('catalogue.thank_you'));
    }

    public function photo(string $slug, int $entryId): StreamedResponse
    {
        $tenant = $this->catalogue->publishedTenantBySlug($slug);
        $entry = Entry::withoutGlobalScopes()
            ->where('id', $entryId)
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->firstOrFail();

        abort_unless($entry->photo_path && Storage::disk('local')->exists($entry->photo_path), 404);

        return Storage::disk('local')->response($entry->photo_path, null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function doctorPhoto(string $slug, int $doctorId): StreamedResponse
    {
        $tenant = $this->catalogue->publishedTenantBySlug($slug);
        $doctor = Doctor::withoutGlobalScopes()
            ->where('id', $doctorId)
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->firstOrFail();

        abort_unless($doctor->photo_path && Storage::disk('local')->exists($doctor->photo_path), 404);

        return Storage::disk('local')->response($doctor->photo_path, null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /**
     * Public hospital profile: active departments, doctors and services for one clinic tenant.
     * Queries bypass the tenant scope (no tenant context on public routes) and filter explicitly.
     *
     * @return array{0:Collection<int,Department>, 1:Collection<int,Doctor>, 2:Collection<int,ClinicService>}
     */
    private function hospitalProfile(int $tenantId): array
    {
        $departments = Department::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('sort_order')->orderBy('name')
            ->get();

        $departmentsById = $departments->keyBy('id');

        $doctors = Doctor::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('sort_order')->orderBy('name')
            ->get();
        foreach ($doctors as $doctor) {
            $doctor->setRelation('department', $departmentsById->get($doctor->department_id));
        }

        $clinicServices = ClinicService::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('sort_order')->orderBy('name')
            ->get();
        foreach ($clinicServices as $service) {
            $service->setRelation('department', $departmentsById->get($service->department_id));
        }

        return [$departments, $doctors, $clinicServices];
    }
}
