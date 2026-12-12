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
    <div class="row">
        <div>
            <label for="party_id">{{ __('messages.customer') }}</label>
            <select id="party_id" name="party_id" required>
                <option value="">—</option>
                @foreach ($parties as $p)
                    <option value="{{ $p->id }}" @selected((int) old('party_id', $selected ?? $invoice->party_id) === $p->id)>{{ $p->name }}</option>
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

    <label for="tax_inclusive" style="display:flex;gap:.5rem;align-items:center">
        <input id="tax_inclusive" type="checkbox" name="tax_inclusive" value="1" style="width:auto" @checked((bool) old('tax_inclusive', $invoice->tax_inclusive))>
        {{ __('messages.tax_inclusive') }}
    </label>

    <div class="table-scroll" style="margin-top:1rem">
        <table id="lines"><caption class="visually-hidden">{{ __('messages.invoice_lines') }}</caption>
            <thead>
            <tr>
                <th scope="col" style="min-width:200px">{{ __('messages.item_description') }}</th><th scope="col">{{ __('messages.qty') }}</th><th scope="col">{{ __('messages.rate') }}</th>
                <th scope="col">{{ __('messages.gst_percent') }}</th><th scope="col" class="right">{{ __('messages.amount') }}</th><th scope="col"><span class="visually-hidden">{{ __('messages.actions') }}</span></th>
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
        'qty' => rtrim(rtrim((string) $item->qty, '0'), '.'),
        'rate' => \App\Support\Money::rupees($item->rate_paise),
        'gst_rate' => rtrim(rtrim((string) $item->gst_rate, '0'), '.'),
    ])->all();
@endphp
<script>
(function () {
    const GST = @json(\App\Support\InvoiceCalculator::ALLOWED_GST);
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
            '<td><input id="lines-' + i + '-qty" aria-label="' + esc(@json(__('messages.qty'))) + ' ' + (i + 1) + '" class="num" name="lines[' + i + '][qty]" type="number" step="0.001" min="0.001" value="' + esc(v.qty) + '" required></td>' +
            '<td><input id="lines-' + i + '-rate" aria-label="' + esc(@json(__('messages.rate'))) + ' ' + (i + 1) + '" class="num" name="lines[' + i + '][rate]" type="number" step="0.01" min="0" value="' + esc(v.rate) + '" required></td>' +
            '<td><select id="lines-' + i + '-gst_rate" aria-label="' + esc(@json(__('messages.gst_percent'))) + ' ' + (i + 1) + '" name="lines[' + i + '][gst_rate]">' +
            GST.map(function (g) { return '<option value="' + g + '"' + (String(v.gst_rate) === g ? ' selected' : '') + '>' + g + '%</option>'; }).join('') +
            '</select></td>' +
            '<td class="amt right">0.00</td>' +
            '<td><button type="button" class="btn link rm" aria-label="' + esc(@json(__('messages.remove_line'))) + '">✕</button></td>';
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

    initial.forEach(addRow);
})();
</script>
@endsection
