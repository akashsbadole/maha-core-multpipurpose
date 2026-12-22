{{-- Driving school invoice theme — table-based layout for screen, print and PDF parity. --}}
@if (! ($pdf ?? false))
<style>
    @font-face {
        font-family: 'mukta';
        font-style: normal;
        font-weight: 400;
        font-display: swap;
        src: url('{{ asset('fonts/Mukta-Regular.ttf') }}') format('truetype');
    }
    @font-face {
        font-family: 'mukta';
        font-style: normal;
        font-weight: 700;
        font-display: swap;
        src: url('{{ asset('fonts/Mukta-Bold.ttf') }}') format('truetype');
    }
    @media print {
      .inv-driving { font-size: 8px; line-height: 11px; }
      .inv-driving .page { padding: 0; background: #fff; }
      .inv-driving .doc-wrap { border: 0; border-radius: 0; overflow: visible; }
      .inv-driving .top-bar-inner,
      .inv-driving .branding,
      .inv-driving .info-section,
      .inv-driving .table-section,
      .inv-driving .summary-wrap,
      .inv-driving .footer-section { padding-left: 4px; padding-right: 4px; }
      .inv-driving table.items th { padding: 3px 2px; font-size: 7px; line-height: 9px; white-space: normal; }
      .inv-driving table.items td { padding: 3px 2px; font-size: 7.5px; line-height: 10px; white-space: normal; }
      .inv-driving .brand-name { font-size: 14px; line-height: 18px; }
      .inv-driving .meta-label,
      .inv-driving .meta-value,
      .inv-driving .summary-totals td.label,
      .inv-driving .summary-totals td.value { font-size: 8px; line-height: 10px; }
    }
</style>
@endif
<style>
    @page { size: A4; margin: 6mm 6mm 8mm 6mm; }
    .inv-driving { font-family: mukta, 'Mukta', 'Noto Sans Devanagari', 'Plus Jakarta Sans', sans-serif; color: #1B1B1E; font-size: 12px; line-height: 18px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .inv-driving * { box-sizing: border-box; }
    .inv-driving table { width: 100%; border-collapse: collapse; }
    .inv-driving th,
    .inv-driving td { border: 0; padding: 0; background: transparent; text-align: left; vertical-align: top; white-space: normal; color: inherit; font-size: inherit; font-weight: inherit; letter-spacing: normal; text-transform: none; }
    .inv-driving tbody tr:hover { background: transparent; }

    .inv-driving .page { padding: 12px 10px; }
    .inv-driving .doc-wrap { background: #FBF8FC; border: 1px solid #C5C6CF; border-radius: 6px; overflow: hidden; }

    .inv-driving .top-bar { background: #1B2D4F; border-bottom: 1px solid #C5C6CF; }
    .inv-driving .top-bar-inner { background: #1B2D4F; color: #FFFFFF; padding: 6px 14px; vertical-align: middle; border-bottom: 1px solid #C5C6CF; }
    .inv-driving .doc-type { font-size: 13px; line-height: 18px; letter-spacing: 0.1px; font-weight: 700; text-transform: uppercase; }
    .inv-driving .doc-number { font-size: 13px; line-height: 18px; font-weight: 500; text-align: right; }

    .inv-driving .branding { padding: 0; }
    .inv-driving .brand-left { width: 58%; vertical-align: middle; padding: 12px 6px 12px 14px; }
    .inv-driving .brand-right { width: 42%; vertical-align: middle; padding: 12px 14px 12px 6px; text-align: right; }
    .inv-driving .brand-mark-cell { width: 76px; vertical-align: middle; }
    .inv-driving .brand-info-cell { vertical-align: middle; }
    .inv-driving .brand-mark { width: 64px; height: 64px; }
    .inv-driving .brand-mark svg { width: 64px; height: 64px; display: block; margin: 0 auto; }
    .inv-driving .brand-mark-img { display: block; width: 64px; height: 64px; border-radius: 6px; border: 1px solid #D97707; object-fit: cover; margin: 0 auto; background: #FFFFFF; }
    .inv-driving .brand-name { font-size: 24px; line-height: 32px; letter-spacing: -0.2px; font-weight: 700; color: #031839; margin: 0; }
    .inv-driving .brand-sub { font-size: 12px; line-height: 18px; font-weight: 400; color: #44474E; margin: 0; }
    .inv-driving .contact-line { font-size: 13px; line-height: 20px; font-weight: 400; color: #1B1B1E; margin: 0; text-align: right; }
    .inv-driving .contact-label { font-size: 12px; line-height: 14px; letter-spacing: 0.4px; font-weight: 600; color: #44474E; }
    .inv-driving .contact-value { font-size: 13px; line-height: 18px; font-weight: 500; }

    .inv-driving .meta-header { width: 50%; vertical-align: middle; background: #1B2D4F; color: #FFFFFF; padding: 6px 14px; }
    .inv-driving .meta-header-left { border-right: 1px solid #C5C6CF; }
    .inv-driving .meta-title { font-size: 13px; line-height: 18px; letter-spacing: 0.1px; font-weight: 700; color: #FFFFFF; margin: 0; text-transform: none; }
    .inv-driving .meta-body { width: 50%; vertical-align: top; padding: 9px 14px; border-bottom: 1px solid #C5C6CF; }
    .inv-driving .meta-body-left { border-right: 1px solid #C5C6CF; }
    .inv-driving .meta-row td { padding: 3px 0; vertical-align: top; }
    .inv-driving .meta-label { width: 31%; padding-right: 8px; font-size: 12px; line-height: 16px; letter-spacing: 0.4px; font-weight: 600; color: #44474E; }
    .inv-driving .meta-value { font-size: 13px; line-height: 18px; font-weight: 400; color: #1B1B1E; }
    .inv-driving .meta-value.mono { font-weight: 500; }
    .inv-driving .meta-value.title { font-size: 15px; line-height: 20px; font-weight: 600; }

    .inv-driving .table-section { border-bottom: 1px solid #C5C6CF; }
    .inv-driving table.items { width: 100%; border-collapse: collapse; text-align: left; }
    .inv-driving table.items th,
    .inv-driving table.items td { word-wrap: break-word; overflow-wrap: break-word; }
    .inv-driving table.items th { padding: 6px 6px; border-bottom: 1px solid #C5C6CF; background: #1B2D4F; color: #FFFFFF; font-size: 10px; line-height: 14px; letter-spacing: 0.3px; font-weight: 700; text-transform: uppercase; vertical-align: middle; }
    .inv-driving table.items td { padding: 7px 6px; border-bottom: 1px solid #C5C6CF; font-size: 11px; line-height: 15px; font-weight: 400; color: #1B1B1E; vertical-align: top; }
    .inv-driving table.items th.r,
    .inv-driving table.items td.r { text-align: right; }
    .inv-driving table.items tbody tr:nth-child(even) td { background: #F5F3F6; }
    .inv-driving table.items tbody tr.total-row td { background: #FFFFFF; font-weight: 600; }
    .inv-driving table.items td.item-desc { font-size: 11px; line-height: 15px; letter-spacing: 0.1px; font-weight: 600; }
    .inv-driving table.items td.total-label { font-size: 11px; line-height: 15px; font-weight: 600; }
    .inv-driving table.items td.total-amount { color: #031839; font-weight: 500; }

    .inv-driving .summary-wrap { padding: 8px 14px; border-bottom: 1px solid #C5C6CF; }
    .inv-driving .summary-spacer { width: 42%; }
    .inv-driving .summary-content { width: 58%; vertical-align: top; }
    .inv-driving .summary-totals td { padding: 3px 0; vertical-align: baseline; }
    .inv-driving .summary-totals td.label { text-align: right; padding-right: 16px; font-size: 12px; line-height: 17px; font-weight: 400; color: #44474E; }
    .inv-driving .summary-totals td.label.primary { font-size: 12px; line-height: 17px; letter-spacing: 0.1px; font-weight: 600; color: #031839; }
    .inv-driving .summary-totals td.value { text-align: right; font-size: 12px; line-height: 17px; font-weight: 500; color: #1B1B1E; white-space: nowrap; }
    .inv-driving .summary-totals td.value.primary { color: #031839; }
    .inv-driving .summary-totals tr.total-row td { border-top: 1px solid #C5C6CF; padding-top: 6px; }
    .inv-driving .summary-words td { padding-bottom: 5px; }

    .inv-driving .footer-col-terms,
    .inv-driving .footer-col-course,
    .inv-driving .footer-col-signatory { padding: 10px 12px; vertical-align: top; }
    .inv-driving .footer-col-terms { width: 42%; border-right: 1px solid #C5C6CF; }
    .inv-driving .footer-col-course { width: 26%; border-right: 1px solid #C5C6CF; }
    .inv-driving .footer-col-signatory { width: 32%; text-align: center; }
    .inv-driving .footer-title { font-size: 14px; line-height: 19px; font-weight: 600; color: #031839; margin: 0 0 8px 0; text-transform: none; }
    .inv-driving .terms-list { list-style: decimal; list-style-position: outside; margin: 0; padding: 0 0 0 18px; }
    .inv-driving .terms-list li { font-size: 12px; line-height: 17px; font-weight: 400; color: #44474E; margin: 0 0 4px 0; }
    .inv-driving .course-table td { padding: 3px 0; font-size: 12px; line-height: 17px; }
    .inv-driving .course-label { font-size: 12px; line-height: 16px; letter-spacing: 0.4px; font-weight: 600; color: #44474E; }
    .inv-driving .course-value { text-align: right; color: #1B1B1E; }
    .inv-driving .signatory-title { font-size: 13px; line-height: 18px; letter-spacing: 0.1px; font-weight: 600; color: #031839; margin: 0 0 10px 0; }
    .inv-driving .stamp { width: 84px; margin: 0 auto; }
    .inv-driving .stamp svg { display: block; width: 84px; height: 84px; margin: 0 auto; }
    .inv-driving .stamp-img { display: block; width: auto; height: auto; max-width: 78px; max-height: 78px; margin: 0 auto; }
    .inv-driving .signature-image { margin: 6px auto 0 auto; text-align: center; }
    .inv-driving .signature-image img { display: inline-block; width: auto; height: auto; max-width: 118px; max-height: 48px; }
    .inv-driving .signatory-rule { width: 100%; border-collapse: collapse; margin: 14px 0 8px 0; }
    .inv-driving .signatory-rule td { border-bottom: 1px solid #C5C6CF; height: 1px; line-height: 1px; font-size: 1px; padding: 0; }
    .inv-driving .signatory-label { font-size: 12px; line-height: 16px; letter-spacing: 0.4px; font-weight: 600; color: #44474E; margin: 0; }
    .inv-driving .footer-branding { width: 100%; border-collapse: collapse; }
    .inv-driving .footer-branding td { padding: 8px 14px; border-top: 1px solid #C5C6CF; text-align: center; }
    .inv-driving .powered-by { font-size: 11px; line-height: 15px; letter-spacing: 0.2px; font-weight: 500; color: #44474E; margin: 0; text-align: center; }
    .inv-driving .powered-by a { color: #44474E; text-decoration: none; }
    @media print {
      .inv-driving { font-size: 8px; line-height: 11px; }
      .inv-driving .page { padding: 0; background: #fff; }
      .inv-driving .doc-wrap { border: 0; border-radius: 0; overflow: visible; }
      .inv-driving .top-bar-inner,
      .inv-driving .branding,
      .inv-driving .info-section,
      .inv-driving .table-section,
      .inv-driving .summary-wrap,
      .inv-driving .footer-section { padding-left: 4px; padding-right: 4px; }
      .inv-driving table.items th { padding: 3px 2px; font-size: 7px; line-height: 9px; white-space: normal; }
      .inv-driving table.items td { padding: 3px 2px; font-size: 7.5px; line-height: 10px; white-space: normal; }
      .inv-driving .brand-name { font-size: 14px; line-height: 18px; }
      .inv-driving .meta-label,
      .inv-driving .meta-value,
      .inv-driving .summary-totals td.label,
      .inv-driving .summary-totals td.value { font-size: 8px; line-height: 10px; }
    }
</style>

@php
    $hasLogo = filled($tenant->logo ?? null);
    $logoSrc = null;
    if ($hasLogo) {
        if (($pdf ?? false) && filled($logoPath ?? null) && is_file($logoPath)) {
            $logoSrc = $logoPath;
        } elseif (\Illuminate\Support\Facades\Storage::disk('public')->exists($tenant->logo)) {
            $logoSrc = ($pdf ?? false)
                ? 'data:'.\Illuminate\Support\Facades\Storage::disk('public')->mimeType($tenant->logo).';base64,'.base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($tenant->logo))
                : \Illuminate\Support\Facades\Storage::url($tenant->logo);
        } else {
            $logoSrc = \Illuminate\Support\Facades\Storage::url($tenant->logo);
        }
    }
    $stampSrc = \App\Support\InvoiceAssets::imageSrc($tenant->stamp_image ?? null, $pdf ?? false);
    $signatureSrc = \App\Support\InvoiceAssets::imageSrc($tenant->signature_image ?? null, $pdf ?? false);
@endphp

<div class="inv-driving">
    <div class="page">
        <div class="doc-wrap">
            <!-- Document Top Bar -->
            <table class="top-bar"><tr>
                <td class="top-bar-inner doc-type">{{ $invoice->documentTypeLabel() === 'Invoice' ? 'Tax Invoice / Fee Receipt' : $invoice->documentTypeLabel() }}</td>
                <td class="top-bar-inner doc-number">{{ $invoice->number }}</td>
            </tr></table>

            <!-- School Branding & Address -->
            <table class="branding"><tr>
                <td class="brand-left">
                    <table><tr>
                        <td class="brand-mark-cell">
                            @if ($hasLogo)
                                <img src="{{ $logoSrc }}" class="brand-mark-img" alt="Logo" width="64" height="64" style="display:block;width:64px;height:64px;border-radius:6px;border:1px solid #D97707;object-fit:cover;margin:0 auto;background:#FFFFFF;">
                            @else
                                <div class="brand-mark" aria-hidden="true">
                                    <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <rect x="0.75" y="0.75" width="62.5" height="62.5" rx="6" fill="#FFEDE3" stroke="#D97707" stroke-width="1.5"></rect>
                                        <circle cx="32" cy="28" r="14" stroke="#D97707" stroke-width="3"></circle>
                                        <path d="M12 44C20 36 44 36 52 44" stroke="#031839" stroke-width="3.5" stroke-linecap="round"></path>
                                        <path d="M32 14V28M18 28H46" stroke="#031839" stroke-width="2.5" stroke-linecap="round"></path>
                                        <circle cx="32" cy="28" r="4" fill="#031839"></circle>
                                    </svg>
                                </div>
                            @endif
                        </td>
                        <td class="brand-info-cell">
                            <h1 class="brand-name">{{ $invoice->supplier_name ?? $tenant->name }}</h1>
                            @if (filled($labels['business_subtitle'] ?? ''))
                            <p class="brand-sub">{{ $labels['business_subtitle'] }}</p>
                            @endif
                        </td>
                    </tr></table>
                </td>
                <td class="brand-right">
                    <p class="contact-line"><span class="contact-label">Address: </span><span class="contact-value">{{ $invoice->supplier_address ?? $tenant->address }}</span></p>
                    <p class="contact-line"><span class="contact-label">Phone: </span><span class="contact-value">{{ $invoice->supplier_phone ?? $tenant->phone }}</span></p>
                    <p class="contact-line"><span class="contact-label">E-Mail: </span><span class="contact-value">{{ $tenant->email ?? '—' }}</span></p>
                </td>
            </tr></table>

            <!-- Bill To & Invoice Metadata -->
            <table class="meta-section">
                <tr>
                    <td class="meta-header meta-header-left"><h2 class="meta-title">Bill To</h2></td>
                    <td class="meta-header"><h2 class="meta-title">Invoice Details</h2></td>
                </tr>
                <tr>
                    <td class="meta-body meta-body-left">
                        <table class="meta-rows">
                            <tr class="meta-row">
                                <td class="meta-label">Name</td>
                                <td class="meta-value title">{{ $invoice->recipient_name ?? $invoice->party->name }}</td>
                            </tr>
                            <tr class="meta-row">
                                <td class="meta-label">Phone</td>
                                <td class="meta-value mono">{{ $invoice->recipient_phone ?? $invoice->party->phone }}</td>
                            </tr>
                            <tr class="meta-row">
                                <td class="meta-label">Address</td>
                                <td class="meta-value">{{ $invoice->recipient_address ?? $invoice->party->address }}</td>
                            </tr>
                            <tr class="meta-row">
                                <td class="meta-label">State</td>
                                <td class="meta-value">{{ \App\Support\IndianStates::all()[$invoice->party->state_code ?? ''] ?? '—' }}</td>
                            </tr>
                        </table>
                    </td>
                    <td class="meta-body">
                        <table class="meta-rows">
                            <tr class="meta-row">
                                <td class="meta-label">Document No.</td>
                                <td class="meta-value mono">{{ $invoice->number }}</td>
                            </tr>
                            <tr class="meta-row">
                                <td class="meta-label">Invoice Date</td>
                                <td class="meta-value mono">{{ $invoice->issue_date->format('d/m/Y') }}</td>
                            </tr>
                            @if ($invoice->due_date)
                            <tr class="meta-row">
                                <td class="meta-label">Due Date</td>
                                <td class="meta-value mono">{{ $invoice->due_date->format('d/m/Y') }}</td>
                            </tr>
                            @endif
                            <tr class="meta-row">
                                <td class="meta-label">Place of Supply</td>
                                <td class="meta-value">{{ \App\Support\IndianStates::all()[$invoice->place_of_supply_code] ?? '—' }} ({{ $invoice->place_of_supply_code ?? '—' }})</td>
                            </tr>
                            <tr class="meta-row">
                                <td class="meta-label">Supply Type</td>
                                <td class="meta-value">{{ ucfirst($invoice->supply_type ?? 'intra_state') }} {{ $invoice->reverse_charge ? '· Reverse Charge' : '' }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

            <!-- Line Items Table -->
            <table class="table-section"><tr><td>
                <table class="items" aria-label="{{ __('messages.invoice_line_items') }}">
                    <thead>
                        <tr>
                            <th scope="col" style="width:4%">#</th>
                            <th scope="col">{{ __('messages.item_description') }}</th>
                            <th scope="col">{{ __('messages.hsn_sac') }}</th>
                            <th scope="col" class="r">{{ __('messages.qty') }}</th>
                            <th scope="col" class="r">{{ __('messages.unit') }}</th>
                            <th scope="col" class="r">{{ __('messages.mrp') }}</th>
                            <th scope="col" class="r">{{ __('messages.rate') }}</th>
                            <th scope="col" class="r">{{ __('messages.gst_percent') }}</th>
                            @if (($invoice->supply_type ?? 'intra_state') === 'inter_state')
                            <th scope="col" class="r">{{ __('messages.igst') }}</th>
                            @else
                            <th scope="col" class="r">{{ __('messages.cgst') }}</th>
                            <th scope="col" class="r">{{ __('messages.sgst') }}</th>
                            @endif
                            <th scope="col" class="r">{{ __('messages.net_amount') }}</th>
                            <th scope="col" class="r">{{ __('messages.unit_price') }}</th>
                            <th scope="col" class="r">{{ __('messages.total_amount') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $itemIndex = 0;
                        @endphp
                        @foreach ($invoice->items as $item)
                            @php $itemIndex++; @endphp
                            <tr>
                                <td class="r">{{ $itemIndex }}</td>
                                <td class="item-desc">{{ $item->description }}</td>
                                <td>{{ $item->hsn_sac_code ?? '—' }}</td>
                                <td class="r">{{ rtrim(rtrim((string) $item->qty, '0'), '.') }}</td>
                                <td class="r">{{ $item->unit ?? 'Nos' }}</td>
                                <td class="r">@inr1((int) ($item->mrp_paise ?? $item->rate_paise))</td>
                                <td class="r">@inr1($item->rate_paise)</td>
                                <td class="r">{{ rtrim(rtrim((string) $item->gst_rate, '0'), '.') }}%</td>
                                @if (($invoice->supply_type ?? 'intra_state') === 'inter_state')
                                <td class="r">@inr1($item->igst_paise)</td>
                                @else
                                <td class="r">@inr1($item->cgst_paise)</td>
                                <td class="r">@inr1($item->sgst_paise)</td>
                                @endif
                                <td class="r">@inr1($item->amount_paise)</td>
                                <td class="r">@inr1($item->rate_paise)</td>
                                <td class="r">@inr1($item->amount_paise + $item->tax_paise)</td>
                            </tr>
                        @endforeach
                        @if ($invoice->creditNotes->isNotEmpty())
                            @foreach ($invoice->creditNotes as $note)
                                <tr>
                                    <td class="r"></td>
                                    <td class="item-desc">{{ __('messages.credit_note_row', ['number' => $note->number, 'reason' => $note->reason ?? ''] ) }}</td>
                                    <td></td>
                                    <td class="r"></td>
                                    <td class="r"></td>
                                    <td class="r"></td>
                                    <td class="r"></td>
                                    <td class="r"></td>
                                    @if (($invoice->supply_type ?? 'intra_state') === 'inter_state')
                                    <td class="r"></td>
                                    @else
                                    <td class="r"></td>
                                    <td class="r"></td>
                                    @endif
                                    <td class="r">@inr1(-((int) $note->amount_paise))</td>
                                    <td class="r"></td>
                                    <td class="r">@inr1(-((int) $note->amount_paise))</td>
                                </tr>
                            @endforeach
                        @endif
                        <tr class="total-row">
                            <td colspan="3" class="total-label">{{ __('messages.total') }}</td>
                            <td class="r">{{ rtrim(rtrim((string) $invoice->items->sum('qty'), '0'), '.') }}</td>
                            <td class="r"></td>
                            <td class="r"></td>
                            <td class="r">@inr1($invoice->subtotal_paise)</td>
                            <td class="r"></td>
                            @if (($invoice->supply_type ?? 'intra_state') === 'inter_state')
                            <td class="r">@inr1($invoice->igst_paise)</td>
                            @else
                            <td class="r">@inr1($invoice->cgst_paise)</td>
                            <td class="r">@inr1($invoice->sgst_paise)</td>
                            @endif
                            <td class="r">@inr1($invoice->subtotal_paise)</td>
                            <td class="r"></td>
                            <td class="r total-amount">@inr1($invoice->total_paise)</td>
                        </tr>
                    </tbody>
                </table>
            </td></tr></table>

            <!-- Amount in Words, Payment Mode & Amounts Summary -->
            <table class="summary-section"><tr>
                <td class="summary-wrap">
                    <table class="summary-layout"><tr>
                        <td class="summary-spacer"></td>
                        <td class="summary-content">
                            <table class="summary-totals">
                                <tr class="summary-words">
                                    <td class="label primary" colspan="2">Amount in Words {{ $amountInWords ?? \App\Support\Money::inWords((int) $invoice->total_paise) }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Payment Mode</td>
                                    <td class="value">Cash Payment</td>
                                </tr>
                                <tr>
                                    <td class="label">{{ __('messages.subtotal') }}</td>
                                    <td class="value">@inr($invoice->subtotal_paise)</td>
                                </tr>
                                @if (($invoice->tax_paise ?? 0) > 0)
                                <tr>
                                    <td class="label">{{ ($invoice->supply_type ?? 'intra_state') === 'inter_state' ? __('messages.igst') : __('messages.tax') }}</td>
                                    <td class="value">@inr($invoice->tax_paise)</td>
                                </tr>
                                @endif
                                <tr>
                                    <td class="label">{{ $labels['total_amount_label'] ?? __('messages.total') }}</td>
                                    <td class="value">@inr($invoice->total_paise)</td>
                                </tr>
                                <tr>
                                    <td class="label">Amount Received</td>
                                    <td class="value">@inr($invoice->paid_paise)</td>
                                </tr>
                                <tr class="total-row">
                                    <td class="label primary">Balance Due</td>
                                    <td class="value primary">@inr($invoice->status === 'void' ? 0 : $invoice->duePaise())</td>
                                </tr>
                                @if ($invoice->adjustments->isNotEmpty())
                                    @foreach ($invoice->adjustments as $adj)
                                        <tr>
                                            <td class="label">{{ __('messages.adjustment') }}: {{ $adj->reason }}</td>
                                            <td class="value">@inr($adj->amount_paise)</td>
                                        </tr>
                                    @endforeach
                                @endif
                            </table>
                        </td>
                    </tr></table>
                </td>
            </tr></table>

            <!-- Footer: Terms & Conditions, Course Details, Signatory -->
            <table class="footer-section"><tr>
                <td class="footer-col-terms">
                    <h3 class="footer-title">{{ $labels['terms_title'] ?? 'Terms & Conditions' }}</h3>
                    @php
                        $rawTerms = trim((string) ($labels['terms_body'] ?? 'Fees are non-refundable and non-adjustable.'));
                        $terms = preg_split('/\R+/', $rawTerms) ?: [];
                        if (count($terms) <= 1) {
                            $terms = preg_split('/(?<!\d)(?<=[.!?])\s+/', $rawTerms) ?: [];
                        }
                        $terms = array_values(array_filter(array_map(
                            fn (string $term) => trim(preg_replace('/^\s*\d+[.)]\s*/', '', $term)),
                            $terms
                        ), fn (string $term) => $term !== ''));
                    @endphp
                    <ol class="terms-list">
                        @foreach ($terms as $term)
                            <li>{{ $term }}</li>
                        @endforeach
                    </ol>
                    @if (filled($labels['bank_details'] ?? '') || filled($tenant->upi_id ?? null))
                        <div style="margin-top:8px;font-size:10px;color:#1B1B1E">
                            @if (filled($labels['bank_details'] ?? ''))
                                <div style="margin-bottom:4px"><strong>Bank/Payment:</strong><br><span style="white-space:pre-line">{{ $labels['bank_details'] }}</span></div>
                            @endif
                            @if (filled($tenant->upi_id ?? null))
                                <div><strong>UPI:</strong> {{ $tenant->upi_id }}</div>
                            @endif
                        </div>
                    @endif
                </td>
                <td class="footer-col-course">
                    <h3 class="footer-title">Course Schedule</h3>
                    <table class="course-table">
                        <tr>
                            <td class="course-label">Vehicle</td>
                            <td class="course-value">Swift</td>
                        </tr>
                        <tr>
                            <td class="course-label">Duration</td>
                            <td class="course-value">30 Days</td>
                        </tr>
                        <tr>
                            <td class="course-label">Theory</td>
                            <td class="course-value">4 Sessions</td>
                        </tr>
                        <tr>
                            <td class="course-label">Practical</td>
                            <td class="course-value">22 On-Road</td>
                        </tr>
                    </table>
                </td>
                <td class="footer-col-signatory">
                    <p class="signatory-title">For {{ $invoice->supplier_name ?? $tenant->name }}</p>
                    @php
                        $stampSchool = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim((string) ($invoice->supplier_name ?? $tenant->name)), 0, 10));
                        $stampState = (string) (\App\Support\IndianStates::all()[$invoice->place_of_supply_code ?? ''] ?? 'NAGPUR');
                        if (mb_strlen($stampState) > 16) {
                            $stampState = mb_substr($stampState, 0, 15);
                        }
                        $stampStateSize = mb_strlen($stampState) > 12 ? 8.5 : (mb_strlen($stampState) > 10 ? 9.5 : 10);
                    @endphp
                    @if ($stampSrc)
                        <div class="stamp">
                            <img src="{{ $stampSrc }}" class="stamp-img" alt="Company stamp">
                        </div>
                    @else
                        <div class="stamp" aria-label="Official School Stamp">
                            <svg viewBox="0 0 100 100" width="84" height="84" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="{{ $stampSchool }} {{ $stampState }}">
                                <circle cx="50" cy="50" r="46" fill="none" stroke="#1B2D4F" stroke-width="2.5"></circle>
                                <text x="50" y="46" text-anchor="middle" font-family="mukta" font-size="10" font-weight="bold" fill="#031839">{{ $stampSchool }}</text>
                                <text x="50" y="61" text-anchor="middle" font-family="mukta" font-size="{{ $stampStateSize }}" font-weight="bold" fill="#031839">{{ $stampState }}</text>
                            </svg>
                        </div>
                    @endif
                    @if ($signatureSrc)
                        <div class="signature-image">
                            <img src="{{ $signatureSrc }}" alt="Authorised signature">
                        </div>
                    @endif
                    <table class="signatory-rule"><tr><td>&nbsp;</td></tr></table>
                    <p class="signatory-label">{{ $labels['signatory_label'] ?? 'Authorised Signatory' }}</p>
                </td>
            </tr></table>

            <!-- Powered by branding -->
            @if ((($labels['hide_footer_branding'] ?? 'false') !== 'true'))
                <table class="footer-branding"><tr><td>
                    @if ($pdf ?? false)
                        <p class="powered-by">Powered by appixen.com</p>
                    @else
                        <p class="powered-by"><a href="https://appixen.com" class="no-underline" target="_blank" rel="noopener noreferrer">Powered by appixen.com</a></p>
                    @endif
                </td></tr></table>
            @endif
        </div>
    </div>
</div>
