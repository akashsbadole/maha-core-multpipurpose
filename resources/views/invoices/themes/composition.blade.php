{{-- Composition theme  configurable labels, print/PDF parity. --}}
{{-- All visible text is driven by InvoiceThemeConfig (tenant-overridable). Data comes from $invoice/$tenant. --}}
<style>
    @page { size: A4; margin: 6mm 6mm 8mm 6mm; }
    .inv-composition { font-family: 'Radio Canada Big', mukta, sans-serif; color: #1B1B1E; font-size: 11px; line-height: 16px; }
    .inv-composition * { box-sizing: border-box; }
    .inv-composition .page { padding: 8px; background: #FBF8FC; }
    .inv-composition .doc-wrap { max-width: none; margin: 0; background: #FFFFFF; border: 1px solid #C5C6CF; border-radius: 6px; overflow: hidden; }
    .inv-composition table { border-collapse: collapse; width: 100%; }

    .inv-composition .top-bar { border-bottom: 1px solid #C5C6CF; }
    .inv-composition .top-bar-inner { background: #1B2D4F; color: #FFFFFF; padding: 6px 12px; }
    .inv-composition .doc-type { font-family: 'Red Hat Display', mukta, sans-serif; font-size: 11px; line-height: 15px; letter-spacing: 0.1px; font-weight: 700; text-transform: uppercase; }
    .inv-composition .doc-gstin { font-family: 'Red Hat Mono', mukta, monospace; font-size: 11px; line-height: 15px; font-weight: 500; }

    .inv-composition .composition-banner { background: #FFEDE3; color: #4D2600; padding: 3px 12px; border-bottom: 1px solid #C5C6CF; text-align: center; }
    .inv-composition .composition-text { font-family: 'Red Hat Display', mukta, sans-serif; font-size: 10px; line-height: 13px; letter-spacing: 0.4px; font-weight: 600; text-transform: uppercase; margin: 0; }

    .inv-composition .branding { padding: 10px 12px; }
    .inv-composition .brand-row { display: table; width: 100%; }
    .inv-composition .brand-mark-cell { display: table-cell; width: 64px; vertical-align: middle; padding-right: 12px; }
    .inv-composition .brand-info-cell { display: table-cell; vertical-align: middle; }
    .inv-composition .brand-mark { width: 64px; height: 64px; border-radius: 6px; background: #FFEDE3; border: 1px solid #D97707; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin: 0 auto; }
    .inv-composition .brand-mark svg { width: 48px; height: 48px; }
    .inv-composition .brand-info { display: flex; flex-direction: column; gap: 3px; }
    .inv-composition .brand-name { font-family: 'Red Hat Display', mukta, sans-serif; font-size: 18px; line-height: 24px; letter-spacing: -0.2px; font-weight: 700; color: #031839; margin: 0; }
    .inv-composition .brand-sub { font-size: 10px; line-height: 14px; font-weight: 400; color: #44474E; margin: 0; }
    .inv-composition .brand-loc { font-size: 11px; line-height: 15px; font-weight: 400; color: #1B1B1E; margin: 0; }
    .inv-composition .brand-contact { text-align: right; }
    .inv-composition .contact-line { font-size: 11px; line-height: 15px; font-weight: 400; color: #1B1B1E; margin: 0 0 3px 0; }
    .inv-composition .contact-label { font-family: 'Red Hat Display', mukta, sans-serif; font-size: 10px; line-height: 13px; letter-spacing: 0.4px; font-weight: 600; color: #44474E; }
    .inv-composition .contact-value { font-family: 'Red Hat Mono', mukta, monospace; font-size: 11px; line-height: 15px; font-weight: 500; }

    .inv-composition .info-section { border-bottom: 1px solid #C5C6CF; padding: 0 12px; }
    .inv-composition .info-table { width: 100%; }
    .inv-composition .info-card { border-bottom: 1px solid #C5C6CF; padding: 8px 0; vertical-align: top; }
    .inv-composition .info-title { font-family: 'Red Hat Display', mukta, sans-serif; font-size: 10px; line-height: 13px; letter-spacing: 0.4px; font-weight: 700; color: #031839; text-transform: uppercase; margin: 0 0 6px 0; }
    .inv-composition .info-name { font-family: 'Radio Canada Big', mukta, sans-serif; font-size: 12px; line-height: 16px; font-weight: 600; color: #1B1B1E; margin: 0 0 3px 0; }
    .inv-composition .info-text { font-size: 11px; line-height: 15px; font-weight: 400; color: #44474E; margin: 0 0 3px 0; }
    .inv-composition .info-row { display: flex; align-items: baseline; gap: 6px; margin: 0 0 3px 0; }
    .inv-composition .info-label { font-family: 'Red Hat Display', mukta, sans-serif; font-size: 10px; line-height: 13px; letter-spacing: 0.4px; font-weight: 600; color: #44474E; }
    .inv-composition .info-value { font-size: 11px; line-height: 15px; font-weight: 400; color: #1B1B1E; }
    .inv-composition .info-value.mono { font-family: 'Red Hat Mono', mukta, monospace; font-size: 11px; line-height: 15px; font-weight: 500; }

    .inv-composition .table-section { border-bottom: 1px solid #C5C6CF; padding: 0 12px; }
    .inv-composition table.items { width: 100%; border-collapse: collapse; text-align: left; }
    .inv-composition table.items th,
    .inv-composition table.items td { word-wrap: break-word; overflow-wrap: break-word; }
    .inv-composition table.items thead { background: #1B2D4F; color: #FFFFFF; }
    .inv-composition table.items th { padding: 6px 10px; border-bottom: 1px solid #C5C6CF; font-family: 'Red Hat Display', mukta, sans-serif; font-size: 10px; line-height: 12px; letter-spacing: 0.4px; font-weight: 700; text-transform: uppercase; }
    .inv-composition table.items th.r { text-align: right; }
    .inv-composition table.items tbody { background: #FFFFFF; }
    .inv-composition table.items td { padding: 8px 10px; border-bottom: 1px solid #C5C6CF; font-size: 11px; line-height: 15px; font-weight: 400; color: #1B1B1E; }
    .inv-composition table.items td.r { text-align: right; }
    .inv-composition table.items tr:nth-child(even) td { background: #F5F3F6; }
    .inv-composition table.items td.item-desc { font-family: 'Radio Canada Big', mukta, sans-serif; font-size: 11px; line-height: 15px; letter-spacing: 0.1px; font-weight: 600; color: #1B1B1E; }
    .inv-composition table.items tr.total-row td { background: #FFFFFF; }
    .inv-composition table.items td.total-label { font-family: 'Radio Canada Big', mukta, sans-serif; font-size: 11px; line-height: 15px; letter-spacing: 0.1px; font-weight: 600; color: #1B1B1E; }
    .inv-composition table.items td.total-amount { font-family: 'Radio Canada Big', mukta, sans-serif; font-size: 11px; line-height: 15px; font-weight: 500; color: #031839; }

    .inv-composition .summary-section { border-bottom: 1px solid #C5C6CF; padding: 0 12px; }
    .inv-composition .summary-table { width: 100%; border-collapse: collapse; }
    .inv-composition .summary-title { font-family: 'Red Hat Display', mukta, sans-serif; font-size: 10px; line-height: 13px; letter-spacing: 0.4px; font-weight: 700; color: #031839; text-transform: uppercase; margin: 0 0 6px 0; }
    .inv-composition .summary-body { margin-bottom: 8px; }
    .inv-composition .summary-text { font-size: 11px; line-height: 15px; font-weight: 400; color: #1B1B1E; margin: 0 0 3px 0; }
    .inv-composition .summary-text.muted { color: #44474E; font-size: 10px; line-height: 14px; }
    .inv-composition .summary-totals { width: auto; border-collapse: collapse; }
    @if (! ($pdf ?? false))
    .inv-composition .summary-totals { float: right; }
    @endif
    .inv-composition .summary-totals tr { display: table-row; }
    .inv-composition .summary-totals td { padding: 3px 0; }
    .inv-composition .summary-totals tr.total-row td { border-top: 1px solid #C5C6CF; padding-top: 6px; }
    .inv-composition .summary-totals td.label { font-size: 11px; line-height: 15px; font-weight: 400; color: #44474E; text-align: right; }
    .inv-composition .summary-totals td.label.primary { font-size: 11px; line-height: 15px; letter-spacing: 0.1px; font-weight: 600; color: #031839; }
    .inv-composition .summary-totals td.value { font-family: 'Red Hat Mono', mukta, monospace; font-size: 11px; line-height: 15px; font-weight: 500; color: #1B1B1E; text-align: right; }
    .inv-composition .summary-totals td.value.primary { color: #031839; }

    .inv-composition .footer-section { padding: 0 12px; }
    .inv-composition .footer-table { width: 100%; border-collapse: collapse; }
    .inv-composition .footer-col { border-bottom: 1px solid #C5C6CF; padding: 8px 0; vertical-align: top; }
    .inv-composition .footer-title { font-family: 'Red Hat Display', mukta, sans-serif; font-size: 10px; line-height: 13px; letter-spacing: 0.4px; font-weight: 700; color: #031839; text-transform: uppercase; margin: 0 0 4px 0; }
    .inv-composition .footer-terms { font-size: 10px; line-height: 14px; font-weight: 400; color: #44474E; margin: 0; }
    .inv-composition .signatory { padding: 8px 0; text-align: center; }
    .inv-composition .signatory-title { font-family: 'Red Hat Display', mukta, sans-serif; font-size: 11px; line-height: 15px; letter-spacing: 0.1px; font-weight: 600; color: #031839; margin: 0 0 4px 0; }
    .inv-composition .signatory-assets { width: auto; margin: 6px auto 2px auto; border-collapse: collapse; }
    .inv-composition .signatory-assets td { padding: 0 4px; text-align: center; vertical-align: middle; border: 0; background: transparent; }
    .inv-composition .signatory-stamp { display: block; width: auto; height: auto; max-width: 68px; max-height: 68px; margin: 0 auto; }
    .inv-composition .signatory-signature { display: block; width: auto; height: auto; max-width: 112px; max-height: 48px; margin: 0 auto; }
    .inv-composition .signatory-line { width: 100%; border-top: 1px solid #C5C6CF; padding-top: 6px; }
    .inv-composition .signatory-label { font-size: 10px; line-height: 13px; letter-spacing: 0.4px; font-weight: 600; color: #44474E; margin: 0; }
    .inv-composition .footer-branding { width: 100%; border-collapse: collapse; }
    .inv-composition .footer-branding td { padding: 8px 12px; text-align: center; }
    .inv-composition .footer-branding .signatory-label { text-align: center; }
    @media print {
      .inv-composition { font-size: 8px; line-height: 11px; }
      .inv-composition .page { padding: 0; background: #fff; }
      .inv-composition .doc-wrap { border: 0; border-radius: 0; overflow: visible; }
      .inv-composition .top-bar-inner,
      .inv-composition .branding,
      .inv-composition .info-section,
      .inv-composition .table-section,
      .inv-composition .summary-section,
      .inv-composition .footer-section { padding-left: 4px; padding-right: 4px; }
      .inv-composition table.items th { padding: 3px 2px; font-size: 7px; line-height: 9px; white-space: normal; }
      .inv-composition table.items td { padding: 3px 2px; font-size: 7.5px; line-height: 10px; white-space: normal; }
      .inv-composition .brand-name { font-size: 14px; line-height: 18px; }
      .inv-composition .summary-totals td.label,
      .inv-composition .summary-totals td.value { font-size: 9px; line-height: 12px; }
    }
</style>

<div class="inv-composition">
    <div class="page">
        <div class="doc-wrap">
            {{-- Document Top Bar --}}
            <table class="top-bar"><tr><td class="top-bar-inner">
                <table><tr>
                    <td style="padding-right:12px"><span class="doc-type">{{ $labels['document_type'] }}</span></td>
                    <td style="text-align:right;color:white;"><span class="doc-gstin">{{ $labels['gstin_label'] }} {{ $invoice->supplier_gstin ?? $tenant?->gstin ?? 'â€”' }}</span></td>
                </tr></table>
            </td></tr></table>

            {{-- Optional Composition Legend (hidden unless configured) --}}
            @if (filled($labels['composition_banner'] ?? null))
                <div class="composition-banner">
                    <p class="composition-text">{{ $labels['composition_banner'] }}</p>
                </div>
            @endif

            {{-- Business Branding & Bill Meta --}}
            <div class="branding">
                <div class="brand-row">
                    <div class="brand-mark-cell">
                        @if (filled($tenant->logo))
                            @php $logoSrc = isset($logoPath) ? $logoPath : Storage::url($tenant->logo); @endphp
                            <img src="{{ $logoSrc }}" class="brand-mark" alt="Logo" style="width:64px;height:64px;border-radius:6px;border:1px solid #D97707;object-fit:cover;display:block;margin:0 auto;">
                        @else
                            <div class="brand-mark" aria-hidden="true">
                                <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <circle cx="32" cy="28" r="14" stroke="#D97707" stroke-width="3"></circle>
                                    <path d="M12 44C20 36 44 36 52 44" stroke="#031839" stroke-width="3.5" stroke-linecap="round"></path>
                                    <path d="M32 14V28M18 28H46" stroke="#031839" stroke-width="2.5" stroke-linecap="round"></path>
                                    <circle cx="32" cy="28" r="4" fill="#031839"></circle>
                                </svg>
                            </div>
                        @endif
                    </div>
                    <div class="brand-info-cell">
                        <div class="brand-info">
                            <h1 class="brand-name">{{ $invoice->supplier_name ?? $tenant?->name }}</h1>
                            @if (filled($labels['business_subtitle'] ?? ''))
                            <p class="brand-sub">{{ $labels['business_subtitle'] }}</p>
                            @endif
                            <p class="brand-loc">{{ $invoice->supplier_address ?? $tenant?->address }}</p>
                        </div>
                    </div>
                    <div style="display:table-cell; text-align:right; vertical-align:middle">
                        <div class="brand-contact">
                            <p class="contact-line"><span class="contact-label">{{ $labels['bill_no_label'] }}</span><span class="contact-value">{{ $invoice->number }}</span></p>
                            <p class="contact-line"><span class="contact-label">{{ $labels['date_label'] }}</span><span class="contact-value">{{ $invoice->issue_date->format('d/m/Y') }}</span></p>
                            <p class="contact-line"><span class="contact-label">{{ $labels['phone_label'] }}</span><span class="contact-value">{{ $invoice->supplier_phone ?? $tenant?->phone ?? 'â€”' }}</span></p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Recipient & Training Info --}}
            <section class="info-section">
                <table class="info-table"><tr>
                    <td class="info-card" style="width:50%">
                        <h2 class="info-title">{{ $labels['billed_to'] }}</h2>
                        <p class="info-name">{{ $invoice->recipient_name ?? $invoice->party->name }}</p>
                        <p class="info-text">{{ $invoice->recipient_address ?? $invoice->party->address }}</p>
                        <div class="info-row">
                            <span class="info-label">{{ $labels['phone_label'] }}</span>
                            <span class="info-value mono">{{ $invoice->recipient_phone ?? $invoice->party->phone ?? 'â€”' }}</span>
                        </div>
                    </td>
                    <td class="info-card" style="width:50%">
                        <h2 class="info-title">{{ $labels['training_details'] }}</h2>
                        <div class="info-row">
                            <span class="info-label">{{ $labels['place_of_supply_label'] }}</span>
                            <span class="info-value">{{ \App\Support\IndianStates::all()[$invoice->place_of_supply_code] ?? 'â€”' }} ({{ $invoice->place_of_supply_code ?? 'â€”' }})</span>
                        </div>
                    </td>
                </tr></table>
            </section>

            {{-- Line Items Table --}}
            <section class="table-section">
                <div class="table-scroll">
                    <table class="items">
                    <caption class="visually-hidden">{{ __('messages.invoice_line_items') }}</caption>
                    <thead>
                        <tr>
                            <th scope="col" style="width:4%">{{ $labels['column_number'] }}</th>
                            <th scope="col">{{ $labels['column_description'] }}</th>
                            <th scope="col">{{ $labels['column_sac'] }}</th>
                            <th scope="col" class="r">{{ $labels['column_qty'] }}</th>
                            <th scope="col" class="r">{{ $labels['column_unit'] }}</th>
                            <th scope="col" class="r">{{ $labels['column_mrp'] }}</th>
                            <th scope="col" class="r">{{ $labels['column_rate'] }}</th>
                            <th scope="col" class="r">{{ __('messages.gst_percent') }}</th>
                            @if (($invoice->supply_type ?? 'intra_state') === 'inter_state')
                            <th scope="col" class="r">{{ __('messages.igst') }}</th>
                            @else
                            <th scope="col" class="r">{{ __('messages.cgst') }}</th>
                            <th scope="col" class="r">{{ __('messages.sgst') }}</th>
                            @endif
                            <th scope="col" class="r">{{ $labels['column_net_amount'] }}</th>
                            <th scope="col" class="r">{{ $labels['column_unit_price'] }}</th>
                            <th scope="col" class="r">{{ $labels['column_amount'] }}</th>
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
                                <td class="r">{{ $item->hsn_sac_code ?? 'â€”' }}</td>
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
                                    <td class="r"></td>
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
                            <td colspan="4" class="total-label">{{ $labels['total_value_label'] }}</td>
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
                </div>
            </section>

            {{-- Amount Summary --}}
            <section class="summary-section">
                <table style="width:100%;border-collapse:collapse">
                    <tr>
                        <td style="width:100%;text-align:right;border:0;padding:0">
                            <table class="summary-totals" style="width:auto">
                           
                                <tr>
                                    <td class="label">{{ $labels['payment_mode_label'] }}</td>
                                    <td class="value">{{ $labels['payment_mode_value'] }}</td>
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
                                    <td class="label">{{ $labels['total_amount_label'] }}</td>
                                    <td class="value">@inr($invoice->total_paise)</td>
                                </tr>
                                <tr>
                                    <td class="label">{{ $labels['received_label'] }}</td>
                                    <td class="value">@inr($invoice->paid_paise)</td>
                                </tr>
                                <tr class="total-row">
                                    <td class="label primary">{{ $labels['balance_due_label'] }}</td>
                                    <td class="value primary">@inr($invoice->status === 'void' ? 0 : $invoice->duePaise())</td>
                                </tr>
                                     <tr>
                                    <td class="label primary" >{{ $labels['amount_in_words_label'] }}</td>
                                    <td class="value primary" style="margin-left:10px ">:- {{ $amountInWords }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </section>

            {{-- Footer --}}
            <footer class="footer-section">
                <table class="footer-table"><tr>
                    <td class="footer-col" style="width:66%">
                        <h3 class="footer-title">{{ $labels['terms_title'] }}</h3>
                        <p class="footer-terms">{{ $labels['terms_body'] }}</p>
                        @if (filled($labels['bank_details'] ?? ''))
                            <div style="margin-top:8px">
                                <h3 class="footer-title">{{ $labels['bank_details_label'] ?? 'Bank Details' }}</h3>
                                <p class="footer-terms" style="white-space:pre-line">{{ $labels['bank_details'] }}</p>
                            </div>
                        @endif
                        @if (filled($tenant->upi_id ?? null))
                            <div style="margin-top:8px">
                                <h3 class="footer-title">UPI</h3>
                                <p class="footer-terms">{{ $tenant->upi_id }}</p>
                            </div>
                        @endif
                    </td>
                    <td class="footer-col signatory" style="width:34%">
                        @php
                            $stampSrc = \App\Support\InvoiceAssets::imageSrc($tenant->stamp_image ?? null, $pdf ?? false);
                            $signatureSrc = \App\Support\InvoiceAssets::imageSrc($tenant->signature_image ?? null, $pdf ?? false);
                        @endphp
                        <p class="signatory-title">{{ $labels['signatory_prefix'] }} {{ $invoice->supplier_name ?? $tenant?->name }}</p>
                        @if (filled($labels['signatory_name'] ?? ''))
                            <p class="signatory-label" style="margin:6px 0 8px 0">{{ $labels['signatory_name'] }}</p>
                        @endif
                        @if ($stampSrc || $signatureSrc)
                            <table class="signatory-assets"><tr>
                                @if ($stampSrc)
                                    <td><img src="{{ $stampSrc }}" class="signatory-stamp" alt="Company stamp"></td>
                                @endif
                                @if ($signatureSrc)
                                    <td><img src="{{ $signatureSrc }}" class="signatory-signature" alt="Authorised signature"></td>
                                @endif
                            </tr></table>
                        @endif
                        <div class="signatory-line"></div>
                        <p class="signatory-label">{{ $labels['signatory_label'] }}</p>
                    </td>
                </tr></table>
                @if ((($labels['hide_footer_branding'] ?? 'false') !== 'true'))
                    <table class="footer-branding"><tr><td>
                        <p class="signatory-label">Powered by appixen.com</p>
                    </td></tr></table>
                @endif
            </footer>
        </div>
    </div>
</div>

