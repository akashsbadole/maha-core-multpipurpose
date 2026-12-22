<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\Pdf\PdfDocuments;
use App\Services\Pdf\PdfRenderer;
use App\Support\InvoiceAssets;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InvoiceAssetsTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $owner;

    private Party $party;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Sunshine Driving School',
            'slug' => 'sunshine-driving-assets',
            'business_type' => 'driving_school',
            'gstin' => '27AABCS1234F1ZR',
            'address' => 'New Manish Nagar, Nagpur — 440015',
            'phone' => '8007996511',
        ]);
        app(TenantContext::class)->set($this->tenant);
        $this->owner = User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Owner',
            'phone' => '919876543210',
            'role' => 'owner',
            'password' => 'secret-pass-1',
        ]);
        $this->party = Party::create(['name' => 'Minal Lengure', 'phone' => '9420080499']);
    }

    private function makeInvoice(string $theme): Invoice
    {
        return app(InvoiceService::class)->create($this->party, [
            'issue_date' => today()->toDateString(),
            'theme' => $theme,
            'lines' => [
                ['description' => 'LMV (Light Motor Vehicle Training)', 'qty' => '1', 'rate' => '4000', 'gst_rate' => '0'],
            ],
        ]);
    }

    public function test_owner_can_upload_and_clear_stamp_and_signature_images_from_settings(): void
    {
        Storage::fake('public');

        $this->actingAs($this->owner)->put(route('settings.update'), [
            'name' => $this->tenant->name,
            'invoice_prefix' => 'INV',
            'stamp_image' => UploadedFile::fake()->image('stamp.png', 120, 120),
            'signature_image' => UploadedFile::fake()->image('signature.png', 220, 80),
        ])->assertRedirect(route('settings.edit'))->assertSessionHasNoErrors();

        $tenant = $this->tenant->fresh();
        $this->assertNotNull($tenant->stamp_image);
        $this->assertNotNull($tenant->signature_image);
        Storage::disk('public')->assertExists($tenant->stamp_image);
        Storage::disk('public')->assertExists($tenant->signature_image);

        $this->actingAs($this->owner)->put(route('settings.update'), [
            'name' => $tenant->name,
            'invoice_prefix' => 'INV',
            'clear_stamp_image' => '1',
            'clear_signature_image' => '1',
        ])->assertRedirect(route('settings.edit'));

        $tenant->refresh();
        $this->assertNull($tenant->stamp_image);
        $this->assertNull($tenant->signature_image);
    }

    public function test_settings_page_shows_stamp_and_signature_fields_and_previews(): void
    {
        Storage::fake('public');
        $stamp = UploadedFile::fake()->image('stamp.png', 120, 120)->store('tenant-stamps/'.$this->tenant->id, 'public');
        $signature = UploadedFile::fake()->image('signature.png', 220, 80)->store('tenant-signatures/'.$this->tenant->id, 'public');
        $this->tenant->update(['stamp_image' => $stamp, 'signature_image' => $signature]);

        $this->actingAs($this->owner)
            ->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('name="stamp_image"', false)
            ->assertSee('name="signature_image"', false)
            ->assertSee(InvoiceAssets::imageSrc($stamp), false)
            ->assertSee(InvoiceAssets::imageSrc($signature), false);
    }

    public function test_composition_invoice_show_and_pdf_include_stamp_and_signature(): void
    {
        Storage::fake('public');
        $stamp = UploadedFile::fake()->image('stamp.png', 120, 120)->store('tenant-stamps/'.$this->tenant->id, 'public');
        $signature = UploadedFile::fake()->image('signature.png', 220, 80)->store('tenant-signatures/'.$this->tenant->id, 'public');
        $this->tenant->update(['stamp_image' => $stamp, 'signature_image' => $signature]);
        app(TenantContext::class)->set($this->tenant->fresh());

        $invoice = $this->makeInvoice('composition');

        $this->actingAs($this->owner)
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee(InvoiceAssets::imageSrc($stamp), false)
            ->assertSee(InvoiceAssets::imageSrc($signature), false)
            ->assertSee('Company stamp')
            ->assertSee('Authorised signature');

        $html = view('invoices.themes.composition', [
            'tenant' => $this->tenant->fresh(),
            'invoice' => $invoice,
            'labels' => \App\Support\InvoiceThemeConfig::all($this->tenant, 'composition'),
            'amountInWords' => 'Four Thousand Rupees Only',
            'pdf' => true,
        ])->render();
        $this->assertStringContainsString('data:image/png;base64,', $html);
        $this->assertStringContainsString('Company stamp', $html);
        $this->assertStringContainsString('Authorised signature', $html);

        if (PdfRenderer::available()) {
            $pdf = app(PdfDocuments::class)->invoice($invoice, $this->tenant->fresh(), 'en');
            $this->assertStringStartsWith('%PDF', $pdf);
            $this->assertGreaterThan(1000, strlen($pdf));
        }
    }

    public function test_driving_school_invoice_uses_uploaded_stamp_and_signature(): void
    {
        Storage::fake('public');
        $stamp = UploadedFile::fake()->image('stamp.png', 120, 120)->store('tenant-stamps/'.$this->tenant->id, 'public');
        $signature = UploadedFile::fake()->image('signature.png', 220, 80)->store('tenant-signatures/'.$this->tenant->id, 'public');
        $this->tenant->update(['stamp_image' => $stamp, 'signature_image' => $signature]);
        app(TenantContext::class)->set($this->tenant->fresh());

        $invoice = $this->makeInvoice('driving-school');

        $this->actingAs($this->owner)
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee(InvoiceAssets::imageSrc($stamp), false)
            ->assertSee(InvoiceAssets::imageSrc($signature), false)
            ->assertSee('Company stamp')
            ->assertSee('Authorised signature')
            ->assertDontSee('Official School Stamp');

        $html = view('invoices.themes.driving-school', [
            'tenant' => $this->tenant->fresh(),
            'invoice' => $invoice,
            'labels' => \App\Support\InvoiceThemeConfig::all($this->tenant, 'driving-school'),
            'amountInWords' => 'Four Thousand Rupees Only',
            'pdf' => true,
        ])->render();
        $this->assertStringContainsString('data:image/png;base64,', $html);

        if (PdfRenderer::available()) {
            $pdf = app(PdfDocuments::class)->invoice($invoice, $this->tenant->fresh(), 'en');
            $this->assertStringStartsWith('%PDF', $pdf);
        }
    }

    public function test_legacy_invoice_theme_show_and_pdf_include_stamp_and_signature(): void
    {
        Storage::fake('public');
        $stamp = UploadedFile::fake()->image('stamp.png', 120, 120)->store('tenant-stamps/'.$this->tenant->id, 'public');
        $signature = UploadedFile::fake()->image('signature.png', 220, 80)->store('tenant-signatures/'.$this->tenant->id, 'public');
        $this->tenant->update(['stamp_image' => $stamp, 'signature_image' => $signature]);
        app(TenantContext::class)->set($this->tenant->fresh());

        $invoice = $this->makeInvoice('modern');

        $this->actingAs($this->owner)
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee(InvoiceAssets::imageSrc($stamp), false)
            ->assertSee(InvoiceAssets::imageSrc($signature), false)
            ->assertSee('Company stamp')
            ->assertSee('Authorised signature');

        $legacyHtml = view('pdf.invoice', [
            'tenant' => $this->tenant->fresh(),
            'invoice' => $invoice,
            'theme' => 'modern',
        ])->render();
        $this->assertStringContainsString('data:image/png;base64,', $legacyHtml);
        $this->assertStringContainsString('Company stamp', $legacyHtml);
        $this->assertStringContainsString('Authorised signature', $legacyHtml);

        if (PdfRenderer::available()) {
            $pdf = app(PdfDocuments::class)->invoice($invoice, $this->tenant->fresh(), 'en');
            $this->assertStringStartsWith('%PDF', $pdf);
            $this->assertGreaterThan(1000, strlen($pdf));
        }
    }

    public function test_invoice_show_omits_missing_image_files_gracefully(): void
    {
        $this->tenant->update([
            'stamp_image' => 'tenant-stamps/missing.png',
            'signature_image' => 'tenant-signatures/missing.png',
        ]);
        app(TenantContext::class)->set($this->tenant->fresh());

        $invoice = $this->makeInvoice('composition');

        $this->actingAs($this->owner)
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertDontSee('Company stamp')
            ->assertDontSee('Authorised signature');
    }
}
