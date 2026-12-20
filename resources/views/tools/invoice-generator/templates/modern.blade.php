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
        body { font-family: mukta, DejaVu Sans, sans-serif; font-size: 10pt; color: #1f2937; margin: 0; }
        @page { margin: 0; }
        .page { padding: 0; }
        .hero { background: #4f46e5; color: #ffffff; padding: 26px 28px 22px 28px; }
        .hero-title { font-size: 26pt; font-weight: 700; margin: 0; letter-spacing: .02em; }
        .hero-sub { font-size: 10pt; margin: 6px 0 0 0; color: #e0e7ff; }
        .hero-right { text-align: right; vertical-align: top; }
        .hero-label { font-size: 8pt; color: #c7d2fe; text-transform: uppercase; letter-spacing: .06em; }
        .hero-value { font-size: 11pt; font-weight: 700; color: #ffffff; margin-bottom: 4px; }
        .content { padding: 22px 28px 18px 28px; }
        table { width: 100%; border-collapse: collapse; }
        .muted { color: #667085; font-size: 9pt; }
        .r { text-align: right; }
        .box-title { font-size: 8pt; font-weight: 700; color: #4f46e5; text-transform: uppercase; letter-spacing: .08em; margin: 0 0 6px 0; }
        .box-name { font-size: 11pt; font-weight: 700; color: #111827; margin: 0 0 2px 0; }
        .items { margin-top: 18px; }
        .items th { background: #eef2ff; color: #3730a3; font-size: 8pt; text-transform: uppercase; letter-spacing: .04em; padding: 9px 8px; text-align: left; border-bottom: 2px solid #c7d2fe; }
        .items td { padding: 9px 8px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
        .items th.r, .items td.r { text-align: right; }
        .totals td { padding: 5px 8px; }
        .totals .label { color: #475467; }
        .totals .grand td { background: #4f46e5; color: #ffffff; font-size: 12pt; font-weight: 700; padding: 10px 10px; }
        .notes-title { font-size: 8pt; font-weight: 700; color: #4f46e5; text-transform: uppercase; letter-spacing: .06em; margin: 0 0 4px 0; }
        .notes { font-size: 9pt; color: #475467; white-space: pre-line; margin: 0; }
        .credit { margin: 18px 28px 0 28px; padding: 10px 0 18px 0; border-top: 1px solid #e5e7eb; font-size: 8pt; color: #667085; text-align: center; }
        .logo { max-height: 52px; max-width: 150px; margin-bottom: 8px; display: block; }
    </style>
</head>
<body>
<div class="page">
    <div class="hero">
        <table>
            <tr>
                <td style="width:60%; vertical-align:top;">
                    @if (!empty($logo_data_uri))
                        <img class="logo" src="{{ $logo_data_uri }}" alt="Logo">
                    @endif
                    <p class="hero-title">INVOICE</p>
                    <p class="hero-sub">{{ $e($seller['name']) }}</p>
                    @if (filled($seller['address']))<p class="hero-sub" style="white-space:pre-line;">{{ $e($seller['address']) }}</p>@endif
                    @if (filled($seller['phone']) || filled($seller['email']))
                        <p class="hero-sub">{{ $e(collect([$seller['phone'] ?? '', $seller['email'] ?? ''])->filter(fn($v)=>filled($v))->implode(' · ')) }}</p>
                    @endif
                    @if (filled($seller['gstin']))<p class="hero-sub">GSTIN: {{ $e($seller['gstin']) }}</p>@endif
                </td>
                <td class="hero-right" style="width:40%;">
                    <div class="hero-label">Invoice No</div>
                    <div class="hero-value">{{ $e($invoice_number) }}</div>
                    <div class="hero-label">Issue Date</div>
                    <div class="hero-value">{{ $e($issue_date) }}</div>
                    @if (filled($due_date))
                        <div class="hero-label">Due Date</div>
                        <div class="hero-value" style="margin-bottom:0;">{{ $e($due_date) }}</div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <div class="content">
        <table>
            <tr>
                <td style="width:50%; vertical-align:top; padding-right:16px;">
                    <p class="box-title">Bill To</p>
                    <p class="box-name">{{ $e($client['name']) }}</p>
                    @if (filled($client['address']))<div class="muted" style="white-space:pre-line;">{{ $e($client['address']) }}</div>@endif
                    @if (filled($client['phone']))<div class="muted">Phone: {{ $e($client['phone']) }}</div>@endif
                    @if (filled($client['email']))<div class="muted">Email: {{ $e($client['email']) }}</div>@endif
                    @if (filled($client['gstin']))<div class="muted">GSTIN: {{ $e($client['gstin']) }}</div>@endif
                </td>
                <td style="width:50%;"></td>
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
                        <td style="color:#6366f1;font-weight:700;">{{ $i + 1 }}</td>
                        <td>{{ $e($item['description']) }}</td>
                        <td class="r">{{ $e($item['qty']) }}</td>
                        <td class="r">{{ $fmt($item['rate']) }}</td>
                        <td class="r" style="font-weight:600;">{{ $fmt($item['amount']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table style="margin-top: 16px;">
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
                        <tr class="grand"><td>Total Due</td><td class="r">{{ $fmt($total) }}</td></tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>

    <div class="credit">appixen.com</div>
</div>
</body>
</html>
