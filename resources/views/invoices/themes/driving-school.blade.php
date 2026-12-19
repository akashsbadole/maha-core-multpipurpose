{-- Driving school invoice theme (Sunshine Driving School design) --}
<style>
    @import url('https://fonts.googleapis.com/css2?family=Mukta:wght@400;600;700&display=swap');
    @page { margin: 12mm 12mm 14mm 12mm; }
    .inv-driving { font-family: mukta, sans-serif; color: #1B1B1E; }
    .inv-driving .page { padding: 12px 10px; box-sizing: border-box; }
    .inv-driving .doc-wrap { max-width: none; margin: 0; background: #FBF8FC; border: 1px solid #C5C6CF; border-radius: 6px; overflow: hidden; }

    .inv-driving .top-bar { border-bottom: 1px solid #C5C6CF; }
    .inv-driving .top-bar-inner { background: #1B2D4F; color: #FFFFFF; padding: 6px 14px; display: flex; align-items: center; justify-content: space-between; }
    .inv-driving .doc-type { font-size: 13px; line-height: 18px; letter-spacing: 0.1px; font-weight: 700; text-transform: uppercase; }
    .inv-driving .doc-number { font-family: mukta, sans-serif; font-size: 13px; line-height: 18px; letter-spacing: 0; font-weight: 500; }

    .inv-driving .branding { padding: 12px; display: grid; grid-template-columns: 1fr; gap: 14px; }
    @media (min-width: 768px) { .inv-driving .branding { grid-template-columns: 7fr 5fr; } }
    .inv-driving .brand-mark { width: 64px; height: 64px; border-radius: 6px; background: #FFEDE3; border: 1px solid #D97707; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .inv-driving .brand-mark svg { width: 48px; height: 48px; }
    .inv-driving .brand-info { display: flex; flex-direction: column; gap: 4px; }
    .inv-driving .brand-name { font-family: mukta, sans-serif; font-size: 24px; line-height: 32px; letter-spacing: -0.2px; font-weight: 700; color: #031839; margin: 0; }
    .inv-driving .brand-sub { font-size: 12px; line-height: 18px; letter-spacing: 0; font-weight: 400; color: #44474E; margin: 0; }
    .inv-driving .brand-contact { display: grid; grid-template-columns: 1fr; gap: 4px; text-align: right; }
    @media (min-width: 768px) { .inv-driving .brand-contact { text-align: right; } }
    .inv-driving .contact-line { font-size: 13px; line-height: 20px; letter-spacing: 0; font-weight: 400; color: #1B1B1E; margin: 0; }
    .inv-driving .contact-label { font-size: 12px; line-height: 14px; letter-spacing: 0.4px; font-weight: 600; color: #44474E; }
    .inv-driving .contact-value { font-family: mukta, sans-serif; font-size: 13px; line-height: 18px; letter-spacing: 0; font-weight: 500; }

    .inv-driving .meta-section { border-bottom: 1px solid #C5C6CF; display: grid; grid-template-columns: 1fr; gap: 0; }
    @media (min-width: 768px) { .inv-driving .meta-section { grid-template-columns: 1fr 1fr; } }
    .inv-driving .meta-card { border-right: 1px solid #C5C6CF; border-bottom: 1px solid #C5C6CF; display: flex; flex-direction: column; padding: 10px; }
    @media (min-width: 768px) { .inv-driving .meta-card { border-bottom: none; } }
    .inv-driving .meta-card:last-child { border-right: none; }
    .inv-driving .meta-header { background: #1B2D4F; color: #FFFFFF; padding: 6px 14px; }
    .inv-driving .meta-title { font-size: 13px; line-height: 18px; letter-spacing: 0.1px; font-weight: 700; margin: 0; }
    .inv-driving .meta-body { padding: 10px; display: flex; flex-direction: column; gap: 6px; }
    .inv-driving .meta-row { display: grid; grid-template-columns: 4fr 8fr; gap: 8px; align-items: baseline; }
    .inv-driving .meta-label { font-size: 12px; line-height: 14px; letter-spacing: 0.4px; font-weight: 600; color: #44474E; }
    .inv-driving .meta-value { font-size: 13px; line-height: 18px; letter-spacing: 0; font-weight: 400; color: #1B1B1E; }
    .inv-driving .meta-value.mono { font-family: mukta, sans-serif; font-size: 13px; line-height: 18px; letter-spacing: 0; font-weight: 500; }
    .inv-driving .meta-value.title { font-family: mukta, sans-serif; font-size: 15px; line-height: 20px; letter-spacing: 0; font-weight: 600; }

    .inv-driving .table-section { border-bottom: 1px solid #C5C6CF; }
    .inv-driving table.items { width: 100%; border-collapse: collapse; text-align: left; }
    .inv-driving table.items thead { background: #1B2D4F; color: #FFFFFF; }
    .inv-driving table.items th { padding: 6px 12px; border-bottom: 1px solid #C5C6CF; font-size: 11px; line-height: 13px; letter-spacing: 0.4px; font-weight: 700; text-transform: uppercase; }
    .inv-driving table.items th.r { text-align: right; }
    .inv-driving table.items tbody { background: #FFFFFF; }
    .inv-driving table.items td { padding: 8px 12px; border-bottom: 1px solid #C5C6CF; font-size: 12px; line-height: 16px; letter-spacing: 0; font-weight: 400; color: #1B1B1E; }
    .inv-driving table.items td.r { text-align: right; }
    .inv-driving table.items tr:nth-child(even) td { background: #F5F3F6; }
    .inv-driving table.items tr.total-row td { background: #FFFFFF; }
    .inv-driving table.items td.item-desc { font-family: mukta, sans-serif; font-size: 13px; line-height: 18px; letter-spacing: 0.1px; font-weight: 600; color: #1B1B1E; }
    .inv-driving table.items td.total-label { font-family: mukta, sans-serif; font-size: 13px; line-height: 18px; letter-spacing: 0.1px; font-weight: 600; color: #1B1B1E; }
    .inv-driving table.items td.total-amount { font-family: mukta, sans-serif; font-size: 13px; line-height: 18px; letter-spacing: 0; font-weight: 500; color: #031839; }

    .inv-driving .summary-section { border-bottom: 1px solid #C5C6CF; display: grid; grid-template-columns: 1fr; gap: 0; }
    @media (min-width: 768px) { .inv-driving .summary-section { grid-template-columns: 1fr 1fr; } }
    .inv-driving .summary-card { border-right: 1px solid #C5C6CF; border-bottom: 1px solid #C5C6CF; display: flex; flex-direction: column; padding: 10px; }
    @media (min-width: 768px) { .inv-driving .summary-card { border-bottom: none; } }
    .inv-driving .summary-card:last-child { border-right: none; }
    .inv-driving .summary-body { padding: 10px; display: flex; flex-direction: column; gap: 6px; }
    .inv-driving .summary-row { display: flex; align-items: center; justify-content: space-between; }
    .inv-driving .summary-total-row { border-top: 1px solid #C5C6CF; padding-top: 6px; margin-top: 3px; }
    .inv-driving .summary-label { font-size: 13px; line-height: 20px; letter-spacing: 0; font-weight: 400; color: #44474E; }
    .inv-driving .summary-label.primary { font-size: 13px; line-height: 18px; letter-spacing: 0.1px; font-weight: 600; color: #031839; }
    .inv-driving .summary-value { font-family: mukta, sans-serif; font-size: 13px; line-height: 18px; letter-spacing: 0; font-weight: 500; color: #1B1B1E; }
    .inv-driving .summary-value.primary { color: #031839; }

    .inv-driving .footer-section { display: grid; grid-template-columns: 1fr; gap: 0; }
    @media (min-width: 768px) { .inv-driving .footer-section { grid-template-columns: 5fr 3fr 4fr; } }
    .inv-driving .footer-col { border-right: 1px solid #C5C6CF; border-bottom: 1px solid #C5C6CF; padding: 10px; display: flex; flex-direction: column; gap: 6px; }
    @media (min-width: 768px) { .inv-driving .footer-col { border-bottom: none; } }
    .inv-driving .footer-col:last-child { border-right: none; }
    .inv-driving .footer-title { font-family: mukta, sans-serif; font-size: 15px; line-height: 20px; letter-spacing: 0; font-weight: 600; color: #031839; margin: 0; }
    .inv-driving .terms-list { list-style: decimal; list-style-position: inside; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 4px; }
    .inv-driving .terms-list li { font-size: 12px; line-height: 18px; letter-spacing: 0; font-weight: 400; color: #44474E; }
    .inv-driving .course-row { display: flex; align-items: center; justify-content: space-between; font-size: 12px; line-height: 18px; letter-spacing: 0; font-weight: 400; color: #1B1B1E; }
    .inv-driving .course-label { font-size: 12px; line-height: 14px; letter-spacing: 0.4px; font-weight: 600; color: #44474E; }
    .inv-driving .signatory { padding: 10px; display: flex; flex-direction: column; align-items: center; text-align: center; gap: 6px; }
    .inv-driving .signatory-title { font-family: mukta, sans-serif; font-size: 13px; line-height: 18px; letter-spacing: 0.1px; font-weight: 600; color: #031839; margin: 0; }
    .inv-driving .stamp { width: 80px; height: 80px; border-radius: 50%; border: 2px solid #1B2D4F; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 4px; }
    .inv-driving .stamp-text { font-size: 12px; line-height: 14px; letter-spacing: 0.4px; font-weight: 600; color: #031839; text-align: center; line-height: 1.3; }
    .inv-driving .signatory-line { width: 100%; border-top: 1px solid #C5C6CF; padding-top: 8px; }
    .inv-driving .signatory-label { font-size: 12px; line-height: 14px; letter-spacing: 0.4px; font-weight: 600; color: #44474E; }
    .inv-driving .no-print { margin-top: 14px; text-align: center; }
    .inv-driving .no-print .btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; background: #031839; color: #FFFFFF; border: none; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; }
    .inv-driving .no-print .btn.secondary { background: transparent; color: #031839; border: 1px solid #C5C6CF; }
</style>

<div class="inv-driving no-print">
    <button class="btn" onclick="window.print()">{{ __('messages.print') }}</button>
    <a class="btn secondary" href="{{ route('invoices.pdf', $invoice) }}" target="_blank" rel="noopener noreferrer">{{ __('messages.download_pdf') }}</a>
</div>

<div class="inv-driving">
    <div class="page">
        <div class="doc-wrap">
            <!-- Document Top Bar -->
            <header class="top-bar">
                <div class="top-bar-inner">
                    <span class="doc-type">Tax Invoice / Fee Receipt</span>
                    <span class="doc-number">{{ $invoice->number }}</span>
                </div>
            </header>

            <!-- School Branding & Address -->
            <div class="branding">
                <div class="flex items-center gap-16">
                    <div class="brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="32" cy="28" r="14" stroke="#D97707" stroke-width="3"></circle>
                            <path d="M12 44C20 36 44 36 52 44" stroke="#031839" stroke-width="3.5" stroke-linecap="round"></path>
                            <path d="M32 14V28M18 28H46" stroke="#031839" stroke-width="2.5" stroke-linecap="round"></path>
                            <circle cx="32" cy="28" r="4" fill="#031839"></circle>
                        </svg>
                    </div>
                    <div class="brand-info">
                        <h1 class="brand-name">{{ $invoice->supplier_name ?? $tenant->name }}</h1>
                        <p class="brand-sub">Motor Driving Training &amp; Licensing Assistance</p>
                    </div>
                </div>
                <div class="brand-contact">
                    <p class="contact-line"><span class="contact-label">Address: </span>{{ $invoice->supplier_address ?? $tenant->address }}</p>
                    <p class="contact-line"><span class="contact-label">Phone: </span><span class="mono">{{ $invoice->supplier_phone ?? $tenant->phone }}</span></p>
                    <p class="contact-line"><span class="contact-label">E-Mail: </span>{{ $tenant->email ?? '—' }}</p>
                </div>
            </div>

            <!-- Bill To & Invoice Metadata -->
            <section class="meta-section">
                <article class="meta-card">
                    <header class="meta-header">
                        <h2 class="meta-title">Bill To</h2>
                    </header>
                    <div class="meta-body">
                        <div class="meta-row">
                            <span class="meta-label">Name</span>
                            <span class="meta-value title">{{ $invoice->recipient_name ?? $invoice->party->name }}</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">Phone</span>
                            <span class="meta-value mono">{{ $invoice->recipient_phone ?? $invoice->party->phone }}</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">Address</span>
                            <span class="meta-value">{{ $invoice->recipient_address ?? $invoice->party->address }}</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">State</span>
                            <span class="meta-value">{{ \App\Support\IndianStates::all()[$invoice->party->state_code ?? ''] ?? '—' }}</span>
                        </div>
                    </div>
                </article>

                <article class="meta-card">
                    <header class="meta-header">
                        <h2 class="meta-title">Invoice Details</h2>
                    </header>
                    <div class="meta-body">
                        <div class="meta-row">
                            <span class="meta-label">Document No.</span>
                            <span class="meta-value mono">{{ $invoice->number }}</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">Invoice Date</span>
                            <span class="meta-value mono">{{ $invoice->issue_date->format('d/m/Y') }}</span>
                        </div>
                        @if ($invoice->due_date)
                        <div class="meta-row">
                            <span class="meta-label">Due Date</span>
                            <span class="meta-value mono">{{ $invoice->due_date->format('d/m/Y') }}</span>
                        </div>
                        @endif
                        <div class="meta-row">
                            <span class="meta-label">Place of Supply</span>
                            <span class="meta-value">{{ \App\Support\IndianStates::all()[$invoice->place_of_supply_code] ?? '—' }} ({{ $invoice->place_of_supply_code ?? '—' }})</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">Supply Type</span>
                            <span class="meta-value">{{ ucfirst($invoice->supply_type ?? 'intra_state') }} {{ $invoice->reverse_charge ? '· Reverse Charge' : '' }}</span>
                        </div>
                    </div>
                </article>
            </section>

            <!-- Line Items Table -->
            <section class="table-section">
                <div class="table-scroll">
                    <table class="items">
                        <caption class="visually-hidden">{{ __('messages.invoice_line_items') }}</caption>
                        <thead>
                            <tr>
                                <th scope="col" style="width:4%">#</th>
                                <th scope="col">{{ __('messages.item_description') }}</th>
                                <th scope="col">{{ __('messages.hsn_sac') }}</th>
                                <th scope="col" class="r">{{ __('messages.qty') }}</th>
                                <th scope="col" class="r">{{ __('messages.unit') }}</th>
                                <th scope="col" class="r">{{ __('messages.mrp') }}</th>
                                <th scope="col" class="r">{{ __('messages.rate') }}</th>
                                <th scope="col" class="r">{{ __('messages.cgst') }}</th>
                                <th scope="col" class="r">{{ __('messages.sgst') }}</th>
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
                                    <td class="r">@inr((int) ($item->mrp_paise ?? $item->rate_paise))</td>
                                    <td class="r">@inr($item->rate_paise)</td>
                                    <td class="r">@inr($item->cgst_paise)</td>
                                    <td class="r">@inr($item->sgst_paise)</td>
                                    <td class="r">@inr($item->amount_paise)</td>
                                    <td class="r">@inr($item->rate_paise)</td>
                                    <td class="r">@inr($item->amount_paise + $item->tax_paise)</td>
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
                                        <td class="r"></td>
                                        <td class="r">@inr(-((int) $note->amount_paise))</td>
                                        <td class="r"></td>
                                        <td class="r">@inr(-((int) $note->amount_paise))</td>
                                    </tr>
                                @endforeach
                            @endif
                            <tr class="total-row">
                                <td colspan="3" class="total-label">{{ __('messages.total') }}</td>
                                <td class="r">{{ rtrim(rtrim((string) $invoice->items->sum('qty'), '0'), '.') }}</td>
                                <td class="r"></td>
                                <td class="r"></td>
                                <td class="r">@inr($invoice->subtotal_paise)</td>
                                <td class="r">@inr($invoice->cgst_paise)</td>
                                <td class="r">@inr($invoice->sgst_paise)</td>
                                <td class="r">@inr($invoice->subtotal_paise)</td>
                                <td class="r"></td>
                                <td class="r total-amount">@inr($invoice->total_paise)</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Amount in Words, Payment Mode & Amounts Summary -->
            <section class="summary-section">
                <table style="width:100%;border-collapse:collapse">
                    <tr>
                        <td style="width:100%;text-align:right;border:0;padding:0">
                            <table class="summary-totals" style="width:auto">
                                <tr>
                                    <td class="label primary" colspan="2">Amount in Words {{ $invoice->amountInWords ?? 'Four Thousand Rupees Only' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Payment Mode</td>
                                    <td class="value">Cash Payment</td>
                                </tr>
                                <tr>
                                    <td class="label">Total Course Fee</td>
                                    <td class="value">@inr($invoice->subtotal_paise)</td>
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
                    </tr>
                </table>
            </section>

            <!-- Footer: Terms & Conditions, Course Details, Signatory -->
            <footer class="footer-section">
                <div class="footer-col">
                    <h3 class="footer-title">Terms &amp; Conditions</h3>
                    <ol class="terms-list">
                        <li>Fees are non-refundable and non-adjustable.</li>
                        <li>The course must be completed within 45 days from the date of admission.</li>
                        <li>A minimum of 75% of the total fee must be paid on the date of admission.</li>
                        <li>Please carry original documents for both the Learner&#39;s and Permanent Licence tests.</li>
                        <li>Candidates must arrive at least 10 minutes before their scheduled session.</li>
                        <li>If a candidate is late, the missed training session will continue on the next scheduled day.</li>
                        <li>Permanent licences are delivered by post to your registered address within 60 to 65 days.</li>
                    </ol>
                </div>
                <div class="footer-col">
                    <h3 class="footer-title">Course Schedule</h3>
                    <div class="course-row">
                        <span class="course-label">Vehicle</span>
                        <span>Swift</span>
                    </div>
                    <div class="course-row">
                        <span class="course-label">Duration</span>
                        <span>30 Days</span>
                    </div>
                    <div class="course-row">
                        <span class="course-label">Theory</span>
                        <span>4 Sessions</span>
                    </div>
                    <div class="course-row">
                        <span class="course-label">Practical</span>
                        <span>22 On-Road</span>
                    </div>
                </div>
                <div class="footer-col signatory">
                    <p class="signatory-title">For {{ $invoice->supplier_name ?? $tenant->name }}</p>
                    <div class="stamp" aria-label="Official School Stamp">
                        <span class="stamp-text">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim((string) ($invoice->supplier_name ?? $tenant->name)), 0, 10) }}</span>
                        <span class="stamp-text">{{ \App\Support\IndianStates::all()[$invoice->place_of_supply_code ?? ''] ?? 'NAGPUR' }}</span>
                    </div>
                    <div class="signatory-line"></div>
                    <p class="signatory-label">Authorised Signatory</p>
                </div>
            </footer>
        </div>
    </div>
</div>
