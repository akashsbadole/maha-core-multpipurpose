<?php

namespace App\Catalogue\Services;

use App\Models\Tenant;

class CatalogueService
{
    public function setPublished(Tenant $tenant, bool $published): void
    {
        $tenant->update(['catalog_published' => $published]);
    }

    public function shareUrl(Tenant $tenant): string
    {
        return url('/catalog/'.$tenant->slug);
    }

    public function publishedTenantBySlug(string $slug): Tenant
    {
        return Tenant::where('slug', $slug)
            ->where('is_active', true)
            ->where('catalog_published', true)
            ->firstOrFail();
    }
}
