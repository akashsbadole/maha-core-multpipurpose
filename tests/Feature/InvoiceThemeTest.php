<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CreditNoteService;
use App\Services\InvoiceService;
use App\Services\Pdf\PdfDocuments;
use App\Services\Pdf\PdfRenderer;
use App\Support\InvoiceCalculator;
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

    public function test_calculator_defaults_mrp_to_rate_and_unit_to_nos(): void
    {
        $result = InvoiceCalculator::calculate([
            ['description' => 'Item', 'qty' => '2', 'rate' => '500', 'gst_rate' => '18'],
        ]);

        $this->assertSame(50000, $result['lines'][0]['mrp_paise']);
        $this->assertSame('Nos', $result['lines'][0]['unit']);
    }

    public function test_calculator_uses_provided_mrp_and_unit(): void
    {
        $result = InvoiceCalculator::calculate([
            ['description' => 'Item', 'qty' => '2', 'rate' => '500', 'mrp_paise' => 60000, 'unit' => 'Hours', 'gst_rate' => '18'],
        ]);

        $this->assertSame(60000, $result['lines'][0]['mrp_paise']);
        $this->assertSame('Hours', $result['lines'][0]['unit']);
    }

    public function test_invoice_create_persists_mrp_and_unit(): void
    {
        $invoice = app(InvoiceService::class)->create($this->party, [
            'issue_date' => today()->toDateString(),
            'theme' => 'composition',
            'lines' => [
                ['description' => 'LMV Training', 'qty' => '1', 'unit' => 'Hours', 'rate' => '4000', 'mrp_paise' => 450000, 'gst_rate' => '0'],
            ],
        ]);

        $item = $invoice->items()->first();
        $this->assertNotNull($item);
        $this->assertSame(450000, (int) $item->mrp_paise);
        $this->assertSame('Hours', $item->unit);
    }

    public function test_invoice_create_defaults_mrp_and_unit(): void
    {
        $invoice = app(InvoiceService::class)->create($this->party, [
            'issue_date' => today()->toDateString(),
            'theme' => 'composition',
            'lines' => [
                ['description' => 'LMV Training', 'qty' => '1', 'rate' => '4000', 'gst_rate' => '0'],
            ],
        ]);

        $item = $invoice->items()->first();
        $this->assertSame(400000, (int) $item->mrp_paise);
        $this->assertSame('Nos', $item->unit);
    }

    public function test_invoice_update_preserves_mrp_and_unit(): void
    {
        $invoice = app(InvoiceService::class)->create($this->party, [
            'issue_date' => today()->toDateString(),
            'theme' => 'composition',
            'lines' => [
                ['description' => 'LMV Training', 'qty' => '1', 'unit' => 'Hours', 'rate' => '4000', 'mrp_paise' => 450000, 'gst_rate' => '0'],
            ],
        ]);

        app(InvoiceService::class)->update($invoice, [
            'lines' => [
                ['description' => 'LMV Training Updated', 'qty' => '2', 'unit' => 'Hours', 'rate' => '4000', 'mrp_paise' => 450000, 'gst_rate' => '0'],
            ],
        ]);

        $item = $invoice->fresh()->items()->first();
        $this->assertSame('LMV Training Updated', $item->description);
        $this->assertSame(450000, (int) $item->mrp_paise);
        $this->assertSame('Hours', $item->unit);
    }

    public function test_composition_show_page_renders_detailed_columns(): void
    {
        $invoice = app(InvoiceService::class)->create($this->party, [
            'issue_date' => today()->toDateString(),
            'theme' => 'composition',
            'lines' => [
                ['description' => 'LMV Training', 'qty' => '1', 'unit' => 'Hours', 'rate' => '4000', 'mrp_paise' => 450000, 'gst_rate' => '0'],
            ],
        ])->load(['creditNotes']);

        $resp = $this->actingAs($this->owner)->get(route('invoices.show', $invoice));
        $resp->assertOk();
        $resp->assertSee('Hours')
            ->assertSee('MRP')
            ->assertSee('Net Amount')
            ->assertSee('Unit Price')
            ->assertSee('Total Amount');
    }

    public function test_composition_show_page_renders_inline_credit_note_rows(): void
    {
        $invoice = app(InvoiceService::class)->create($this->party, [
            'issue_date' => today()->toDateString(),
            'theme' => 'composition',
            'lines' => [
                ['description' => 'LMV Training', 'qty' => '1', 'rate' => '4000', 'gst_rate' => '0'],
            ],
        ]);

        app(CreditNoteService::class)->issue($invoice, 1000, today()->toDateString(), 'Overcharged');

        $resp = $this->actingAs($this->owner)->get(route('invoices.show', $invoice));
        $resp->assertOk();
        $resp->assertSee('क्रेडिट नोट: CN/')
            ->assertSee('Overcharged')
            ->assertSee('-₹1,000.00');
    }
}
