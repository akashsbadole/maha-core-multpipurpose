@php
    $fmt = fn ($n) => $currency . number_format((float) $n, 2);
    $e = fn ($v) => e((string) ($v ?? ''));
    $hasTax = (float) $tax_percent > 0;
    $hasDiscount = (float) $discount > 0;
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, mukta, sans-serif; font-size: 9pt; color: #111827; }
        @page { margin: 10mm; }
        table { width: 100%; border-collapse: collapse; }
        .muted { color: #6b7280; font-size: 8pt; }
        .r { text-align: right; }
        .head { border-bottom: 2px solid #111827; padding-bottom: 8px; margin-bottom: 10px; }
        .brand { font-size: 14pt; font-weight: 700; margin: 0; }
        .doc { font-size: 14pt; font-weight: 700; margin: 0; text-align: right; }
        .meta { font-size: 8pt; color: #374151; margin-top: 2px; text-align: right; }
        .box-title { font-size: 7pt; font-weight: 700; color: #6b7280; text-transform: uppercase; letter-spacing: .08em; margin: 0 0 3px 0; }
        .name { font-size: 9.5pt; font-weight: 700; margin: 0 0 2px 0; }
        .items th { font-size: 7pt; font-weight: 700; color: #374151; text-transform: uppercase; letter-spacing: .05em; padding: 5px 4px; text-align: left; border-bottom: 1px solid #111827; border-top: 1px solid #111827; background: #f9fafb; }
        .items td { padding: 5px 4px; border-bottom: 1px solid #e5e7eb; vertical-align: top; font-size: 8.5pt; }
        .items th.r, .items td.r { text-align: right; }
        .totals td { padding: 3px 4px; font-size: 8.5pt; }
        .totals .k { color: #4b5563; }
        .totals .grand td { border-top: 1px solid #111827; font-weight: 700; font-size: 10pt; padding-top: 6px; }
        .notes-title { font-size: 7pt; font-weight: 700; color: #6b7280; text-transform: uppercase; letter-spacing: .08em; margin: 0 0 3px 0; }
        .notes { font-size: 8pt; color: #4b5563; white-space: pre-line; margin: 0; }
        .credit { margin-top: 14px; padding-top: 6px; border-top: 1px solid #d1d5db; font-size: 7.5pt; color: #6b7280; text-align: center; }
        .logo { max-height: 40px; max-width: 120px; margin-bottom: 4px; display: block; }
    </style>
</head>
<body>
    <div class="head">
        <table>
            <tr>
                <td style="width:60%; vertical-align:top;">
                    @if (!empty($logo_data_uri))
                        <img class="logo" src="{{ $logo_data_uri }}" alt="Logo">
                    @endif
                    <p class="brand">{{ $e($seller['name']) }}</p>
                    @if (filled($seller['address']))<div class="muted" style="white-space:pre-line;">{{ $e($seller['address']) }}</div>@endif
                    <div class="muted">{{ $e(collect([$seller['phone'] ?? '', $seller['email'] ?? ''])->filter(fn($v)=>filled($v))->implode(' · ')) }}</div>
                    @if (filled($seller['gstin']))<div class="muted">GSTIN: {{ $e($seller['gstin']) }}</div>@endif
                </td>
                <td style="width:40%; vertical-align:top;">
                    <p class="doc">INVOICE</p>
                    <div class="meta"><strong>#{{ $e($invoice_number) }}</strong></div>
                    <div class="meta">Issue: {{ $e($issue_date) }}</div>
                    @if (filled($due_date))<div class="meta">Due: {{ $e($due_date) }}</div>@endif
                </td>
            </tr>
        </table>
    </div>

    <table style="margin-bottom: 10px;">
        <tr>
            <td style="width:55%; vertical-align:top; padding-right:10px;">
                <p class="box-title">Bill To</p>
                <p class="name">{{ $e($client['name']) }}</p>
                @if (filled($client['address']))<div class="muted" style="white-space:pre-line;">{{ $e($client['address']) }}</div>@endif
                <div class="muted">{{ $e(collect([$client['phone'] ?? '', $client['email'] ?? ''])->filter(fn($v)=>filled($v))->implode(' · ')) }}</div>
                @if (filled($client['gstin']))<div class="muted">GSTIN: {{ $e($client['gstin']) }}</div>@endif
            </td>
            <td style="width:45%; vertical-align:top;"></td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width:5%;">#</th>
                <th style="width:47%;">Description</th>
                <th class="r" style="width:12%;">Qty</th>
                <th class="r" style="width:18%;">Rate</th>
                <th class="r" style="width:18%;">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $i => $item)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $e($item['description']) }}</td>
                    <td class="r">{{ $e($item['qty']) }}</td>
                    <td class="r">{{ $fmt($item['rate']) }}</td>
                    <td class="r">{{ $fmt($item['amount']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table style="margin-top: 10px;">
        <tr>
            <td style="width:55%; vertical-align:top; padding-right:12px;">
                @if (filled($notes))
                    <p class="notes-title">Notes</p>
                    <p class="notes">{{ $e($notes) }}</p>
                @endif
            </td>
            <td style="width:45%; vertical-align:top;">
                <table class="totals">
                    <tr><td class="k">Subtotal</td><td class="r">{{ $fmt($subtotal) }}</td></tr>
                    @if ($hasDiscount)
                        <tr><td class="k">Discount</td><td class="r">- {{ $fmt($discount) }}</td></tr>
                    @endif
                    @if ($hasTax)
                        <tr><td class="k">{{ $e($tax_label ?? 'Tax') }} ({{ rtrim(rtrim(number_format((float) $tax_percent, 2, '.', ''), '0'), '.') }}%)</td><td class="r">{{ $fmt($tax) }}</td></tr>
                    @endif
                    <tr class="grand"><td>Total</td><td class="r">{{ $fmt($total) }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="credit">appixen.com</div>
</body>
</html>
