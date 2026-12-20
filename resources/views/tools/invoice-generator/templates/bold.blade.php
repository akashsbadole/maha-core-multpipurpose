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
        table { width: 100%; border-collapse: collapse; }
        .muted { color: #6b7280; font-size: 9pt; }
        .r { text-align: right; }
        .hero { background: #0f172a; color: #fff; padding: 24px 28px; }
        .hero-accent { height: 5px; background: #14b8a6; }
        .brand { font-size: 20pt; font-weight: 700; margin: 0; color: #fff; }
        .brand-sub { font-size: 9pt; color: #cbd5e1; margin-top: 4px; white-space: pre-line; }
        .doc-title { font-size: 24pt; font-weight: 700; margin: 0; text-align: right; color: #fff; letter-spacing: .04em; }
        .meta-label { font-size: 7.5pt; color: #94a3b8; text-transform: uppercase; letter-spacing: .08em; }
        .meta-value { font-size: 10pt; color: #f8fafc; font-weight: 600; margin-bottom: 4px; }
        .content { padding: 22px 28px 18px 28px; }
        .panel { background: #f8fafc; border: 1px solid #e2e8f0; padding: 12px 14px; vertical-align: top; }
        .panel-title { font-size: 7.5pt; font-weight: 700; color: #0f766e; text-transform: uppercase; letter-spacing: .1em; margin: 0 0 6px 0; }
        .panel-name { font-size: 11pt; font-weight: 700; color: #0f172a; margin: 0 0 2px 0; }
        .items { margin-top: 18px; }
        .items th { background: #0f172a; color: #fff; font-size: 7.5pt; text-transform: uppercase; letter-spacing: .06em; padding: 9px 8px; text-align: left; }
        .items td { padding: 9px 8px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
        .items th.r, .items td.r { text-align: right; }
        .totals td { padding: 5px 8px; }
        .totals .label { color: #475467; }
        .totals .grand td { background: #0f172a; color: #fff; font-size: 12pt; font-weight: 700; padding: 10px 10px; }
        .notes-title { font-size: 7.5pt; font-weight: 700; color: #0f766e; text-transform: uppercase; letter-spacing: .08em; margin: 0 0 4px 0; }
        .notes { font-size: 9pt; color: #475467; white-space: pre-line; margin: 0; }
        .credit { margin: 16px 28px 0 28px; padding: 10px 0 18px 0; border-top: 1px solid #e5e7eb; font-size: 8pt; color: #64748b; text-align: center; }
        .logo { max-height: 54px; max-width: 160px; margin-bottom: 8px; display: block; }
    </style>
</head>
<body>
    <div class="hero">
        <table>
            <tr>
                <td style="width:58%; vertical-align:top;">
                    @if (!empty($logo_data_uri))
                        <img class="logo" src="{{ $logo_data_uri }}" alt="Logo">
                    @endif
                    <p class="brand">{{ $e($seller['name']) }}</p>
                    @if (filled($seller['address']))<div class="brand-sub">{{ $e($seller['address']) }}</div>@endif
                    @if (filled($seller['phone']) || filled($seller['email']))
                        <div class="brand-sub">{{ $e(collect([$seller['phone'] ?? '', $seller['email'] ?? ''])->filter(fn($v)=>filled($v))->implode(' · ')) }}</div>
                    @endif
                    @if (filled($seller['gstin']))<div class="brand-sub">GSTIN: {{ $e($seller['gstin']) }}</div>@endif
                </td>
                <td style="width:42%; vertical-align:top; text-align:right;">
                    <p class="doc-title">INVOICE</p>
                    <div style="margin-top:10px;">
                        <div class="meta-label">Invoice No</div>
                        <div class="meta-value">{{ $e($invoice_number) }}</div>
                        <div class="meta-label">Issue Date</div>
                        <div class="meta-value">{{ $e($issue_date) }}</div>
                        @if (filled($due_date))
                            <div class="meta-label">Due Date</div>
                            <div class="meta-value" style="margin-bottom:0;">{{ $e($due_date) }}</div>
                        @endif
                    </div>
                </td>
            </tr>
        </table>
    </div>
    <div class="hero-accent"></div>

    <div class="content">
        <table>
            <tr>
                <td class="panel" style="width:49%;">
                    <p class="panel-title">Bill From</p>
                    <p class="panel-name">{{ $e($seller['name']) }}</p>
                    @if (filled($seller['email']))<div class="muted">{{ $e($seller['email']) }}</div>@endif
                    @if (filled($seller['phone']))<div class="muted">{{ $e($seller['phone']) }}</div>@endif
                </td>
                <td style="width:2%;"></td>
                <td class="panel" style="width:49%;">
                    <p class="panel-title">Bill To</p>
                    <p class="panel-name">{{ $e($client['name']) }}</p>
                    @if (filled($client['address']))<div class="muted" style="white-space:pre-line;">{{ $e($client['address']) }}</div>@endif
                    @if (filled($client['phone']))<div class="muted">{{ $e($client['phone']) }}</div>@endif
                    @if (filled($client['email']))<div class="muted">{{ $e($client['email']) }}</div>@endif
                    @if (filled($client['gstin']))<div class="muted">GSTIN: {{ $e($client['gstin']) }}</div>@endif
                </td>
            </tr>
        </table>

        <table class="items">
            <thead>
                <tr>
                    <th style="width:6%;">#</th>
                    <th style="width:48%;">Description</th>
                    <th class="r" style="width:12%;">Qty</th>
                    <th class="r" style="width:17%;">Rate</th>
                    <th class="r" style="width:17%;">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $i => $item)
                    <tr>
                        <td style="color:#0f766e;font-weight:700;">{{ $i + 1 }}</td>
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
</body>
</html>
