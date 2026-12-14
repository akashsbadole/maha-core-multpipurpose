<?php

namespace App\Catalogue\Http\Controllers;

use App\Catalogue\Models\Entry;
use App\Catalogue\Services\CatalogueService;
use App\Http\Controllers\Controller;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class EntryController extends Controller
{
    public function __construct(private CatalogueService $catalogue) {}

    public function index(): View
    {
        $tenant = app(TenantContext::class)->get();
        $entries = Entry::withCount('enquiries')->orderBy('sort_order')->orderBy('profile_name')->get();

        return view('catalogue.index', [
            'entries' => $entries,
            'tenant' => $tenant,
            'shareUrl' => $this->catalogue->shareUrl($tenant),
            'published' => (bool) $tenant->catalog_published,
        ]);
    }

    public function create(): View
    {
        return view('catalogue.form', ['entry' => null, 'tenant' => app(TenantContext::class)->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateEntry($request);
        $data['company_name'] = ($data['company_name'] ?? null) ?: app(TenantContext::class)->get()->name;
        $data['photo_path'] = $this->storePhoto($request);

        Entry::create($data);

        return redirect()->route('catalogue.entries.index')->with('status', __('catalogue.entry_saved'));
    }

    public function edit(Entry $entry): View
    {
        return view('catalogue.form', ['entry' => $entry, 'tenant' => app(TenantContext::class)->get()]);
    }

    public function update(Request $request, Entry $entry): RedirectResponse
    {
        $data = $this->validateEntry($request);
        $data['company_name'] = ($data['company_name'] ?? null) ?: app(TenantContext::class)->get()->name;

        if ($request->hasFile('photo')) {
            $new = $this->storePhoto($request);
            if ($new && $entry->photo_path) {
                Storage::disk('local')->delete($entry->photo_path);
            }
            $data['photo_path'] = $new;
        }

        $entry->update($data);

        return redirect()->route('catalogue.entries.index')->with('status', __('catalogue.entry_saved'));
    }

    public function destroy(Entry $entry): RedirectResponse
    {
        if ($entry->photo_path) {
            Storage::disk('local')->delete($entry->photo_path);
        }
        $entry->delete();

        return redirect()->route('catalogue.entries.index')->with('status', __('catalogue.entry_deleted'));
    }

    public function toggleActive(Entry $entry): RedirectResponse
    {
        $entry->update(['is_active' => ! $entry->is_active]);

        return redirect()->route('catalogue.entries.index')->with('status', __('catalogue.entry_saved'));
    }

    public function publish(Request $request): RedirectResponse
    {
        $tenant = app(TenantContext::class)->get();
        $published = $request->boolean('published');
        $this->catalogue->setPublished($tenant, $published);

        return redirect()->route('catalogue.entries.index')
            ->with('status', $published ? __('catalogue.published') : __('catalogue.unpublished'));
    }

    private function validateEntry(Request $request): array
    {
        $data = $request->validate([
            'profile_name' => ['required', 'string', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'url' => ['nullable', 'string', 'max:500', 'url'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $data += ['company_name' => null, 'url' => null, 'description' => null, 'price_paise' => null];
        $data['price_paise'] = isset($data['price']) && $data['price'] !== '' && $data['price'] !== null
            ? (int) round(((float) $data['price']) * 100)
            : null;
        unset($data['price'], $data['photo']);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    private function storePhoto(Request $request): ?string
    {
        if (! $request->hasFile('photo')) {
            return null;
        }
        $tenantId = app(TenantContext::class)->id();

        return $request->file('photo')->store('catalogue/'.$tenantId, 'local');
    }
}
