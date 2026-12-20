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
        body { font-family: mukta, DejaVu Sans, sans-serif; font-size: 10pt; color: #1f2937; }
        @page { margin: 12mm 12mm 14mm 12mm; }
        table { width: 100%; border-collapse: collapse; }
        .muted { color: #667085; font-size: 9pt; }
        .r { text-align: right; }
        .brand { font-size: 20pt; font-weight: 700; color: #111827; margin: 0; }
        .doc-title { font-size: 18pt; font-weight: 700; color: #111827; margin: 0; text-align: right; }
        .meta-label { color: #667085; font-size: 9pt; }
        .box-title { font-size: 8pt; font-weight: 700; color: #667085; text-transform: uppercase; letter-spacing: .06em; margin: 0 0 4px 0; }
        .box-name { font-size: 11pt; font-weight: 700; color: #111827; margin: 0 0 2px 0; }
        .items th { background: #1f2937; color: #fff; font-size: 8pt; text-transform: uppercase; letter-spacing: .04em; padding: 8px 8px; text-align: left; }
        .items td { padding: 8px 8px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
        .items th.r, .items td.r { text-align: right; }
        .totals td { padding: 5px 8px; }
        .totals .label { color: #475467; }
        .totals .grand td { border-top: 2px solid #111827; font-size: 12pt; font-weight: 700; color: #111827; padding-top: 8px; }
        .notes-title { font-size: 8pt; font-weight: 700; color: #667085; text-transform: uppercase; letter-spacing: .06em; margin: 0 0 4px 0; }
        .notes { font-size: 9pt; color: #475467; white-space: pre-line; margin: 0; }
        .credit { margin-top: 18px; padding-top: 10px; border-top: 1px solid #e5e7eb; font-size: 8pt; color: #667085; text-align: center; }
        .logo { max-height: 54px; max-width: 160px; margin-bottom: 6px; display: block; }
    </style>
</head>
<body>
    <table style="margin-bottom: 22px;">
        <tr>
            <td style="width:58%; vertical-align:top;">
                @if (!empty($logo_data_uri))
                    <img class="logo" src="{{ $logo_data_uri }}" alt="Logo">
                @endif
                <p class="brand">{{ $e($seller['name']) }}</p>
                @if (filled($seller['address']))<div class="muted" style="margin-top:4px; white-space:pre-line;">{{ $e($seller['address']) }}</div>@endif
                @if (filled($seller['phone']))<div class="muted">Phone: {{ $e($seller['phone']) }}</div>@endif
                @if (filled($seller['email']))<div class="muted">Email: {{ $e($seller['email']) }}</div>@endif
                @if (filled($seller['gstin']))<div class="muted">GSTIN: {{ $e($seller['gstin']) }}</div>@endif
            </td>
            <td style="width:42%; vertical-align:top; text-align:right;">
                <p class="doc-title">INVOICE</p>
                <div style="margin-top:8px;">
                    <div><span class="meta-label">Invoice No:</span> <strong>{{ $e($invoice_number) }}</strong></div>
                    <div><span class="meta-label">Issue Date:</span> {{ $e($issue_date) }}</div>
                    @if (filled($due_date))<div><span class="meta-label">Due Date:</span> {{ $e($due_date) }}</div>@endif
                </div>
            </td>
        </tr>
    </table>

    <table style="margin-bottom: 20px;">
        <tr>
            <td style="width:50%; vertical-align:top; padding-right:16px;">
                <p class="box-title">Bill To</p>
                <p class="box-name">{{ $e($client['name']) }}</p>
                @if (filled($client['address']))<div class="muted" style="white-space:pre-line;">{{ $e($client['address']) }}</div>@endif
                @if (filled($client['phone']))<div class="muted">Phone: {{ $e($client['phone']) }}</div>@endif
                @if (filled($client['email']))<div class="muted">Email: {{ $e($client['email']) }}</div>@endif
                @if (filled($client['gstin']))<div class="muted">GSTIN: {{ $e($client['gstin']) }}</div>@endif
            </td>
            <td style="width:50%; vertical-align:top;"></td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width:6%;">#</th>
                <th style="width:50%;">Description</th>
                <th class="r" style="width:12%;">Qty</th>
                <th class="r" style="width:16%;">Rate</th>
                <th class="r" style="width:16%;">Amount</th>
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

    <table style="margin-top: 14px;">
        <tr>
            <td style="width:55%; vertical-align:top; padding-right:20px;">
                @if (filled($notes))
                    <p class="notes-title">Notes / Terms</p>
                    <p class="notes">{{ $e($notes) }}</p>
                @endif
            </td>
            <td style="width:45%; vertical-align:top;">
                <table class="totals">
                    <tr><td class="label">Subtotal</td><td class="r">{{ $fmt($subtotal) }}</td></tr>
                    @if ($hasDiscount)
                        <tr><td class="label">Discount</td><td class="r">- {{ $fmt($discount) }}</td></tr>
                    @endif
                    @if ($hasTax)
                        <tr><td class="label">{{ $e($tax_label ?? 'Tax') }} ({{ rtrim(rtrim(number_format((float) $tax_percent, 2, '.', ''), '0'), '.') }}%)</td><td class="r">{{ $fmt($tax) }}</td></tr>
                    @endif
                    <tr class="grand"><td>Total</td><td class="r">{{ $fmt($total) }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="credit">appixen.com</div>
</body>
</html>
