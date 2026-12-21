@extends('layouts.app')
@section('title', __('messages.new_invoice'))
@section('content')
<h1>{{ __('messages.new_invoice') }}</h1>

@php $missingBiz = app(\App\Tenancy\TenantContext::class)->get()?->missingInvoiceProfileFields() ?? []; @endphp
@if (!empty($missingBiz))
    <div class="card" style="border-color:#f5c2c7;background:#fff5f5;margin-bottom:1rem">
        <strong>Complete business profile for better invoices:</strong>
        <span class="muted">{{ implode(', ', $missingBiz) }} missing.</span>
        <a href="{{ route('settings.edit') }}">Update settings</a>
    </div>
@endif

<form class="card" method="post" action="{{ route('invoices.store') }}">
    @csrf
    @error('invoice')<p class="bad" role="alert">{{ $message }}</p>@enderror
    <div class="row">
        <div>
            <label for="party_id">{{ __('messages.customer') }}</label>
            <select id="party_id" name="party_id" required>
                <option value="">—</option>
                @foreach ($parties as $p)
                    <option value="{{ $p->id }}" data-state-code="{{ $p->state_code ?: ($p->gstin ? substr($p->gstin, 0, 2) : '') }}" @selected((int) old('party_id', $selected) === $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="document_type">Document type</label>
            <select id="document_type" name="document_type">
                @foreach (['invoice' => 'Tax Invoice', 'estimate' => 'Estimate / Quotation', 'proforma' => 'Proforma Invoice'] as $val => $label)
                    <option value="{{ $val }}" @selected(old('document_type', 'invoice') === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="issue_date">{{ __('messages.issue_date') }}</label>
            <input id="issue_date" type="date" name="issue_date" value="{{ old('issue_date', now()->toDateString()) }}" required>
        </div>
        <div>
            <label for="due_date">{{ __('messages.due_date') }}</label>
            <input id="due_date" type="date" name="due_date" value="{{ old('due_date', now()->addDays(15)->toDateString()) }}">
        </div>
    </div>

    <div class="row">
        <div>
            <label for="place_of_supply_code">{{ __('messages.place_of_supply') }}</label>
            <select id="place_of_supply_code" name="place_of_supply_code">
                <option value="">—</option>
                @foreach ($states as $code => $state)
                    <option value="{{ $code }}" @selected(old('place_of_supply_code', $defaultPlaceOfSupply) === $code)>{{ $state }} ({{ $code }})</option>
                @endforeach
            </select>
            @error('place_of_supply_code')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div style="align-self:end">
            <label style="display:flex;gap:.5rem;align-items:center"><input type="checkbox" name="reverse_charge" value="1" style="width:auto" @checked(old('reverse_charge'))> {{ __('messages.reverse_charge') }}</label>
        </div>
    </div>

    <label for="tax_inclusive" style="display:flex;gap:.5rem;align-items:center">
        <input id="tax_inclusive" type="checkbox" name="tax_inclusive" value="1" style="width:auto" @checked((bool) old('tax_inclusive'))>
        {{ __('messages.tax_inclusive') }}
    </label>
    <label for="theme">{{ __('messages.invoice_theme') }}</label>
    <select id="theme" name="theme">
        @foreach (['default', 'minimal', 'colorful', 'modern', 'driving-school', 'composition'] as $t)
            <option value="{{ $t }}" @selected(old('theme', $defaultTheme) === $t)>{{ __('messages.invoice_theme_' . $t) }}</option>
        @endforeach
    </select>

    @php
        $showDetailedDefault = in_array(old('theme', $defaultTheme), ['driving-school', 'composition'], true);
    @endphp
    <label id="detailed-toggle-label" for="show_detailed_columns" style="display:flex;gap:.5rem;align-items:center;margin-top:.5rem;{{ $showDetailedDefault ? '' : 'display:none' }}">
        <input id="show_detailed_columns" type="checkbox" name="show_detailed_columns" value="1" style="width:auto" @checked(old('show_detailed_columns', $showDetailedDefault ? '1' : ''))>
        {{ __('messages.show_detailed_columns') }}
    </label>

    <div class="table-scroll" style="margin-top:1rem">
        <table id="lines"><caption class="visually-hidden">{{ __('messages.invoice_lines') }}</caption>
            <thead>
            <tr>
                <th scope="col" style="min-width:180px">{{ __('messages.item_description') }}</th><th scope="col">{{ __('messages.hsn_sac') }}</th><th scope="col">{{ __('messages.qty') }}</th><th scope="col" class="detailed-col">{{ __('messages.unit') }}</th><th scope="col" class="detailed-col">{{ __('messages.rate') }}</th><th scope="col" class="detailed-col">{{ __('messages.mrp') }}</th>
                <th scope="col">{{ __('messages.gst_percent') }}</th><th scope="col" class="right">{{ __('messages.taxable_value') }}</th><th scope="col" class="right">{{ __('messages.tax') }}</th><th scope="col"><span class="visually-hidden">{{ __('messages.actions') }}</span></th>
            </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
    <div class="actions" style="gap:.75rem;align-items:end;flex-wrap:wrap">
        <button type="button" id="addLine" class="btn secondary">+ {{ __('messages.add_line') }}</button>
        @if (!empty($itemPresets) && $itemPresets->count())
            <div style="min-width:260px">
                <label for="itemPreset">Item preset</label>
                <select id="itemPreset">
                    <option value="">Select saved item...</option>
                    @foreach ($itemPresets as $it)
                        <option value="{{ $it->id }}"
                            data-description="{{ e($it->description ?: $it->name) }}"
                            data-hsn="{{ e($it->hsn_sac_code ?? '') }}"
                            data-unit="{{ e($it->unit ?? 'nos') }}"
                            data-rate="{{ \App\Support\Money::fromPaise($it->rate_paise) }}"
                            data-gst="{{ $it->gst_percent }}">
                            {{ $it->name }} (₹{{ \App\Support\Money::fromPaise($it->rate_paise) }})
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="button" id="applyItemPreset" class="btn secondary">Add preset to line</button>
        @endif
        @can('settings.manage')
            <a class="btn secondary" href="{{ route('items.index') }}">Manage items</a>
        @endcan
    </div>

    <table class="totals" aria-live="polite" role="status">
        <tr><th scope="row">{{ __('messages.subtotal') }}</th><td class="right" id="t-sub">0.00</td></tr>
        <tr><th scope="row">{{ __('messages.tax') }}</th><td class="right" id="t-tax">0.00</td></tr>
        <tr><th scope="row"><strong>{{ __('messages.total') }}</strong></th><td class="right"><strong id="t-total">0.00</strong></td></tr>
    </table>

    <label for="notes">{{ __('messages.notes') }}</label>
    <textarea id="notes" name="notes" rows="2" maxlength="500">{{ old('notes') }}</textarea>

    <div class="actions">
        <button class="btn">{{ __('messages.create_invoice') }}</button>
        <a class="btn secondary" href="{{ route('invoices.index') }}">{{ __('messages.cancel') }}</a>
    </div>
</form>

<script>
(function () {
    const GST = @json(\App\Support\InvoiceCalculator::ALLOWED_GST);
    const hsnRequired = @json($gstRegistered);
    const initial = Object.values({{ \Illuminate\Support\Js::from(old('lines', [['description' => '', 'qty' => '1', 'rate' => '', 'gst_rate' => '0']])) }});
    const tbody = document.querySelector('#lines tbody');
    let idx = 0;

    const esc = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
    const fmt = (paise) => (paise / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function addRow(v) {
        const i = idx++;
        const tr = document.createElement('tr');
        tr.innerHTML =
            '<td><input aria-label="' + esc(@json(__('messages.item_description'))) + ' ' + (i + 1) + '" name="lines[' + i + '][description]" value="' + esc(v.description) + '" required maxlength="200"></td>' +
            '<td><input aria-label="' + esc(@json(__('messages.hsn_sac'))) + ' ' + (i + 1) + '" name="lines[' + i + '][hsn_sac_code]" value="' + esc(v.hsn_sac_code) + '" inputmode="numeric" pattern="\\d{4}(\\d{2}){0,2}" maxlength="8"></td>' +
            '<td><input aria-label="' + esc(@json(__('messages.quantity'))) + ' ' + (i + 1) + '" class="num" name="lines[' + i + '][qty]" type="number" step="0.001" min="0.001" value="' + esc(v.qty) + '" required></td>' +
            '<td class="detailed-col"><input aria-label="' + esc(@json(__('messages.unit'))) + ' ' + (i + 1) + '" name="lines[' + i + '][unit]" value="' + esc(v.unit ?? 'Nos') + '" maxlength="20"></td>' +
            '<td class="detailed-col"><input aria-label="' + esc(@json(__('messages.rate'))) + ' ' + (i + 1) + '" class="num" name="lines[' + i + '][rate]" type="number" step="0.01" min="0" value="' + esc(v.rate) + '" required></td>' +
            '<td class="detailed-col"><input aria-label="' + esc(@json(__('messages.mrp'))) + ' ' + (i + 1) + '" class="num" name="lines[' + i + '][mrp_paise]" type="number" step="0.01" min="0" value="' + esc(v.mrp_paise !== undefined ? (v.mrp_paise / 100).toFixed(2) : '') + '" placeholder="MRP"></td>' +
            '<td><select aria-label="' + esc(@json(__('messages.gst_rate'))) + ' ' + (i + 1) + '" name="lines[' + i + '][gst_rate]">' +
            GST.map(function (g) { return '<option value="' + g + '"' + (String(v.gst_rate) === g ? ' selected' : '') + '>' + g + '%</option>'; }).join('') +
            '</select></td>' +
            '<td class="amt right">0.00</td><td class="line-tax right">0.00</td>' +
            '<td><button type="button" class="btn link rm" aria-label="' + esc(@json(__('messages.remove_line'))) + '">✕</button></td>';
        const hsnInput = tr.querySelector('[name$="[hsn_sac_code]"]');
        const gstSelect = tr.querySelector('select');
        const syncHsnRequirement = () => { hsnInput.required = hsnRequired && Number(gstSelect.value) > 0; };
        gstSelect.addEventListener('change', syncHsnRequirement);
        syncHsnRequirement();
        tbody.appendChild(tr);
        recalc();
    }

    function recalc() {
        const inclusiveEl = document.getElementById('tax_inclusive');
        const inclusive = inclusiveEl ? inclusiveEl.checked : false;
        let sub = 0, tax = 0;
        tbody.querySelectorAll('tr').forEach(function (tr) {
            const qty = parseFloat(tr.querySelector('[name$="[qty]"]').value) || 0;
            const rate = parseFloat(tr.querySelector('[name$="[rate]"]').value) || 0;
            const gst = parseFloat(tr.querySelector('select').value) || 0;
            const gross = Math.round(qty * Math.round(rate * 100));
            let amount, lineTax;
            if (inclusive) {
                lineTax = Math.round(gross * gst / (100 + gst));
                amount = gross - lineTax;
            } else {
                amount = gross;
                lineTax = Math.round(amount * gst / 100);
            }
            tr.querySelector('.amt').textContent = fmt(amount);
            tr.querySelector('.line-tax').textContent = fmt(lineTax);
            sub += amount;
            tax += lineTax;
        });
        document.getElementById('t-sub').textContent = fmt(sub);
        document.getElementById('t-tax').textContent = fmt(tax);
        document.getElementById('t-total').textContent = fmt(sub + tax);
    }

    document.getElementById('addLine').addEventListener('click', function () {
        addRow({ description: '', qty: '1', rate: '', gst_rate: '0' });
    });
    const taxEl = document.getElementById('tax_inclusive');
    if (taxEl) taxEl.addEventListener('change', recalc);
    document.getElementById('party_id').addEventListener('change', function () {
        const state = this.selectedOptions[0]?.dataset.stateCode;
        if (state && document.querySelector('#place_of_supply_code option[value="' + state + '"]')) {
            document.getElementById('place_of_supply_code').value = state;
        }
    });
    tbody.addEventListener('input', recalc);
    tbody.addEventListener('change', recalc);
    tbody.addEventListener('click', function (e) {
        if (!e.target.classList.contains('rm')) return;
        if (tbody.querySelectorAll('tr').length > 1) {
            const row = e.target.closest('tr');
            const prev = row.previousElementSibling;
            row.remove();
            recalc();
            const target = document.getElementById('addLine') || (prev ? prev.querySelector('.rm') : null);
            if (target) target.focus();
        }
    });

    function updateDetailedVisibility() {
        const theme = document.getElementById('theme').value;
        const isDetailedTheme = theme === 'driving-school' || theme === 'composition';
        const label = document.getElementById('detailed-toggle-label');
        const checkbox = document.getElementById('show_detailed_columns');
        const detailedCols = document.querySelectorAll('.detailed-col');
        const show = isDetailedTheme && (checkbox ? checkbox.checked : false);
        if (label) label.style.display = isDetailedTheme ? 'flex' : 'none';
        detailedCols.forEach(function (td) { td.style.display = show ? '' : 'none'; });
    }

    document.getElementById('theme').addEventListener('change', updateDetailedVisibility);
    const cb = document.getElementById('show_detailed_columns');
    if (cb) cb.addEventListener('change', updateDetailedVisibility);
    updateDetailedVisibility();

    initial.forEach(addRow);
})();
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.getElementById('applyItemPreset');
    const sel = document.getElementById('itemPreset');
    if (!btn || !sel) return;
    btn.addEventListener('click', function () {
        const opt = sel.options[sel.selectedIndex];
        if (!opt || !opt.value) return;
        const rows = document.querySelectorAll('#lines tr');
        let row = rows[rows.length - 1];
        const desc = row ? row.querySelector('input[name*="[description]"]') : null;
        if (desc && desc.value.trim() !== '') {
            document.getElementById('addLine').click();
            const rows2 = document.querySelectorAll('#lines tr');
            row = rows2[rows2.length - 1];
        }
        if (!row) return;
        const set = (name, val) => { const el = row.querySelector(`[name*="[${name}]"]`); if (el) { el.value = val; el.dispatchEvent(new Event('input', {bubbles:true})); el.dispatchEvent(new Event('change', {bubbles:true})); } };
        set('description', opt.dataset.description || '');
        set('hsn_sac_code', opt.dataset.hsn || '');
        set('unit', opt.dataset.unit || 'nos');
        set('rate', opt.dataset.rate || '0');
        set('gst_percent', opt.dataset.gst || '0');
    });
});
</script>
@endsection
