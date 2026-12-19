<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\Pdf\PdfDocuments;
use App\Services\Pdf\PdfRenderer;
use App\Support\InvoiceThemeConfig;
use App\Support\Money;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InvoiceThemeTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $owner;

    private Party $party;

    private Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create([
            'name' => 'Sunshine Driving School',
            'slug' => 'sunshine-driving',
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
        $this->invoice = app(InvoiceService::class)->create($this->party, [
            'issue_date' => today()->toDateString(),
            'theme' => 'composition',
            'lines' => [
                ['description' => 'LMV (Light Motor Vehicle Training)', 'qty' => '1', 'rate' => '4000', 'gst_rate' => '0'],
            ],
        ]);
    }

    public function test_amount_in_words_converts_paise(): void
    {
        $this->assertSame('Four Thousand Rupees Only', Money::inWords(400000));
        $this->assertSame('Zero Rupees Only', Money::inWords(0));
        $this->assertSame('One Lakh Twenty Three Thousand Four Hundred and Fifty Six Rupees and Seventy Eight Paise Only', Money::inWords(12345678));
    }

    public function test_theme_config_defaults_are_returned(): void
    {
        $defaults = InvoiceThemeConfig::defaults('composition');
        $this->assertArrayHasKey('document_type', $defaults);
        $this->assertSame('Bill of Supply (GST Composition Scheme)', $defaults['document_type']);
        $this->assertSame('₹', $defaults['currency_symbol']);
        $this->assertSame('Total Value (No GST Charged Separately)', $defaults['total_value_label']);
    }

    public function test_theme_config_get_uses_tenant_override(): void
    {
        $this->assertSame('Bill of Supply (GST Composition Scheme)', InvoiceThemeConfig::get($this->tenant, 'composition', 'document_type'));

        $this->tenant->update(['invoice_theme_config' => [
            'composition' => ['document_type' => 'Custom Bill Type'],
        ]]);
        $this->tenant->refresh();

        $this->assertSame('Custom Bill Type', InvoiceThemeConfig::get($this->tenant, 'composition', 'document_type'));
        // non-overridden keys still fall back to default
        $this->assertSame('₹', InvoiceThemeConfig::get($this->tenant, 'composition', 'currency_symbol'));
    }

    public function test_composition_show_page_renders_default_labels(): void
    {
        $resp = $this->actingAs($this->owner)->get(route('invoices.show', $this->invoice));
        $resp->assertOk();
        $resp->assertSee('Bill of Supply (GST Composition Scheme)')
            ->assertSee('GSTIN:')
            ->assertSee('Composition Taxable Person, Not Eligible to Collect Tax on Supplies')
            ->assertSee('Billed To')
            ->assertSee('Minal Lengure')
            ->assertSee('Total Value (No GST Charged Separately)')
            ->assertSee('Amount in Words')
            ->assertSee('Four Thousand Rupees Only')
            ->assertSee('₹4,000.00');
    }

    public function test_composition_show_page_renders_tenant_overridden_label(): void
    {
        $this->tenant->update(['invoice_theme_config' => [
            'composition' => ['document_type' => 'Custom Bill Type'],
        ]]);

        $resp = $this->actingAs($this->owner)->get(route('invoices.show', $this->invoice));
        $resp->assertOk();
        $resp->assertSee('Custom Bill Type');
    }

    public function test_composition_pdf_renders(): void
    {
        if (! PdfRenderer::available()) {
            $this->markTestSkipped('mpdf/mpdf is not installed.');
        }

        $pdf = app(PdfDocuments::class)->invoice($this->invoice, $this->tenant, 'en');
        $this->assertStringStartsWith('%PDF', $pdf);
    }

    public function test_composition_pdf_renders_devanagari(): void
    {
        if (! PdfRenderer::available()) {
            $this->markTestSkipped('mpdf/mpdf is not installed.');
        }

        $hindiInvoice = app(InvoiceService::class)->create($this->party, [
            'issue_date' => today()->toDateString(),
            'theme' => 'composition',
            'lines' => [
                ['description' => 'हिंदी ट्रेनिंग सेवा', 'qty' => '1', 'rate' => '4000', 'gst_rate' => '0'],
            ],
        ]);

        $pdf = app(PdfDocuments::class)->invoice($hindiInvoice, $this->tenant, 'hi');
        $this->assertStringStartsWith('%PDF', $pdf);
    }

    public function test_composition_pdf_includes_logo_when_present(): void
    {
        if (! PdfRenderer::available()) {
            $this->markTestSkipped('mpdf/mpdf is not installed.');
        }

        // Upload a minimal PNG logo to the tenant.
        Storage::fake('public');
        $logo = UploadedFile::fake()->image('logo.png', 120, 120);
        $path = $logo->store('tenant-logos/'.$this->tenant->id, 'public');
        $this->tenant->update(['logo' => $path]);

        $pdf = app(PdfDocuments::class)->invoice($this->invoice, $this->tenant, 'en');
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertGreaterThan(1000, strlen($pdf));
    }
}
