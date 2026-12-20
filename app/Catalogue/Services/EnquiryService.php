<?php

namespace App\Catalogue\Services;

use App\Catalogue\Models\Entry;
use App\Catalogue\Models\Enquiry;
use App\Models\Party;
use App\Models\Tenant;
use App\Services\PartyResolver;
use App\Support\Phone;
use App\Support\WhatsAppLink;
use App\Tenancy\TenantContext;
use InvalidArgumentException;

class EnquiryService
{
    public function logManual(array $data): Enquiry
    {
        $entry = isset($data['catalogue_entry_id']) && $data['catalogue_entry_id']
            ? Entry::findOrFail($data['catalogue_entry_id'])
            : null;

        return Enquiry::create([
            'tenant_id' => $this->tenantId(),
            'catalogue_entry_id' => $entry?->id,
            'entry_title' => $entry?->profile_name,
            'source' => 'manual',
            'kind' => $data['kind'] ?? 'enquiry',
            'name' => $data['name'],
            'phone' => Phone::normalize($data['phone']) ?? $data['phone'],
            'message' => $data['message'],
            'status' => 'new',
        ]);
    }

    public function submitPublic(Entry $entry, array $data): Enquiry
    {
        // Public catalogue visitors have no authenticated tenant; run the insert
        // inside the entry's tenant context so the tenancy hook forces the right tenant_id.
        $tenant = Tenant::findOrFail($entry->tenant_id);

        return app(TenantContext::class)->run($tenant, fn () => Enquiry::create([
            'tenant_id' => $tenant->id,
            'catalogue_entry_id' => $entry->id,
            'entry_title' => $entry->profile_name,
            'source' => 'public_form',
            'kind' => 'enquiry',
            'name' => $data['name'],
            'phone' => Phone::normalize($data['phone']) ?? $data['phone'],
            'message' => $data['message'],
            'status' => 'new',
        ]));
    }

    public function submitGeneral(Tenant $tenant, array $data): Enquiry
    {
        return app(TenantContext::class)->run($tenant, fn () => Enquiry::create([
            'tenant_id' => $tenant->id,
            'catalogue_entry_id' => null,
            'entry_title' => null,
            'source' => 'public_form',
            'kind' => 'enquiry',
            'name' => $data['name'],
            'phone' => Phone::normalize($data['phone']) ?? $data['phone'],
            'message' => $data['message'],
            'status' => 'new',
        ]));
    }

    public function convert(Enquiry $enquiry): Party
    {
        if ($enquiry->party_id) {
            return $enquiry->party;
        }

        $party = app(PartyResolver::class)->resolve(null, $enquiry->name, $enquiry->phone);
        if ($party === null) {
            throw new InvalidArgumentException('Enquiry has no name or phone to convert.');
        }
        $enquiry->update(['party_id' => $party->id, 'status' => 'converted']);

        return $party;
    }

    public function whatsAppReplyLink(Enquiry $enquiry): string
    {
        $tenant = Tenant::find($enquiry->tenant_id);
        $message = __('catalogue.whatsapp_reply', [
            'business' => $tenant?->name ?? '',
            'entry' => $enquiry->entry_title ?? '',
        ]);

        return WhatsAppLink::to($enquiry->phone, $message);
    }

    public function dueList(): iterable
    {
        return Enquiry::due()->orderBy('follow_up_on')->orderBy('id')->get();
    }

    private function tenantId(): int
    {
        $id = app(TenantContext::class)->id();
        if ($id === null) {
            throw new InvalidArgumentException('No active tenant.');
        }

        return (int) $id;
    }
}
