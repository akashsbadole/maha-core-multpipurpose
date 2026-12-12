@extends('layouts.app')
@section('title', __('messages.new_invoice'))
@section('content')
<h1>{{ __('messages.new_invoice') }}</h1>

<form class="card" method="post" action="{{ route('invoices.store') }}">
    @csrf
    <div class="row">
        <div>
            <label for="party_id">{{ __('messages.customer') }}</label>
            <select id="party_id" name="party_id" required>
                <option value="">—</option>
                @foreach ($parties as $p)
                    <option value="{{ $p->id }}" @selected((int) old('party_id', $selected) === $p->id)>{{ $p->name }}</option>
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

    <div class="table-scroll" style="margin-top:1rem">
        <table id="lines">
            <thead>
            <tr>
                <th style="min-width:200px">{{ __('messages.item_description') }}</th><th>{{ __('messages.qty') }}</th><th>{{ __('messages.rate') }}</th>
                <th>{{ __('messages.gst_percent') }}</th><th class="right">{{ __('messages.amount') }}</th><th></th>
            </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
    <div class="actions"><button type="button" id="addLine" class="btn secondary">+ {{ __('messages.add_line') }}</button></div>

    <table class="totals">
        <tr><td>{{ __('messages.subtotal') }}</td><td class="right" id="t-sub">0.00</td></tr>
        <tr><td>{{ __('messages.tax') }}</td><td class="right" id="t-tax">0.00</td></tr>
        <tr><td><strong>{{ __('messages.total') }}</strong></td><td class="right"><strong id="t-total">0.00</strong></td></tr>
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
    const initial = Object.values({{ \Illuminate\Support\Js::from(old('lines', [['description' => '', 'qty' => '1', 'rate' => '', 'gst_rate' => '0']])) }});
    const tbody = document.querySelector('#lines tbody');
    let idx = 0;

    const esc = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
    const fmt = (paise) => (paise / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function addRow(v) {
        const i = idx++;
        const tr = document.createElement('tr');
        tr.innerHTML =
            '<td><input name="lines[' + i + '][description]" value="' + esc(v.description) + '" required maxlength="200"></td>' +
            '<td><input class="num" name="lines[' + i + '][qty]" type="number" step="0.001" min="0.001" value="' + esc(v.qty) + '" required></td>' +
            '<td><input class="num" name="lines[' + i + '][rate]" type="number" step="0.01" min="0" value="' + esc(v.rate) + '" required></td>' +
            '<td><select name="lines[' + i + '][gst_rate]">' +
            GST.map(function (g) { return '<option value="' + g + '"' + (String(v.gst_rate) === g ? ' selected' : '') + '>' + g + '%</option>'; }).join('') +
            '</select></td>' +
            '<td class="amt right">0.00</td>' +
            '<td><button type="button" class="btn link rm">✕</button></td>';
        tbody.appendChild(tr);
        recalc();
    }

    function recalc() {
        let sub = 0, tax = 0;
        tbody.querySelectorAll('tr').forEach(function (tr) {
            const qty = parseFloat(tr.querySelector('[name$="[qty]"]').value) || 0;
            const rate = parseFloat(tr.querySelector('[name$="[rate]"]').value) || 0;
            const gst = parseFloat(tr.querySelector('select').value) || 0;
            const amount = Math.round(qty * Math.round(rate * 100));
            const lineTax = Math.round(amount * gst / 100);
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
    tbody.addEventListener('input', recalc);
    tbody.addEventListener('change', recalc);
    tbody.addEventListener('click', function (e) {
        if (!e.target.classList.contains('rm')) return;
        if (tbody.querySelectorAll('tr').length > 1) {
            e.target.closest('tr').remove();
            recalc();
        }
    });

    initial.forEach(addRow);
})();
</script>
@endsection
