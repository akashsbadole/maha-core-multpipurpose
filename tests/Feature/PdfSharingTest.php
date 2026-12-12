<?php

namespace Tests\Feature;

use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\Pdf\PdfRenderer;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PdfSharingTest extends TestCase
{
    use RefreshDatabase;

    private function setup_shop(string $name = 'Shop'): array
    {
        $tenant = Tenant::create(['name' => $name, 'slug' => strtolower($name), 'business_type' => 'retail']);
        $user = User::create(['tenant_id' => $tenant->id, 'name' => 'Owner', 'phone' => $name === 'Shop' ? '919876543210' : '919876543299', 'role' => 'owner', 'password' => 'secret-pass-1']);
        app(TenantContext::class)->set($tenant);
        $party = Party::create(['name' => 'पाटील', 'phone' => '9822012345']);
        $invoice = app(InvoiceService::class)->create($party, [
            'issue_date' => today()->toDateString(),
            'lines' => [['description' => 'तांदूळ', 'qty' => '2', 'rate' => '1250', 'gst_rate' => '5']],
        ]);
        app(TenantContext::class)->forget();

        return [$user, $party, $invoice];
    }

    public function test_unsigned_or_tampered_public_links_are_forbidden(): void
    {
        [, , $invoice] = $this->setup_shop();

        $this->get(route('share.invoice', $invoice->id))->assertForbidden();

        $signed = URL::temporarySignedRoute('share.invoice', now()->addDay(), ['invoice' => $invoice->id]);
        $this->get(str_replace('/invoice/' . $invoice->id, '/invoice/' . ($invoice->id + 1), $signed))->assertForbidden();

        $expired = URL::temporarySignedRoute('share.invoice', now()->subMinute(), ['invoice' => $invoice->id]);
        $this->get($expired)->assertForbidden();
    }

    public function test_signed_link_serves_a_pdf_without_login(): void
    {
        if (! PdfRenderer::available()) {
            $this->markTestSkipped('mpdf/mpdf is not installed.');
        }

        [, $party, $invoice] = $this->setup_shop();

        $r = $this->get(URL::temporarySignedRoute('share.invoice', now()->addDay(), ['invoice' => $invoice->id]));
        $r->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $r->getContent());

        $s = $this->get(URL::temporarySignedRoute('share.statement', now()->addDay(), ['party' => $party->id]));
        $s->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_staff_cannot_open_another_tenants_pdf(): void
    {
        [$owner] = $this->setup_shop('Shop');
        [, , $foreignInvoice] = $this->setup_shop('Other');

        $this->actingAs($owner)->get(route('invoices.pdf', $foreignInvoice->id))->assertNotFound();
        $this->actingAs($owner)->post(route('invoices.share', $foreignInvoice->id))->assertNotFound();
    }

    public function test_share_redirects_to_whatsapp_with_a_signed_link(): void
    {
        if (! PdfRenderer::available()) {
            $this->markTestSkipped('mpdf/mpdf is not installed.');
        }

        [$owner, , $invoice] = $this->setup_shop();

        $r = $this->actingAs($owner)->post(route('invoices.share', $invoice->id));
        $r->assertRedirect();
        $target = $r->headers->get('Location');
        $this->assertStringStartsWith('https://wa.me/919822012345?text=', $target);
        $this->assertStringContainsString(rawurlencode('signature='), $target);
    }
}
