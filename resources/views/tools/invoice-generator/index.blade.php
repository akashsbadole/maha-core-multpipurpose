<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Free online invoice generator. Create professional invoices with your logo, line items, tax and discounts, then download a PDF. No signup required.">
    <title>Free Online Invoice Generator — {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @php
        $cssV = @filemtime(public_path('css/app.css')) ?: 1;
        $lpV = @filemtime(public_path('css/landing.css')) ?: 1;
    @endphp
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $cssV }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ $lpV }}">
    <link rel="canonical" href="{{ rtrim(config('app.url', 'http://localhost:8000'), '/') }}/free-invoice-generator">
</head>
<body class="lp">
<a class="skip-link" href="#main-content">{{ __('messages.skip_to_main') }}</a>

@include('partials.calculator-header')

<main id="main-content" tabindex="-1">
    <div class="lp-container">
        <section class="ig-hero">
            <div>
                <p class="ig-eyebrow">Free tool · No signup</p>
                <h1 class="ig-title">Free Invoice Generator</h1>
                <p class="ig-sub">Create a polished invoice in minutes. Add your logo, line items, tax and discount, pick a template, then download a ready-to-send PDF.</p>
                <div class="ig-trust">
                    <span class="ig-trust-item"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20 6 9 17l-5-5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>No account needed</span>
                    <span class="ig-trust-item"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 20 7v5c0 5.25-3.4 8.74-8 10-4.6-1.26-8-4.75-8-10V7l8-4Z" stroke="currentColor" stroke-width="1.8"/><path d="m9 12 2 2 4-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>We don't store your data</span>
                    <span class="ig-trust-item"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" stroke="currentColor" stroke-width="1.8"/><path d="M14 2v6h6M9 13h6M9 17h6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>PDF download</span>
                </div>
            </div>
        </section>

        @if (isset($errors) && $errors->any())
            <div class="lp-error" style="max-width:none;margin-bottom:1rem">
                <strong>Please fix the following:</strong>
                <ul style="margin:.5rem 0 0;padding-left:1.2rem">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="post" action="{{ route('tools.invoice-generator.generate') }}" enctype="multipart/form-data" class="ig-form" id="ig-form">
            @csrf

            <div class="ig-layout">
                <div class="ig-main">
                    <div class="ig-card">
                        <div class="ig-card-head">
                            <div>
                                <p class="ig-step">Step 1</p>
                                <h2 class="ig-card-title">Choose a template</h2>
                            </div>
                            <span class="ig-muted">5 professional styles</span>
                        </div>
                        <div class="ig-template-picker">
                            @php
                                $templateMeta = [
                                    'classic' => ['name' => 'Classic', 'desc' => 'Traditional & clear'],
                                    'modern' => ['name' => 'Modern', 'desc' => 'Indigo accent header'],
                                    'minimal' => ['name' => 'Minimal', 'desc' => 'Clean typography'],
                                    'compact' => ['name' => 'Compact', 'desc' => 'Dense, many items'],
                                    'bold' => ['name' => 'Bold Corporate', 'desc' => 'Navy & teal'],
                                ];
                            @endphp
                            @foreach ($templates as $tpl)
                                @php $meta = $templateMeta[$tpl] ?? ['name' => ucfirst($tpl), 'desc' => '']; @endphp
                                <label class="ig-template-option">
                                    <input type="radio" name="template" value="{{ $tpl }}" {{ old('template', $defaults['template']) === $tpl ? 'checked' : '' }}>
                                    <span class="ig-template-card">
                                        <img class="ig-template-thumb" src="{{ asset('images/invoice-templates/'.$tpl.'.svg') }}" alt="{{ $meta['name'] }} template preview" loading="lazy" width="320" height="420">
                                        <span class="ig-template-meta">
                                            <span class="ig-template-name">{{ $meta['name'] }}</span>
                                            <span class="ig-template-desc">{{ $meta['desc'] }}</span>
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="ig-card">
                        <div class="ig-card-head">
                            <div>
                                <p class="ig-step">Step 2</p>
                                <h2 class="ig-card-title">Business & client details</h2>
                            </div>
                        </div>
                        <div class="ig-two-col">
                            <div>
                                <h3 class="ig-subhead">From (your business)</h3>
                                <div class="ig-fields">
                                    <label class="ig-field"><span>Business / your name *</span><input name="seller_name" required maxlength="120" value="{{ old('seller_name', $defaults['seller_name']) }}" placeholder="e.g. Appixen Studio"></label>
                                    <label class="ig-field"><span>Logo (optional)</span><input name="logo" id="ig-logo" type="file" accept=".png,.jpg,.jpeg,.webp,.svg,image/png,image/jpeg,image/webp,image/svg+xml"><span class="ig-help">PNG/JPG/WEBP/SVG, max 1 MB.</span></label>
                                    <label class="ig-field"><span>Email</span><input name="seller_email" type="email" maxlength="120" value="{{ old('seller_email', $defaults['seller_email']) }}" placeholder="you@example.com"></label>
                                    <label class="ig-field"><span>Phone</span><input name="seller_phone" maxlength="40" value="{{ old('seller_phone', $defaults['seller_phone']) }}" placeholder="+91 98765 43210"></label>
                                    <label class="ig-field"><span>GSTIN / Tax ID</span><input name="seller_gstin" maxlength="30" value="{{ old('seller_gstin', $defaults['seller_gstin']) }}" placeholder="22AAAAA0000A1Z5"></label>
                                    <label class="ig-field ig-field--full"><span>Address</span><textarea name="seller_address" rows="2" maxlength="500" placeholder="Street, city, state, PIN">{{ old('seller_address', $defaults['seller_address']) }}</textarea></label>
                                </div>
                            </div>
                            <div>
                                <h3 class="ig-subhead">Bill to (client)</h3>
                                <div class="ig-fields">
                                    <label class="ig-field"><span>Client name *</span><input name="client_name" required maxlength="120" value="{{ old('client_name', $defaults['client_name']) }}" placeholder="e.g. Acme Enterprises"></label>
                                    <label class="ig-field"><span>Email</span><input name="client_email" type="email" maxlength="120" value="{{ old('client_email', $defaults['client_email']) }}" placeholder="client@example.com"></label>
                                    <label class="ig-field"><span>Phone</span><input name="client_phone" maxlength="40" value="{{ old('client_phone', $defaults['client_phone']) }}" placeholder="+91 9xxxx xxxxx"></label>
                                    <label class="ig-field"><span>GSTIN / Tax ID</span><input name="client_gstin" maxlength="30" value="{{ old('client_gstin', $defaults['client_gstin']) }}" placeholder="Client GSTIN"></label>
                                    <label class="ig-field ig-field--full"><span>Address</span><textarea name="client_address" rows="2" maxlength="500" placeholder="Client address">{{ old('client_address', $defaults['client_address']) }}</textarea></label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="ig-card">
                        <div class="ig-card-head">
                            <div>
                                <p class="ig-step">Step 3</p>
                                <h2 class="ig-card-title">Invoice details & items</h2>
                            </div>
                        </div>
                        <div class="ig-fields ig-fields--4" style="margin-bottom:1rem">
                            <label class="ig-field"><span>Invoice number</span><input name="invoice_number" maxlength="60" value="{{ old('invoice_number', $defaults['invoice_number']) }}"></label>
                            <label class="ig-field"><span>Issue date</span><input name="issue_date" type="date" value="{{ old('issue_date', $defaults['issue_date']) }}"></label>
                            <label class="ig-field"><span>Due date</span><input name="due_date" type="date" value="{{ old('due_date', $defaults['due_date']) }}"></label>
                            <label class="ig-field"><span>Currency</span><input name="currency" id="ig-currency" maxlength="8" value="{{ old('currency', $defaults['currency']) }}" placeholder="₹"></label>
                        </div>

                        <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;margin-bottom:.75rem">
                            <h3 class="ig-subhead" style="margin:0">Line items</h3>
                            <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                                <button type="button" class="btn secondary" id="ig-save-items">Save items</button>
                                <button type="button" class="btn secondary" id="ig-load-items">Load saved items</button>
                                <button type="button" class="btn secondary" id="ig-add-row">+ Add item</button>
                            </div>
                        </div>
                        <div class="table-scroll">
                            <table class="ig-items-table" id="ig-items-table">
                                <thead>
                                    <tr>
                                        <th style="width:44%">Description</th>
                                        <th style="width:14%">Qty</th>
                                        <th style="width:20%">Rate</th>
                                        <th style="width:16%" class="right">Amount</th>
                                        <th style="width:6%"></th>
                                    </tr>
                                </thead>
                                <tbody id="ig-items-body">
                                    @php $oldItems = old('items', $defaults['items']); @endphp
                                    @foreach ($oldItems as $i => $item)
                                        <tr class="ig-item-row">
                                            <td><input name="items[{{ $i }}][description]" required maxlength="200" value="{{ $item['description'] ?? '' }}" placeholder="Item description"></td>
                                            <td><input name="items[{{ $i }}][qty]" type="number" step="0.01" min="0.01" required value="{{ $item['qty'] ?? '1' }}" class="ig-qty"></td>
                                            <td><input name="items[{{ $i }}][rate]" type="number" step="0.01" min="0" required value="{{ $item['rate'] ?? '0' }}" class="ig-rate"></td>
                                            <td class="right ig-amount">0.00</td>
                                            <td class="right"><button type="button" class="ig-remove" aria-label="Remove item" title="Remove">&times;</button></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="ig-bottom-grid">
                            <label class="ig-field"><span>Notes / terms</span>
                                <textarea name="notes" rows="5" maxlength="2000" placeholder="Payment terms, bank details, thank you note...">{{ old('notes', $defaults['notes']) }}</textarea>
                            </label>
                            <div class="ig-totals">
                                <div class="ig-totals-row"><span>Subtotal</span><strong id="ig-subtotal">0.00</strong></div>
                                <div class="ig-totals-row ig-totals-row--input">
                                    <label for="discount">Discount (<span id="ig-cur-label-discount">₹</span>)</label>
                                    <input id="discount" name="discount" type="number" step="0.01" min="0" value="{{ old('discount', $defaults['discount']) }}">
                                </div>
                                <div class="ig-totals-row ig-totals-row--input">
                                    <label for="tax_label">Tax type</label>
                                    <select id="tax_label" name="tax_label">
                                        @foreach (['GST', 'VAT', 'Sales Tax', 'Service Tax', 'Tax', 'No Tax'] as $opt)
                                            <option value="{{ $opt === 'No Tax' ? 'Tax' : $opt }}" @selected(old('tax_label', $defaults['tax_label']) === ($opt === 'No Tax' ? 'Tax' : $opt)) data-zero="{{ $opt === 'No Tax' ? '1' : '0' }}">{{ $opt }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="ig-totals-row ig-totals-row--input">
                                    <label for="tax_percent"><span id="ig-tax-label-text">{{ old('tax_label', $defaults['tax_label']) }}</span> (%)</label>
                                    <input id="tax_percent" name="tax_percent" type="number" step="0.01" min="0" max="100" value="{{ old('tax_percent', $defaults['tax_percent']) }}">
                                </div>
                                <div class="ig-totals-row"><span><span id="ig-tax-name">Tax</span> amount</span><strong id="ig-tax">0.00</strong></div>
                                <div class="ig-totals-row ig-totals-row--grand"><span>Total</span><strong id="ig-total">0.00</strong></div>
                            </div>
                        </div>
                    </div>

                    <div class="ig-actions">
                        <button type="submit" class="btn lp-btn lp-btn-primary" formaction="{{ route('tools.invoice-generator.generate') }}" formtarget="_blank">Download PDF</button>
                        <button type="submit" class="btn secondary" id="ig-preview-btn" formaction="{{ route('tools.invoice-generator.preview') }}" formtarget="ig-preview-frame">Refresh preview</button>
                        <button type="button" class="btn secondary" id="ig-save-preset">Save business preset</button>
                        <button type="button" class="btn secondary" id="ig-save-client">Save client</button>
                        <button type="button" class="btn secondary" id="ig-load-client">Load client</button>
                        <button type="button" class="btn secondary" id="ig-next-number">Next invoice no.</button>
                        <button type="button" class="btn secondary" id="ig-whatsapp-share">WhatsApp share</button>
                        <button type="button" class="btn secondary" id="ig-email-share">Email draft</button>
                        <button type="button" class="btn secondary" id="ig-reset-draft">Reset sample data</button>
                        <span class="ig-muted">Free. No account. Draft/preset saved only in this browser.</span>
                    </div>
                </div>

                <div class="ig-preview-col">
                    <div class="ig-preview-sticky">
                        <div class="ig-card ig-card--preview">
                            <div class="ig-card-head" style="margin-bottom:.75rem">
                                <div>
                                    <p class="ig-step">Live preview</p>
                                    <h2 class="ig-card-title" style="margin:0">Your invoice</h2>
                                </div>
                                <span class="ig-muted">A4 PDF preview</span>
                            </div>
                            <iframe id="ig-preview-frame" name="ig-preview-frame" title="Invoice preview" class="ig-preview-frame"></iframe>
                            <p class="ig-muted" style="margin:.75rem 0 0;font-size:.8rem">Preview uses sample data now. Change any field and click <strong>Refresh preview</strong>.</p>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</main>

@include('partials.calculator-footer')

<style>
.ig-hero{padding:2.5rem 0 1.25rem}
.ig-eyebrow{margin:0 0 .5rem;font-size:.8rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--brand)}
.ig-title{font-size:clamp(2rem,4vw,3rem);font-weight:800;letter-spacing:-.03em;margin:0 0 .65rem;line-height:1.1}
.ig-sub{color:var(--muted);max-width:48rem;margin:0;font-size:1.05rem;line-height:1.7}
.ig-trust{display:flex;gap:1rem 1.5rem;flex-wrap:wrap;margin-top:1rem}
.ig-trust-item{display:inline-flex;align-items:center;gap:.45rem;color:var(--muted);font-size:.88rem;font-weight:600}
.ig-trust-item svg{color:var(--brand)}
.ig-form{margin-top:.5rem}
.ig-layout{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,1fr);gap:1.25rem;align-items:start}
.ig-main{display:grid;gap:1rem;min-width:0}
.ig-preview-col{min-width:0}
.ig-preview-sticky{position:sticky;top:1rem}
.ig-card{background:#fff;border:1px solid var(--line);border-radius:18px;padding:1.25rem;box-shadow:var(--shadow-sm)}
.ig-card--preview{padding:1rem}
.ig-card-head{display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;flex-wrap:wrap;margin-bottom:1rem}
.ig-step{margin:0 0 .2rem;font-size:.72rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--brand)}
.ig-card-title{font-size:1.1rem;font-weight:800;margin:0;letter-spacing:-.01em}
.ig-subhead{font-size:.92rem;font-weight:800;margin:0 0 .75rem;color:var(--text)}
.ig-muted{color:var(--muted);font-size:.84rem}
.ig-two-col{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1.25rem}
.ig-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.85rem}
.ig-fields--4{grid-template-columns:repeat(4,minmax(0,1fr))}
.ig-field{display:flex;flex-direction:column;gap:.35rem;min-width:0}
.ig-field > span{font-weight:700;font-size:.84rem;color:var(--text)}
.ig-field input,.ig-field textarea,.ig-field select{padding:.68rem .8rem;border:1px solid var(--line-strong);border-radius:10px;font:inherit;font-size:.92rem;color:var(--text);background:#fff;width:100%;box-sizing:border-box}
.ig-field input:focus,.ig-field textarea:focus,.ig-field select:focus{outline:none;border-color:var(--brand);box-shadow:0 0 0 3px var(--ring)}
.ig-field--full{grid-column:1 / -1}
.ig-help{font-size:.74rem;color:var(--muted);font-weight:500}
.ig-template-picker{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:1rem;align-items:stretch}
.ig-template-option{display:block;cursor:pointer;min-width:0}
.ig-template-option input{position:absolute;opacity:0;width:1px;height:1px;margin:0}
.ig-template-card{position:relative;display:flex;flex-direction:column;height:100%;border:2px solid var(--line);border-radius:16px;overflow:hidden;background:#fff;transition:border-color .15s,box-shadow .15s,transform .15s}
.ig-template-option:hover .ig-template-card{transform:translateY(-2px);box-shadow:var(--shadow)}
.ig-template-option input:checked + .ig-template-card{border-color:var(--brand);box-shadow:0 0 0 3px var(--ring)}
.ig-template-option input:checked + .ig-template-card::after{content:"✓";position:absolute;top:10px;right:10px;width:24px;height:24px;border-radius:999px;background:var(--brand);color:#fff;font-size:13px;font-weight:800;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 6px rgba(0,0,0,.15);z-index:2}
.ig-template-option input:focus-visible + .ig-template-card{outline:2px solid var(--brand);outline-offset:2px}
.ig-template-thumb{display:block;width:100%;height:190px;object-fit:contain;object-position:center top;background:linear-gradient(180deg,#F8FAFC 0%,#EEF2F7 100%);border-bottom:1px solid var(--line);padding:8px;box-sizing:border-box}
.ig-template-meta{padding:.6rem .75rem;background:#fff}
.ig-template-name{font-weight:800;color:var(--text);display:block;font-size:.88rem;line-height:1.2}
.ig-template-desc{display:block;color:var(--muted);font-size:.74rem;margin-top:.15rem;line-height:1.3}
.ig-items-table{width:100%;border-collapse:collapse}
.ig-items-table th{font-size:.76rem;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);text-align:left;padding:.55rem .5rem;border-bottom:1px solid var(--line)}
.ig-items-table td{padding:.45rem .35rem;vertical-align:middle;border-bottom:1px solid #F2F4F7}
.ig-items-table input{width:100%;padding:.6rem .65rem;border:1px solid var(--line-strong);border-radius:8px;font:inherit;font-size:.9rem;box-sizing:border-box}
.ig-items-table input:focus{outline:none;border-color:var(--brand);box-shadow:0 0 0 3px var(--ring)}
.ig-amount{font-weight:700;color:var(--text);padding-right:.5rem;white-space:nowrap}
.ig-remove{border:0;background:none;color:#98A2B3;font-size:1.4rem;line-height:1;cursor:pointer;padding:.25rem .4rem;border-radius:8px}
.ig-remove:hover{color:#B42318;background:#FEF3F2}
.ig-bottom-grid{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:1.25rem;margin-top:1rem;align-items:start}
.ig-totals{display:grid;gap:.6rem;padding:1rem;background:#F8FAFC;border:1px solid var(--line);border-radius:14px}
.ig-totals-row{display:flex;align-items:center;justify-content:space-between;gap:1rem;font-size:.92rem}
.ig-totals-row--input label{font-weight:600;color:var(--muted);font-size:.88rem}
.ig-totals-row--input input,.ig-totals-row--input select{width:150px;padding:.55rem .7rem;border:1px solid var(--line-strong);border-radius:8px;font:inherit;text-align:right;background:#fff}
.ig-totals-row--input select{text-align:left}
.ig-totals-row--grand{border-top:1px solid var(--line-strong);padding-top:.7rem;margin-top:.1rem;font-size:1.02rem}
.ig-totals-row--grand strong{font-size:1.3rem;color:var(--brand-dark);font-family:var(--font-display)}
.ig-actions{display:flex;gap:.75rem;align-items:center;flex-wrap:wrap}
.ig-preview-frame{width:100%;height:760px;border:1px solid var(--line);border-radius:12px;background:#f8fafc}
@media(max-width:1200px){.ig-layout{grid-template-columns:1fr}.ig-preview-sticky{position:static}.ig-preview-frame{height:700px}}
@media(max-width:900px){.ig-two-col{grid-template-columns:1fr}.ig-fields--4{grid-template-columns:repeat(2,minmax(0,1fr))}.ig-template-picker{grid-template-columns:repeat(3,minmax(0,1fr))}.ig-bottom-grid{grid-template-columns:1fr}}
@media(max-width:640px){.ig-fields,.ig-fields--4{grid-template-columns:1fr}.ig-template-picker{grid-template-columns:repeat(2,minmax(0,1fr))}.ig-preview-frame{height:520px}}
</style>

<script>
(function () {
    const body = document.getElementById('ig-items-body');
    const addBtn = document.getElementById('ig-add-row');
    const subtotalEl = document.getElementById('ig-subtotal');
    const taxEl = document.getElementById('ig-tax');
    const totalEl = document.getElementById('ig-total');
    const discountEl = document.getElementById('discount');
    const taxPctEl = document.getElementById('tax_percent');
    const taxLabelEl = document.getElementById('tax_label');
    const taxLabelText = document.getElementById('ig-tax-label-text');
    const taxNameEl = document.getElementById('ig-tax-name');
    const currencyEl = document.getElementById('ig-currency');
    const form = document.getElementById('ig-form');
    const previewBtn = document.getElementById('ig-preview-btn');

    function currency() { return (currencyEl.value || '₹').trim() || '₹'; }
    function money(n) { return currency() + (Math.round((n + Number.EPSILON) * 100) / 100).toFixed(2); }
    function syncTaxLabel() {
        const label = (taxLabelEl.value || 'Tax').trim() || 'Tax';
        taxLabelText.textContent = label;
        taxNameEl.textContent = label;
        const opt = taxLabelEl.options[taxLabelEl.selectedIndex];
        if (opt && opt.dataset.zero === '1') { taxPctEl.value = '0'; }
    }

    function recalc() {
        let subtotal = 0;
        body.querySelectorAll('.ig-item-row').forEach(function (row) {
            const qty = parseFloat(row.querySelector('.ig-qty').value) || 0;
            const rate = parseFloat(row.querySelector('.ig-rate').value) || 0;
            const amt = qty * rate;
            subtotal += amt;
            row.querySelector('.ig-amount').textContent = money(amt);
        });
        const discount = Math.min(parseFloat(discountEl.value) || 0, subtotal);
        const taxPct = parseFloat(taxPctEl.value) || 0;
        const taxable = Math.max(subtotal - discount, 0);
        const tax = taxable * (taxPct / 100);
        const total = taxable + tax;
        subtotalEl.textContent = money(subtotal);
        taxEl.textContent = money(tax);
        totalEl.textContent = money(total);
    }

    function reindex() {
        body.querySelectorAll('.ig-item-row').forEach(function (row, i) {
            row.querySelectorAll('input').forEach(function (input) {
                input.name = input.name.replace(/items\[\d+\]/, 'items[' + i + ']');
            });
        });
    }

    addBtn.addEventListener('click', function () {
        const i = body.querySelectorAll('.ig-item-row').length;
        const tr = document.createElement('tr');
        tr.className = 'ig-item-row';
        tr.innerHTML = ''
            + '<td><input name="items[' + i + '][description]" required maxlength="200" placeholder="Item description"></td>'
            + '<td><input name="items[' + i + '][qty]" type="number" step="0.01" min="0.01" required value="1" class="ig-qty"></td>'
            + '<td><input name="items[' + i + '][rate]" type="number" step="0.01" min="0" required value="0" class="ig-rate"></td>'
            + '<td class="right ig-amount">0.00</td>'
            + '<td class="right"><button type="button" class="ig-remove" aria-label="Remove item" title="Remove">&times;</button></td>';
        body.appendChild(tr);
        recalc();
    });

    body.addEventListener('click', function (e) {
        const btn = e.target.closest('.ig-remove');
        if (!btn) return;
        const rows = body.querySelectorAll('.ig-item-row');
        if (rows.length <= 1) return;
        btn.closest('.ig-item-row').remove();
        reindex();
        recalc();
    });

    body.addEventListener('input', recalc);
    discountEl.addEventListener('input', recalc);
    taxPctEl.addEventListener('input', recalc);
    currencyEl.addEventListener('input', recalc);
    taxLabelEl.addEventListener('change', function () { syncTaxLabel(); recalc(); });
    const DRAFT_KEY = 'ig_free_invoice_draft_v1';
    const PRESET_KEY = 'ig_free_invoice_preset_v1';
    const CLIENTS_KEY = 'ig_free_invoice_clients_v1';
    const ITEMS_KEY = 'ig_free_invoice_items_v1';
    const SEQ_KEY = 'ig_free_invoice_seq_v1';
    const hasServerErrors = {{ isset($errors) && $errors->any() ? 'true' : 'false' }};

    function saveDraft() {
        try {
            const data = {};
            form.querySelectorAll('input, textarea, select').forEach(function (el) {
                if (!el.name || el.type === 'file' || el.type === 'submit' || el.type === 'button') return;
                if (el.type === 'radio') { if (el.checked) data[el.name] = el.value; return; }
                data[el.name] = el.value;
            });
            localStorage.setItem(DRAFT_KEY, JSON.stringify(data));
        } catch (e) {}
    }

    function restoreDraft() {
        if (hasServerErrors) return false;
        try {
            const raw = localStorage.getItem(DRAFT_KEY);
            if (!raw) return false;
            const data = JSON.parse(raw);
            if (!data || typeof data !== 'object') return false;

            // Restore simple fields first.
            form.querySelectorAll('input, textarea, select').forEach(function (el) {
                if (!el.name || el.type === 'file' || el.type === 'submit' || el.type === 'button') return;
                if (el.type === 'radio') return;
                if (!(el.name in data)) return;
                if (el.name.startsWith('items[')) return;
                el.value = data[el.name];
            });

            // Restore template.
            if (data.template) {
                const radio = form.querySelector('input[name="template"][value="' + CSS.escape(data.template) + '"]');
                if (radio) radio.checked = true;
            }

            // Restore items.
            const itemNames = Object.keys(data).filter(function (k) { return /^items\[\d+\]\[description\]$/.test(k); });
            if (itemNames.length) {
                body.innerHTML = '';
                itemNames.forEach(function (k, i) {
                    const idx = k.match(/^items\[(\d+)\]/)[1];
                    const tr = document.createElement('tr');
                    tr.className = 'ig-item-row';
                    tr.innerHTML = ''
                        + '<td><input name="items[' + i + '][description]" required maxlength="200" placeholder="Item description"></td>'
                        + '<td><input name="items[' + i + '][qty]" type="number" step="0.01" min="0.01" required value="1" class="ig-qty"></td>'
                        + '<td><input name="items[' + i + '][rate]" type="number" step="0.01" min="0" required value="0" class="ig-rate"></td>'
                        + '<td class="right ig-amount">0.00</td>'
                        + '<td class="right"><button type="button" class="ig-remove" aria-label="Remove item" title="Remove">&times;</button></td>';
                    body.appendChild(tr);
                    tr.querySelector('[name="items[' + i + '][description]"]').value = data['items[' + idx + '][description]'] || '';
                    tr.querySelector('[name="items[' + i + '][qty]"]').value = data['items[' + idx + '][qty]'] || '1';
                    tr.querySelector('[name="items[' + i + '][rate]"]').value = data['items[' + idx + '][rate]'] || '0';
                });
            }
            return true;
        } catch (e) { return false; }
    }

    function applyPreset() {
        try {
            const raw = localStorage.getItem(PRESET_KEY);
            if (!raw) return false;
            const p = JSON.parse(raw);
            if (!p || typeof p !== 'object') return false;
            ['seller_name','seller_email','seller_phone','seller_address','seller_gstin','currency','tax_label','notes'].forEach(function (k) {
                if (p[k] !== undefined) {
                    const el = form.querySelector('[name="' + k + '"]');
                    if (el) el.value = p[k];
                }
            });
            return true;
        } catch (e) { return false; }
    }

    const restored = restoreDraft();
    if (!restored) { applyPreset(); }
    syncTaxLabel();
    recalc();

    form.addEventListener('input', function () { saveDraft(); recalc(); });
    form.addEventListener('change', function () { saveDraft(); });

    document.getElementById('ig-reset-draft').addEventListener('click', function () {
        localStorage.removeItem(DRAFT_KEY);
        window.location.href = '{{ route('tools.invoice-generator') }}';
    });

    document.getElementById('ig-save-preset').addEventListener('click', function () {
        const preset = {};
        ['seller_name','seller_email','seller_phone','seller_address','seller_gstin','currency','tax_label','notes'].forEach(function (k) {
            const el = form.querySelector('[name="' + k + '"]');
            if (el) preset[k] = el.value;
        });
        localStorage.setItem(PRESET_KEY, JSON.stringify(preset));
        this.textContent = 'Preset saved';
        const btn = this;
        setTimeout(function(){ btn.textContent = 'Save business preset'; }, 1500);
    });

    function loadClients() {
        try { return JSON.parse(localStorage.getItem(CLIENTS_KEY) || '[]') || []; } catch (e) { return []; }
    }
    function saveClients(list) {
        localStorage.setItem(CLIENTS_KEY, JSON.stringify(list.slice(0, 20)));
    }
    document.getElementById('ig-save-client').addEventListener('click', function () {
        const client = {};
        ['client_name','client_email','client_phone','client_address','client_gstin'].forEach(function (k) {
            const el = form.querySelector('[name="' + k + '"]'); if (el) client[k] = el.value;
        });
        if (!client.client_name) { alert('Enter client name first.'); return; }
        const list = loadClients().filter(function (c) { return c.client_name !== client.client_name; });
        list.unshift(client);
        saveClients(list);
        this.textContent = 'Client saved';
        const btn = this; setTimeout(function(){ btn.textContent = 'Save client'; }, 1500);
    });
    document.getElementById('ig-load-client').addEventListener('click', function () {
        const list = loadClients();
        if (!list.length) { alert('No saved clients yet. Fill client details and click Save client.'); return; }
        const names = list.map(function (c, i) { return (i + 1) + '. ' + c.client_name; }).join('\n');
        const pick = prompt('Select client number:\n' + names, '1');
        const idx = parseInt(pick || '', 10) - 1;
        if (!list[idx]) return;
        Object.keys(list[idx]).forEach(function (k) {
            const el = form.querySelector('[name="' + k + '"]'); if (el) el.value = list[idx][k];
        });
        saveDraft(); recalc();
    });

    function readItems() {
        return Array.prototype.map.call(body.querySelectorAll('.ig-item-row'), function (row) {
            return {
                description: row.querySelector('[name*="[description]"]').value || '',
                qty: row.querySelector('[name*="[qty]"]').value || '1',
                rate: row.querySelector('[name*="[rate]"]').value || '0'
            };
        }).filter(function (it) { return it.description || parseFloat(it.rate) > 0; });
    }
    function loadItemSets() {
        try { return JSON.parse(localStorage.getItem(ITEMS_KEY) || '[]') || []; } catch (e) { return []; }
    }
    document.getElementById('ig-save-items').addEventListener('click', function () {
        const items = readItems();
        if (!items.length) { alert('Add at least one item first.'); return; }
        const name = prompt('Name for this item set (e.g. Website package):', items[0].description || 'My items');
        if (!name) return;
        const list = loadItemSets().filter(function (s) { return s.name !== name; });
        list.unshift({ name: name, items: items });
        localStorage.setItem(ITEMS_KEY, JSON.stringify(list.slice(0, 20)));
        this.textContent = 'Items saved';
        const btn = this; setTimeout(function(){ btn.textContent = 'Save items'; }, 1500);
    });
    document.getElementById('ig-load-items').addEventListener('click', function () {
        const list = loadItemSets();
        if (!list.length) { alert('No saved item sets yet.'); return; }
        const names = list.map(function (s, i) { return (i + 1) + '. ' + s.name + ' (' + s.items.length + ' items)'; }).join('\n');
        const pick = prompt('Load item set number:\n' + names, '1');
        const idx = parseInt(pick || '', 10) - 1;
        if (!list[idx]) return;
        body.innerHTML = '';
        list[idx].items.forEach(function (item, i) {
            const tr = document.createElement('tr');
            tr.className = 'ig-item-row';
            tr.innerHTML = ''
                + '<td><input name="items[' + i + '][description]" required maxlength="200" placeholder="Item description"></td>'
                + '<td><input name="items[' + i + '][qty]" type="number" step="0.01" min="0.01" required value="1" class="ig-qty"></td>'
                + '<td><input name="items[' + i + '][rate]" type="number" step="0.01" min="0" required value="0" class="ig-rate"></td>'
                + '<td class="right ig-amount">0.00</td>'
                + '<td class="right"><button type="button" class="ig-remove" aria-label="Remove item" title="Remove">&times;</button></td>';
            body.appendChild(tr);
            tr.querySelector('[name="items[' + i + '][description]"]').value = item.description || '';
            tr.querySelector('[name="items[' + i + '][qty]"]').value = item.qty || '1';
            tr.querySelector('[name="items[' + i + '][rate]"]').value = item.rate || '0';
        });
        saveDraft(); recalc();
    });

    document.getElementById('ig-next-number').addEventListener('click', function () {
        const el = form.querySelector('[name="invoice_number"]');
        const cur = (el.value || '').trim();
        const m = cur.match(/^(.*?)(\d+)(\D*)$/);
        if (m) {
            const next = String(parseInt(m[2], 10) + 1).padStart(m[2].length, '0');
            el.value = m[1] + next + m[3];
        } else {
            el.value = cur ? cur + '-2' : 'INV-001';
        }
        try { localStorage.setItem(SEQ_KEY, el.value); } catch(e) {}
        saveDraft();
    });

    function shareSummary() {
        const inv = (form.querySelector('[name="invoice_number"]').value || 'Invoice').trim();
        const client = (form.querySelector('[name="client_name"]').value || 'Customer').trim();
        const seller = (form.querySelector('[name="seller_name"]').value || '').trim();
        const due = (form.querySelector('[name="due_date"]').value || '').trim();
        const total = totalEl.textContent || '';
        let msg = 'Invoice ' + inv + ' from ' + seller + ' for ' + client + '. Total: ' + total + '.';
        if (due) msg += ' Due: ' + due + '.';
        msg += ' Generated via appixen.com';
        return msg;
    }

    document.getElementById('ig-whatsapp-share').addEventListener('click', async function () {
        const btn = this;
        const msg = shareSummary();
        const original = btn.textContent;
        btn.textContent = 'Preparing PDF...';
        btn.disabled = true;
        try {
            const formData = new FormData(form);
            // Ensure selected template and current values are included (they are in the form).
            const res = await fetch('{{ route('tools.invoice-generator.generate') }}', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) throw new Error('PDF generation failed');
            const blob = await res.blob();
            const inv = (form.querySelector('[name="invoice_number"]').value || 'invoice').trim() || 'invoice';
            const fileName = inv.replace(/[^A-Za-z0-9._-]+/g, '-') + '.pdf';
            const file = new File([blob], fileName, { type: 'application/pdf' });

            if (navigator.canShare && navigator.canShare({ files: [file] })) {
                await navigator.share({
                    title: 'Invoice ' + inv,
                    text: msg,
                    files: [file]
                });
            } else {
                // Fallback: download PDF, then open WhatsApp with text.
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url; a.download = fileName;
                document.body.appendChild(a); a.click(); a.remove();
                URL.revokeObjectURL(url);
                window.open('https://wa.me/?text=' + encodeURIComponent(msg + '\n\n(PDF downloaded — please attach it in WhatsApp.)'), '_blank', 'noopener');
            }
        } catch (e) {
            if (e && e.name === 'AbortError') return;
            window.open('https://wa.me/?text=' + encodeURIComponent(msg), '_blank', 'noopener');
        } finally {
            btn.textContent = original;
            btn.disabled = false;
        }
    });

    document.getElementById('ig-email-share').addEventListener('click', async function () {
        const btn = this;
        const original = btn.textContent;
        btn.textContent = 'Preparing PDF...';
        btn.disabled = true;
        try {
            const formData = new FormData(form);
            const res = await fetch('{{ route('tools.invoice-generator.generate') }}', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) throw new Error('PDF generation failed');
            const blob = await res.blob();
            const inv = (form.querySelector('[name="invoice_number"]').value || 'invoice').trim() || 'invoice';
            const fileName = inv.replace(/[^A-Za-z0-9._-]+/g, '-') + '.pdf';
            const file = new File([blob], fileName, { type: 'application/pdf' });

            if (navigator.canShare && navigator.canShare({ files: [file] })) {
                await navigator.share({ title: 'Invoice ' + inv, text: shareSummary(), files: [file] });
            } else {
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url; a.download = fileName;
                document.body.appendChild(a); a.click(); a.remove();
                URL.revokeObjectURL(url);
                const subject = 'Invoice ' + inv;
                const body = shareSummary() + '\n\nPDF downloaded — please attach it to this email.';
                const email = (form.querySelector('[name="client_email"]').value || '').trim();
                window.location.href = 'mailto:' + encodeURIComponent(email) + '?subject=' + encodeURIComponent(subject) + '&body=' + encodeURIComponent(body);
            }
        } catch (e) {
            if (e && e.name === 'AbortError') return;
            const inv = (form.querySelector('[name="invoice_number"]').value || 'Invoice').trim();
            const email = (form.querySelector('[name="client_email"]').value || '').trim();
            window.location.href = 'mailto:' + encodeURIComponent(email) + '?subject=' + encodeURIComponent('Invoice ' + inv) + '&body=' + encodeURIComponent(shareSummary());
        } finally {
            btn.textContent = original;
            btn.disabled = false;
        }
    });

    // Refresh preview when template changes.
    form.querySelectorAll('input[name="template"]').forEach(function (r) {
        r.addEventListener('change', function () { previewBtn.click(); });
    });

    // Auto-load preview on first paint with sample data.
    window.addEventListener('load', function () {
        if (previewBtn && form) {
            previewBtn.click();
        }
    });
})();
</script>

<script>
    document.addEventListener('alpine:init', function () {
        document.documentElement.classList.add('alpine-ready');
    });
</script>
@include('partials.cookie-consent')
</body>
</html>
