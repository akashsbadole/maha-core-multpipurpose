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
        body { font-family: mukta, DejaVu Sans, sans-serif; font-size: 10pt; color: #111827; }
        @page { margin: 14mm 14mm 16mm 14mm; }
        table { width: 100%; border-collapse: collapse; }
        .muted { color: #6b7280; font-size: 9pt; }
        .r { text-align: right; }
        .rule { border-top: 1px solid #111827; margin: 14px 0; }
        .rule-light { border-top: 1px solid #e5e7eb; margin: 10px 0; }
        .doc-title { font-size: 24pt; font-weight: 700; margin: 0; letter-spacing: -.01em; }
        .inv-no { font-size: 10pt; color: #6b7280; margin-top: 4px; }
        .label { font-size: 8pt; font-weight: 700; color: #6b7280; text-transform: uppercase; letter-spacing: .08em; margin: 0 0 4px 0; }
        .name { font-size: 10pt; font-weight: 700; margin: 0 0 2px 0; }
        .items th { font-size: 8pt; font-weight: 700; color: #6b7280; text-transform: uppercase; letter-spacing: .06em; padding: 8px 6px; text-align: left; border-bottom: 1px solid #111827; }
        .items td { padding: 9px 6px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
        .items th.r, .items td.r { text-align: right; }
        .totals td { padding: 4px 6px; }
        .totals .k { color: #6b7280; }
        .totals .grand td { border-top: 1px solid #111827; font-size: 12pt; font-weight: 700; padding-top: 10px; }
        .notes-title { font-size: 8pt; font-weight: 700; color: #6b7280; text-transform: uppercase; letter-spacing: .08em; margin: 0 0 4px 0; }
        .notes { font-size: 9pt; color: #4b5563; white-space: pre-line; margin: 0; }
        .credit { margin-top: 22px; padding-top: 10px; border-top: 1px solid #e5e7eb; font-size: 8pt; color: #6b7280; text-align: center; }
        .logo { max-height: 48px; max-width: 140px; margin-bottom: 8px; display: block; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td style="width:60%; vertical-align:top;">
                @if (!empty($logo_data_uri))
                    <img class="logo" src="{{ $logo_data_uri }}" alt="Logo">
                @endif
                <p class="doc-title">Invoice</p>
                <div class="inv-no"># {{ $e($invoice_number) }}</div>
            </td>
            <td style="width:40%; vertical-align:top; text-align:right;">
                <div class="name">{{ $e($seller['name']) }}</div>
                @if (filled($seller['address']))<div class="muted" style="white-space:pre-line;">{{ $e($seller['address']) }}</div>@endif
                @if (filled($seller['phone']))<div class="muted">{{ $e($seller['phone']) }}</div>@endif
                @if (filled($seller['email']))<div class="muted">{{ $e($seller['email']) }}</div>@endif
                @if (filled($seller['gstin']))<div class="muted">GSTIN: {{ $e($seller['gstin']) }}</div>@endif
            </td>
        </tr>
    </table>

    <div class="rule"></div>

    <table>
        <tr>
            <td style="width:40%; vertical-align:top;">
                <p class="label">Billed to</p>
                <p class="name">{{ $e($client['name']) }}</p>
                @if (filled($client['address']))<div class="muted" style="white-space:pre-line;">{{ $e($client['address']) }}</div>@endif
                @if (filled($client['phone']))<div class="muted">{{ $e($client['phone']) }}</div>@endif
                @if (filled($client['email']))<div class="muted">{{ $e($client['email']) }}</div>@endif
                @if (filled($client['gstin']))<div class="muted">GSTIN: {{ $e($client['gstin']) }}</div>@endif
            </td>
            <td style="width:30%; vertical-align:top;">
                <p class="label">Issue date</p>
                <p class="name">{{ $e($issue_date) }}</p>
            </td>
            <td style="width:30%; vertical-align:top; text-align:right;">
                <p class="label">Due date</p>
                <p class="name">{{ filled($due_date) ? $e($due_date) : '—' }}</p>
            </td>
        </tr>
    </table>

    <div style="margin-top:18px;">
        <table class="items">
            <thead>
                <tr>
                    <th style="width:52%;">Description</th>
                    <th class="r" style="width:12%;">Qty</th>
                    <th class="r" style="width:18%;">Rate</th>
                    <th class="r" style="width:18%;">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $item)
                    <tr>
                        <td>{{ $e($item['description']) }}</td>
                        <td class="r">{{ $e($item['qty']) }}</td>
                        <td class="r">{{ $fmt($item['rate']) }}</td>
                        <td class="r">{{ $fmt($item['amount']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <table style="margin-top:14px;">
        <tr>
            <td style="width:55%; vertical-align:top; padding-right:20px;">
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
