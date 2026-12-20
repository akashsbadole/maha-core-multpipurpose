<?php

namespace App\Http\Controllers;

use App\Services\Pdf\PdfRenderer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class FreeInvoiceGeneratorController extends Controller
{
    private const TEMPLATES = [
        'classic' => 'tools.invoice-generator.templates.classic',
        'modern' => 'tools.invoice-generator.templates.modern',
        'minimal' => 'tools.invoice-generator.templates.minimal',
    ];

    public function show(): View
    {
        return view('tools.invoice-generator.index', [
            'templates' => array_keys(self::TEMPLATES),
            'defaults' => $this->defaults(),
        ]);
    }

    public function generate(Request $request, PdfRenderer $renderer): Response
    {
        if (! PdfRenderer::available()) {
            return response('PDF generation is not available on this server.', 503);
        }

        $validated = $request->validate([
            'template' => ['required', 'string', 'in:' . implode(',', array_keys(self::TEMPLATES))],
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
            'tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.description' => ['required', 'string', 'max:200'],
            'items.*.qty' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'items.*.rate' => ['required', 'numeric', 'min:0', 'max:999999999'],
        ]);

        $currency = $validated['currency'] ?: '₹';
        $taxPercent = (float) ($validated['tax_percent'] ?? 0);
        $discount = (float) ($validated['discount'] ?? 0);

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
        $discount = min($discount, $subtotal);
        $taxable = round($subtotal - $discount, 2);
        $tax = round($taxable * ($taxPercent / 100), 2);
        $total = round($taxable + $tax, 2);

        $data = [
            'template' => $validated['template'],
            'currency' => $currency,
            'invoice_number' => $validated['invoice_number'] ?: 'INV-001',
            'issue_date' => $validated['issue_date'] ?: now()->format('Y-m-d'),
            'due_date' => $validated['due_date'] ?: '',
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
            'tax_percent' => $taxPercent,
            'items' => $items,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'taxable' => $taxable,
            'tax' => $tax,
            'total' => $total,
        ];

        $template = self::TEMPLATES[$validated['template']];
        $html = view($template, $data)->render();
        $binary = $renderer->render($html);

        $fileName = preg_replace('/[^A-Za-z0-9._-]+/', '-', $data['invoice_number']) . '.pdf';

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $fileName . '"',
        ]);
    }

    private function defaults(): array
    {
        return [
            'template' => 'classic',
            'currency' => '₹',
            'invoice_number' => 'INV-001',
            'issue_date' => now()->format('Y-m-d'),
            'due_date' => now()->addDays(7)->format('Y-m-d'),
            'tax_percent' => '0',
            'discount' => '0',
        ];
    }

    private function fmtQty(float $qty): string
    {
        $s = number_format($qty, 2, '.', '');
        $s = rtrim(rtrim($s, '0'), '.');

        return $s === '' ? '0' : $s;
    }
}
