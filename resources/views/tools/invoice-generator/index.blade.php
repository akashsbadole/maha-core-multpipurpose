<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Free online invoice generator. Create professional GST-ready invoices as PDF in seconds. No signup required. Powered by appixen.com.">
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
        <section class="lp-section" style="padding-top:2.5rem">
            <p style="margin:0 0 .5rem;font-size:.8rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--brand)">Free tool</p>
            <h1 style="font-size:clamp(1.8rem,3.5vw,2.6rem);font-weight:800;letter-spacing:-.03em;margin:0 0 .6rem">Online Invoice Generator</h1>
            <p style="color:var(--muted);max-width:46rem;margin:0 0 1.5rem;font-size:1.02rem">Create a professional invoice PDF in seconds. No signup, no watermark lock-in — just fill details and download. Powered by <strong>appixen.com</strong>.</p>

            @if (isset($errors) && $errors->any())
                <div class="lp-error" style="max-width:none">
                    <strong>Please fix the following:</strong>
                    <ul style="margin:.5rem 0 0;padding-left:1.2rem">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="post" action="{{ route('tools.invoice-generator.generate') }}" class="ig-form" target="_blank">
                @csrf

                <div class="ig-grid">
                    <div class="ig-card">
                        <h2 class="ig-card-title">From (your business)</h2>
                        <div class="ig-fields">
                            <label class="ig-field"><span>Business / your name *</span><input name="seller_name" required maxlength="120" value="{{ old('seller_name') }}" placeholder="e.g. Shree Traders"></label>
                            <label class="ig-field"><span>Email</span><input name="seller_email" type="email" maxlength="120" value="{{ old('seller_email') }}" placeholder="you@example.com"></label>
                            <label class="ig-field"><span>Phone</span><input name="seller_phone" maxlength="40" value="{{ old('seller_phone') }}" placeholder="+91 98765 43210"></label>
                            <label class="ig-field"><span>GSTIN (optional)</span><input name="seller_gstin" maxlength="30" value="{{ old('seller_gstin') }}" placeholder="22AAAAA0000A1Z5"></label>
                            <label class="ig-field ig-field--full"><span>Address</span><textarea name="seller_address" rows="2" maxlength="500" placeholder="Street, city, state, PIN">{{ old('seller_address') }}</textarea></label>
                        </div>
                    </div>

                    <div class="ig-card">
                        <h2 class="ig-card-title">Bill to (client)</h2>
                        <div class="ig-fields">
                            <label class="ig-field"><span>Client name *</span><input name="client_name" required maxlength="120" value="{{ old('client_name') }}" placeholder="e.g. Rahul Patil"></label>
                            <label class="ig-field"><span>Email</span><input name="client_email" type="email" maxlength="120" value="{{ old('client_email') }}" placeholder="client@example.com"></label>
                            <label class="ig-field"><span>Phone</span><input name="client_phone" maxlength="40" value="{{ old('client_phone') }}" placeholder="+91 9xxxx xxxxx"></label>
                            <label class="ig-field"><span>GSTIN (optional)</span><input name="client_gstin" maxlength="30" value="{{ old('client_gstin') }}" placeholder="Client GSTIN"></label>
                            <label class="ig-field ig-field--full"><span>Address</span><textarea name="client_address" rows="2" maxlength="500" placeholder="Client address">{{ old('client_address') }}</textarea></label>
                        </div>
                    </div>
                </div>

                <div class="ig-card" style="margin-top:1rem">
                    <h2 class="ig-card-title">Invoice details</h2>
                    <div class="ig-fields ig-fields--4">
                        <label class="ig-field"><span>Invoice number</span><input name="invoice_number" maxlength="60" value="{{ old('invoice_number', $defaults['invoice_number']) }}"></label>
                        <label class="ig-field"><span>Issue date</span><input name="issue_date" type="date" value="{{ old('issue_date', $defaults['issue_date']) }}"></label>
                        <label class="ig-field"><span>Due date</span><input name="due_date" type="date" value="{{ old('due_date', $defaults['due_date']) }}"></label>
                        <label class="ig-field"><span>Currency symbol</span><input name="currency" maxlength="8" value="{{ old('currency', $defaults['currency']) }}" placeholder="₹"></label>
                    </div>
                </div>

                <div class="ig-card" style="margin-top:1rem">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;margin-bottom:.75rem">
                        <h2 class="ig-card-title" style="margin:0">Items</h2>
                        <button type="button" class="btn secondary" id="ig-add-row">+ Add item</button>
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
                                @php
                                    $oldItems = old('items', [
                                        ['description' => 'Service / product', 'qty' => '1', 'rate' => '1000'],
                                    ]);
                                @endphp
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

                    <div class="ig-totals">
                        <div class="ig-totals-row"><span>Subtotal</span><strong id="ig-subtotal">0.00</strong></div>
                        <div class="ig-totals-row ig-totals-row--input">
                            <label for="discount">Discount</label>
                            <input id="discount" name="discount" type="number" step="0.01" min="0" value="{{ old('discount', $defaults['discount']) }}">
                        </div>
                        <div class="ig-totals-row ig-totals-row--input">
                            <label for="tax_percent">Tax (%)</label>
                            <input id="tax_percent" name="tax_percent" type="number" step="0.01" min="0" max="100" value="{{ old('tax_percent', $defaults['tax_percent']) }}">
                        </div>
                        <div class="ig-totals-row"><span>Tax amount</span><strong id="ig-tax">0.00</strong></div>
                        <div class="ig-totals-row ig-totals-row--grand"><span>Total</span><strong id="ig-total">0.00</strong></div>
                    </div>
                </div>

                <div class="ig-grid" style="margin-top:1rem">
                    <div class="ig-card">
                        <h2 class="ig-card-title">Notes / terms</h2>
                        <label class="ig-field"><span class="visually-hidden">Notes</span>
                            <textarea name="notes" rows="4" maxlength="2000" placeholder="Payment terms, bank details, thank you note...">{{ old('notes') }}</textarea>
                        </label>
                    </div>
                    <div class="ig-card">
                        <h2 class="ig-card-title">Template</h2>
                        <div class="ig-template-picker">
                            @foreach ($templates as $tpl)
                                <label class="ig-template-option">
                                    <input type="radio" name="template" value="{{ $tpl }}" {{ old('template', $defaults['template']) === $tpl ? 'checked' : '' }}>
                                    <span class="ig-template-name">{{ ucfirst($tpl) }}</span>
                                    <span class="ig-template-desc">
                                        @if ($tpl === 'classic') Clean business layout
                                        @elseif ($tpl === 'modern') Bold header with accent color
                                        @else Simple &amp; compact
                                        @endif
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <p class="muted" style="margin:1rem 0 0;font-size:.85rem">The PDF will include a small “Powered by appixen.com” footer.</p>
                    </div>
                </div>

                <div style="margin-top:1.25rem;display:flex;gap:.75rem;align-items:center;flex-wrap:wrap">
                    <button type="submit" class="btn lp-btn lp-btn-primary">Generate PDF invoice</button>
                    <span class="muted" style="font-size:.88rem">Free. No account needed. PDF opens in a new tab.</span>
                </div>
            </form>
        </section>
    </div>
</main>

<footer class="lp-footer">
    <div class="lp-container">
        <div class="lp-footer-bottom">
            <span>{{ __('landing.copyright', ['year' => date('Y'), 'name' => config('app.name')]) }}</span>
            <span class="lp-footer-brand">Free invoice tool powered by <strong>appixen.com</strong></span>
        </div>
    </div>
</footer>

<style>
.ig-form{margin-top:1.25rem}
.ig-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem}
.ig-card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:1.25rem;box-shadow:var(--shadow-sm)}
.ig-card-title{font-size:1rem;font-weight:800;margin:0 0 .9rem;letter-spacing:-.01em}
.ig-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.85rem}
.ig-fields--4{grid-template-columns:repeat(4,minmax(0,1fr))}
.ig-field{display:flex;flex-direction:column;gap:.35rem;min-width:0}
.ig-field > span{font-weight:700;font-size:.86rem;color:var(--text)}
.ig-field input,.ig-field textarea,.ig-field select{padding:.65rem .8rem;border:1px solid var(--line-strong);border-radius:10px;font:inherit;font-size:.93rem;color:var(--text);background:#fff;width:100%;box-sizing:border-box}
.ig-field input:focus,.ig-field textarea:focus{outline:none;border-color:var(--brand);box-shadow:0 0 0 3px var(--ring)}
.ig-field--full{grid-column:1 / -1}
.ig-items-table{width:100%;border-collapse:collapse}
.ig-items-table th{font-size:.78rem;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);text-align:left;padding:.55rem .5rem;border-bottom:1px solid var(--line)}
.ig-items-table td{padding:.45rem .35rem;vertical-align:middle;border-bottom:1px solid #F2F4F7}
.ig-items-table input{width:100%;padding:.6rem .65rem;border:1px solid var(--line-strong);border-radius:8px;font:inherit;font-size:.92rem;box-sizing:border-box}
.ig-items-table input:focus{outline:none;border-color:var(--brand);box-shadow:0 0 0 3px var(--ring)}
.ig-amount{font-weight:700;color:var(--text);padding-right:.5rem;white-space:nowrap}
.ig-remove{border:0;background:none;color:#98A2B3;font-size:1.4rem;line-height:1;cursor:pointer;padding:.25rem .4rem;border-radius:8px}
.ig-remove:hover{color:#B42318;background:#FEF3F2}
.ig-totals{max-width:340px;margin:1rem 0 0 auto;display:grid;gap:.55rem}
.ig-totals-row{display:flex;align-items:center;justify-content:space-between;gap:1rem;font-size:.94rem}
.ig-totals-row--input label{font-weight:600;color:var(--muted);font-size:.9rem}
.ig-totals-row--input input{width:140px;padding:.55rem .7rem;border:1px solid var(--line-strong);border-radius:8px;font:inherit;text-align:right}
.ig-totals-row--grand{border-top:1px solid var(--line);padding-top:.65rem;margin-top:.15rem;font-size:1.05rem}
.ig-totals-row--grand strong{font-size:1.25rem;color:var(--brand-dark);font-family:var(--font-display)}
.ig-template-picker{display:grid;gap:.65rem}
.ig-template-option{display:flex;align-items:flex-start;gap:.75rem;padding:.85rem 1rem;border:1px solid var(--line-strong);border-radius:12px;cursor:pointer;background:#FCFCFD}
.ig-template-option:has(input:checked){border-color:var(--brand);background:var(--brand-soft);box-shadow:0 0 0 3px var(--ring)}
.ig-template-option input{margin-top:.2rem}
.ig-template-name{font-weight:800;color:var(--text);display:block}
.ig-template-desc{display:block;color:var(--muted);font-size:.84rem;margin-top:.1rem}
@media(max-width:900px){.ig-grid{grid-template-columns:1fr}.ig-fields--4{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:640px){.ig-fields,.ig-fields--4{grid-template-columns:1fr}.ig-totals{max-width:none}}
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

    function money(n) { return (Math.round((n + Number.EPSILON) * 100) / 100).toFixed(2); }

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
    recalc();
})();
</script>
@include('partials.calculator-footer')

<script>
    document.addEventListener('alpine:init', function () {
        document.documentElement.classList.add('alpine-ready');
    });
</script>
@include('partials.cookie-consent')
</body>
</html>
