<?php

namespace Tests\Feature;

use App\Catalogue\Models\Enquiry;
use App\Catalogue\Models\Entry;
use App\Catalogue\Services\EnquiryService;
use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class CatalogueModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $owner;

    private User $viewer;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->makeTenant('Catalogue Shop');
        $this->owner = $this->makeUser($this->tenant, 'owner', 'Owner One');
        $this->viewer = $this->makeUser($this->tenant, 'viewer', 'Viewer One');
        app(TenantContext::class)->set($this->tenant);
    }

    private function makeTenant(string $name): Tenant
    {
        return Tenant::create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.(++$this->seq).'-'.Str::lower(Str::random(4)),
            'business_type' => 'retail',
            'catalog_published' => true,
        ]);
    }

    private function makeUser(Tenant $tenant, string $role, string $name): User
    {
        return User::create([
            'tenant_id' => $tenant->id,
            'name' => $name,
            'phone' => '91'.(9860000000 + (++$this->seq) * 11),
            'role' => $role,
            'password' => 'secret-pass-1',
            'is_active' => true,
        ]);
    }

    private function makeEntry(array $overrides = []): Entry
    {
        return Entry::create(array_merge([
            'profile_name' => 'Cotton Kurti',
            'company_name' => 'Catalogue Shop',
            'url' => 'https://example.com/kurti',
            'description' => 'Pure cotton',
            'price_paise' => 99900,
            'is_active' => true,
            'sort_order' => 1,
        ], $overrides));
    }

    public function test_entry_create_defaults_company_name_to_business_name(): void
    {
        $this->actingAs($this->owner)->post(route('catalogue.entries.store'), [
            'profile_name' => 'Silk Saree',
            'url' => 'https://example.com/saree',
            'is_active' => '1',
        ])->assertRedirect(route('catalogue.entries.index'));

        $entry = Entry::first();
        $this->assertNotNull($entry);
        $this->assertSame('Catalogue Shop', $entry->company_name);
        $this->assertNull($entry->price_paise);
    }

    public function test_public_page_lists_only_active_entries_when_published(): void
    {
        $this->makeEntry();
        $this->makeEntry(['profile_name' => 'Hidden Item', 'is_active' => false]);

        $this->get('/catalog/'.$this->tenant->slug)
            ->assertOk()
            ->assertSee('Cotton Kurti')
            ->assertSee('Catalogue Shop')
            ->assertDontSee('Hidden Item');
    }

    public function test_unpublished_catalog_public_page_404(): void
    {
        $this->tenant->update(['catalog_published' => false]);
        $this->get('/catalog/'.$this->tenant->slug)->assertNotFound();
    }

    public function test_public_form_creates_enquiry_and_honeypot_drops(): void
    {
        $entry = $this->makeEntry();

        $this->post('/catalog/'.$this->tenant->slug.'/enquiries', [
            'catalogue_entry_id' => $entry->id,
            'name' => 'Walk-in Buyer',
            'phone' => '9822012345',
            'message' => 'Is this available?',
        ])->assertRedirect();

        $enquiry = Enquiry::first();
        $this->assertNotNull($enquiry);
        $this->assertSame('public_form', $enquiry->source);
        $this->assertSame('Cotton Kurti', $enquiry->entry_title);
        $this->assertSame('new', $enquiry->status);

        $this->post('/catalog/'.$this->tenant->slug.'/enquiries', [
            'name' => 'Bot',
            'phone' => '9822012346',
            'message' => 'spam',
            'website' => 'http://spam.example',
        ])->assertRedirect();

        $this->assertSame(1, Enquiry::count());
    }

    public function test_public_form_to_inactive_entry_404(): void
    {
        $entry = $this->makeEntry(['is_active' => false]);

        $this->post('/catalog/'.$this->tenant->slug.'/enquiries', [
            'catalogue_entry_id' => $entry->id,
            'name' => 'Buyer',
            'phone' => '9822012345',
            'message' => 'Hi',
        ])->assertNotFound();

        $this->assertSame(0, Enquiry::count());
    }

    public function test_manual_log_status_flow_and_due_list(): void
    {
        $entry = $this->makeEntry();
        $enquiry = app(EnquiryService::class)->logManual([
            'kind' => 'message',
            'catalogue_entry_id' => $entry->id,
            'name' => 'Caller One',
            'phone' => '9822012347',
            'message' => 'Asked on WhatsApp',
        ]);

        $this->assertSame('manual', $enquiry->source);
        $this->assertSame('message', $enquiry->kind);

        $enquiry->update(['status' => 'follow_up', 'follow_up_on' => today()->subDay()]);
        $this->assertSame(1, Enquiry::due()->count());

        $this->actingAs($this->owner)->get(route('catalogue.enquiries.index', ['due' => 1]))
            ->assertOk()->assertSee('Caller One');
    }

    public function test_convert_creates_party_and_reuses_on_second_enquiry(): void
    {
        $svc = app(EnquiryService::class);
        $a = $svc->logManual(['kind' => 'enquiry', 'name' => 'Buyer A', 'phone' => '9822012348', 'message' => 'Hi']);
        $b = $svc->logManual(['kind' => 'call', 'name' => 'Buyer A Again', 'phone' => '+91 98220 12348', 'message' => 'Called again']);

        $partyA = $svc->convert($a);
        $partyB = $svc->convert($b);

        $this->assertSame($partyA->id, $partyB->id);
        $this->assertSame('converted', $a->refresh()->status);
        $this->assertSame($partyA->id, (int) $a->party_id);
        $this->assertSame(1, Party::where('tenant_id', $this->tenant->id)->count());
    }

    public function test_viewer_readonly_and_convert_forbidden(): void
    {
        $entry = $this->makeEntry();

        $this->actingAs($this->viewer)->get(route('catalogue.entries.index'))->assertOk();
        $this->actingAs($this->viewer)->post(route('catalogue.entries.store'), [
            'profile_name' => 'Nope', 'is_active' => '1',
        ])->assertForbidden();
        $this->assertSame(1, Entry::count());

        $enquiry = app(EnquiryService::class)->logManual([
            'name' => 'Buyer', 'phone' => '9822012349', 'message' => 'Hi',
        ]);

        $this->actingAs($this->viewer)->post(route('catalogue.enquiries.convert', $enquiry))
            ->assertForbidden();
    }

    public function test_cross_tenant_entry_and_enquiry_404(): void
    {
        $entry = $this->makeEntry();
        $enquiry = app(EnquiryService::class)->logManual([
            'name' => 'Buyer', 'phone' => '9822012350', 'message' => 'Hi',
        ]);

        $otherTenant = $this->makeTenant('Other Catalogue');
        $otherOwner = $this->makeUser($otherTenant, 'owner', 'Other Owner');

        $this->actingAs($otherOwner)->get(route('catalogue.enquiries.show', $enquiry))->assertNotFound();
        $this->actingAs($otherOwner)->get(route('catalogue.entries.edit', $entry))->assertNotFound();
    }

    public function test_photo_route_serves_only_when_published(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('catalogue/'.$this->tenant->id.'/x.jpg', 'fake-jpeg');
        $entry = $this->makeEntry(['photo_path' => 'catalogue/'.$this->tenant->id.'/x.jpg']);

        $this->get(route('catalogue.public.photo', [$this->tenant->slug, $entry->id]))->assertOk();

        $this->tenant->update(['catalog_published' => false]);
        $this->get(route('catalogue.public.photo', [$this->tenant->slug, $entry->id]))->assertNotFound();
    }

    public function test_catalog_works_for_other_business_types(): void
    {
        $broker = $this->makeTenant('Broker Listings');
        $broker->update(['business_type' => 'broker']);
        $brokerOwner = $this->makeUser($broker, 'owner', 'Broker Owner');

        $this->actingAs($brokerOwner)->get(route('catalogue.entries.index'))->assertOk();
        $this->actingAs($brokerOwner)->get('/catalog/'.$broker->slug)->assertOk();
    }
}
