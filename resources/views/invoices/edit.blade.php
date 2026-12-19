@extends('layouts.app')
@section('title', __('messages.edit_invoice'))
@section('content')
<h1>{{ __('messages.edit_invoice') }} — {{ $invoice->number }}</h1>

@if ($invoice->paid_paise > 0)
    <p class="muted">{{ __('messages.paid_invoice_edit_hint') }}</p>
@endif

<form class="card" method="post" action="{{ route('invoices.update', $invoice) }}">
    @csrf
    @method('PUT')
    @error('invoice')<p class="bad" role="alert">{{ $message }}</p>@enderror
    <div class="row">
        <div>
            <label for="party_id">{{ __('messages.customer') }}</label>
            <select id="party_id" name="party_id" required>
                <option value="">—</option>
                @foreach ($parties as $p)
                    <option value="{{ $p->id }}" data-state-code="{{ $p->state_code ?: ($p->gstin ? substr($p->gstin, 0, 2) : '') }}" @selected((int) old('party_id', $selected ?? $invoice->party_id) === $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="issue_date">{{ __('messages.issue_date') }}</label>
            <input id="issue_date" type="date" name="issue_date" value="{{ old('issue_date', $invoice->issue_date->toDateString()) }}" max="{{ now()->toDateString() }}" required>
        </div>
        <div>
            <label for="due_date">{{ __('messages.due_date') }}</label>
            <input id="due_date" type="date" name="due_date" value="{{ old('due_date', $invoice->due_date?->toDateString()) }}">
        </div>
    </div>

    @if ($invoice->paid_paise === 0)
    <div class="row">
        <div>
            <label for="place_of_supply_code">{{ __('messages.place_of_supply') }}</label>
            <select id="place_of_supply_code" name="place_of_supply_code">
                <option value="">—</option>
                @foreach ($states as $code => $state)
                    <option value="{{ $code }}" @selected(old('place_of_supply_code', $invoice->place_of_supply_code) === $code)>{{ $state }} ({{ $code }})</option>
                @endforeach
            </select>
            @error('place_of_supply_code')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div style="align-self:end">
            <label style="display:flex;gap:.5rem;align-items:center"><input type="checkbox" name="reverse_charge" value="1" style="width:auto" @checked(old('reverse_charge', $invoice->reverse_charge))> {{ __('messages.reverse_charge') }}</label>
        </div>
    </div>
    @endif

    <label for="tax_inclusive" style="display:flex;gap:.5rem;align-items:center">
        <input id="tax_inclusive" type="checkbox" name="tax_inclusive" value="1" style="width:auto" @checked((bool) old('tax_inclusive', $invoice->tax_inclusive))>
        {{ __('messages.tax_inclusive') }}
    </label>
    <label for="theme">{{ __('messages.invoice_theme') }}</label>
    <select id="theme" name="theme">
        @foreach (['composition', 'driving-school', 'default', 'minimal', 'colorful', 'modern'] as $t)
            <option value="{{ $t }}" @selected(old('theme', $invoice->theme ?? 'composition') === $t)>{{ __('messages.invoice_theme_' . $t) }}</option>
        @endforeach
    </select>

    @php
        $showDetailedDefault = in_array(old('theme', $invoice->theme ?? 'composition'), ['driving-school', 'composition'], true);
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
    <div class="actions"><button type="button" id="addLine" class="btn secondary">+ {{ __('messages.add_line') }}</button></div>

    <table class="totals" aria-live="polite" role="status">
        <tr><th scope="row">{{ __('messages.subtotal') }}</th><td class="right" id="t-sub">0.00</td></tr>
        <tr><th scope="row">{{ __('messages.tax') }}</th><td class="right" id="t-tax">0.00</td></tr>
        <tr><th scope="row"><strong>{{ __('messages.total') }}</strong></th><td class="right"><strong id="t-total">0.00</strong></td></tr>
    </table>

    <label for="notes">{{ __('messages.notes') }}</label>
    <textarea id="notes" name="notes" rows="2" maxlength="500">{{ old('notes', $invoice->notes) }}</textarea>

    <div class="actions">
        <button class="btn">{{ __('messages.update_invoice') }}</button>
        <a class="btn secondary" href="{{ route('invoices.show', $invoice) }}">{{ __('messages.cancel') }}</a>
    </div>
</form>

@php
    $initialLines = old('lines') ?? $invoice->items->map(fn ($item) => [
        'description' => $item->description,
        'hsn_sac_code' => $item->hsn_sac_code,
        'qty' => rtrim(rtrim((string) $item->qty, '0'), '.'),
        'unit' => $item->unit,
        'rate' => \App\Support\Money::rupees($item->rate_paise),
        'mrp_paise' => (int) $item->mrp_paise,
        'gst_rate' => rtrim(rtrim((string) $item->gst_rate, '0'), '.'),
    ])->all();
@endphp
<script>
(function () {
    const GST = @json(\App\Support\InvoiceCalculator::ALLOWED_GST);
    const hsnRequired = @json($gstRegistered);
    const initial = Object.values({{ \Illuminate\Support\Js::from($initialLines) }});
    const tbody = document.querySelector('#lines tbody');
    let idx = 0;

    const esc = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
    const fmt = (paise) => (paise / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function addRow(v) {
        const i = idx++;
        const tr = document.createElement('tr');
        tr.innerHTML =
            '<td><input id="lines-' + i + '-description" aria-label="' + esc(@json(__('messages.item_description'))) + ' ' + (i + 1) + '" name="lines[' + i + '][description]" value="' + esc(v.description) + '" required maxlength="200"></td>' +
            '<td><input id="lines-' + i + '-hsn_sac_code" aria-label="' + esc(@json(__('messages.hsn_sac'))) + ' ' + (i + 1) + '" name="lines[' + i + '][hsn_sac_code]" value="' + esc(v.hsn_sac_code) + '" inputmode="numeric" pattern="\\d{4}(\\d{2}){0,2}" maxlength="8"></td>' +
            '<td><input id="lines-' + i + '-qty" aria-label="' + esc(@json(__('messages.qty'))) + ' ' + (i + 1) + '" class="num" name="lines[' + i + '][qty]" type="number" step="0.001" min="0.001" value="' + esc(v.qty) + '" required></td>' +
            '<td class="detailed-col"><input id="lines-' + i + '-unit" aria-label="' + esc(@json(__('messages.unit'))) + ' ' + (i + 1) + '" name="lines[' + i + '][unit]" value="' + esc(v.unit ?? 'Nos') + '" maxlength="20"></td>' +
            '<td class="detailed-col"><input id="lines-' + i + '-rate" aria-label="' + esc(@json(__('messages.rate'))) + ' ' + (i + 1) + '" class="num" name="lines[' + i + '][rate]" type="number" step="0.01" min="0" value="' + esc(v.rate) + '" required></td>' +
            '<td class="detailed-col"><input id="lines-' + i + '-mrp_paise" aria-label="' + esc(@json(__('messages.mrp'))) + ' ' + (i + 1) + '" class="num" name="lines[' + i + '][mrp_paise]" type="number" step="0.01" min="0" value="' + esc(v.mrp_paise !== undefined ? (v.mrp_paise / 100).toFixed(2) : '') + '" placeholder="MRP"></td>' +
            '<td><select id="lines-' + i + '-gst_rate" aria-label="' + esc(@json(__('messages.gst_percent'))) + ' ' + (i + 1) + '" name="lines[' + i + '][gst_rate]">' +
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
@endsection
