<?php

namespace App\Http\Controllers;

use App\Services\Pdf\PdfRenderer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FreeInvoiceGeneratorController extends Controller
{
    private const TEMPLATES = [
        'classic' => 'tools.invoice-generator.templates.classic',
        'modern' => 'tools.invoice-generator.templates.modern',
        'minimal' => 'tools.invoice-generator.templates.minimal',
        'compact' => 'tools.invoice-generator.templates.compact',
        'bold' => 'tools.invoice-generator.templates.bold',
    ];

    public function show(): View
    {
        return view('tools.invoice-generator.index', [
            'templates' => array_keys(self::TEMPLATES),
            'defaults' => $this->defaults(),
        ]);
    }

    public function preview(Request $request): View
    {
        $data = $this->validatedData($request);

        return view(self::TEMPLATES[$data['template']], $data);
    }

    public function generate(Request $request, PdfRenderer $renderer): Response
    {
        if (! PdfRenderer::available()) {
            return response('PDF generation is not available on this server.', 503);
        }

        $data = $this->validatedData($request);
        $template = self::TEMPLATES[$data['template']];
        $html = view($template, $data)->render();
        $binary = $renderer->render($html);

        $fileName = preg_replace('/[^A-Za-z0-9._-]+/', '-', $data['invoice_number']).'.pdf';

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$fileName.'"',
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        $validated = $request->validate([
            'template' => ['required', 'string', Rule::in(array_keys(self::TEMPLATES))],
            'currency' => ['nullable', 'string', 'max:8'],
            'invoice_number' => ['nullable', 'string', 'max:60'],
            'issue_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'seller_name' => ['required', 'string', 'max:120'],
            'seller_email' => ['nullable', 'email', 'max:120'],
            'seller_phone' => ['nullable', 'string', 'max:40'],
            'seller_address' => ['nullable', 'string', 'max:500'],
            'seller_gstin' => ['nullable', 'string', 'max:30'],
            'client_name' => ['required', 'string', 'max:120'],
            'client_email' => ['nullable', 'email', 'max:120'],
            'client_phone' => ['nullable', 'string', 'max:40'],
            'client_address' => ['nullable', 'string', 'max:500'],
            'client_gstin' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'tax_label' => ['nullable', 'string', 'max:30'],
            'tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:1024'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.description' => ['required', 'string', 'max:200'],
            'items.*.qty' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'items.*.rate' => ['required', 'numeric', 'min:0', 'max:999999999'],
        ]);

        $currency = trim((string) ($validated['currency'] ?? ''));
        if ($currency === '') {
            $currency = '₹';
        }
        $taxPercent = (float) ($validated['tax_percent'] ?? 0);
        $discount = (float) ($validated['discount'] ?? 0);
        $taxLabel = trim((string) ($validated['tax_label'] ?? 'Tax'));
        if ($taxLabel === '') {
            $taxLabel = 'Tax';
        }

        $items = [];
        $subtotal = 0.0;
        foreach ($validated['items'] as $item) {
            $qty = (float) $item['qty'];
            $rate = (float) $item['rate'];
            $amount = round($qty * $rate, 2);
            $subtotal += $amount;
            $items[] = [
                'description' => $item['description'],
                'qty' => $this->fmtQty($qty),
                'rate' => $rate,
                'amount' => $amount,
            ];
        }

        $subtotal = round($subtotal, 2);
        $discount = min(max($discount, 0), $subtotal);
        $taxable = round($subtotal - $discount, 2);
        $tax = round($taxable * ($taxPercent / 100), 2);
        $total = round($taxable + $tax, 2);

        $logoDataUri = null;
        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $mime = $file->getMimeType() ?: 'image/png';
            $logoDataUri = 'data:'.$mime.';base64,'.base64_encode((string) $file->get());
        }

        return [
            'template' => $validated['template'],
            'currency' => $currency,
            'invoice_number' => ($validated['invoice_number'] ?? '') ?: 'INV-001',
            'issue_date' => ($validated['issue_date'] ?? '') ?: now()->format('Y-m-d'),
            'due_date' => $validated['due_date'] ?? '',
            'seller' => [
                'name' => $validated['seller_name'],
                'email' => $validated['seller_email'] ?? '',
                'phone' => $validated['seller_phone'] ?? '',
                'address' => $validated['seller_address'] ?? '',
                'gstin' => $validated['seller_gstin'] ?? '',
            ],
            'client' => [
                'name' => $validated['client_name'],
                'email' => $validated['client_email'] ?? '',
                'phone' => $validated['client_phone'] ?? '',
                'address' => $validated['client_address'] ?? '',
                'gstin' => $validated['client_gstin'] ?? '',
            ],
            'notes' => $validated['notes'] ?? '',
            'tax_label' => $taxLabel,
            'tax_percent' => $taxPercent,
            'items' => $items,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'taxable' => $taxable,
            'tax' => $tax,
            'total' => $total,
            'logo_data_uri' => $logoDataUri,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function defaults(): array
    {
        return [
            'template' => 'modern',
            'currency' => '₹',
            'invoice_number' => 'INV-2026-001',
            'issue_date' => now()->format('Y-m-d'),
            'due_date' => now()->addDays(14)->format('Y-m-d'),
            'tax_label' => 'GST',
            'tax_percent' => '18',
            'discount' => '0',
            'seller_name' => 'Appixen Studio',
            'seller_email' => 'hello@appixen.com',
            'seller_phone' => '+91 98765 43210',
            'seller_address' => "2nd Floor, MG Road\nPune, Maharashtra 411001",
            'seller_gstin' => '27AABCU9603R1ZM',
            'client_name' => 'Acme Enterprises',
            'client_email' => 'accounts@acme.example',
            'client_phone' => '+91 91234 56789',
            'client_address' => "Plot 12, Business Park\nMumbai, Maharashtra 400001",
            'client_gstin' => '27AAECA1234F1Z5',
            'notes' => "Payment due within 14 days.\nBank: HDFC Bank · A/C 1234567890 · IFSC HDFC0001234\nThank you for your business!",
            'items' => [
                ['description' => 'Website design & development', 'qty' => '1', 'rate' => '25000'],
                ['description' => 'Hosting & maintenance (3 months)', 'qty' => '3', 'rate' => '2000'],
                ['description' => 'Domain registration (.com)', 'qty' => '1', 'rate' => '999'],
            ],
        ];
    }

    private function fmtQty(float $qty): string
    {
        $s = number_format($qty, 2, '.', '');
        $s = rtrim(rtrim($s, '0'), '.');

        return $s === '' ? '0' : $s;
    }
}
