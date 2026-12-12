@extends('layouts.app')
@section('title', __('retail.new_bill'))
@section('content')
<h1>{{ __('retail.new_bill') }}</h1>

<form class="card" method="post" action="{{ route('retail.bill.store') }}" id="billForm">
    @csrf
    <div class="row">
        <div>
            <label for="party_id">{{ __('messages.customer') }}</label>
            <select id="party_id" name="party_id">
                <option value="">{{ __('retail.walk_in') }}</option>
                @foreach ($parties as $p)
                    <option value="{{ $p->id }}" @selected((int) old('party_id') === $p->id)>{{ $p->name }}{{ $p->phone ? ' (+' . $p->phone . ')' : '' }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="new_customer_name">{{ __('retail.or_new_customer') }}</label>
            <input id="new_customer_name" name="new_customer_name" maxlength="120" value="{{ old('new_customer_name') }}" placeholder="{{ __('messages.name') }}">
        </div>
        <div>
            <label for="new_customer_phone">{{ __('messages.phone') }}</label>
            <input id="new_customer_phone" name="new_customer_phone" type="tel" inputmode="numeric" value="{{ old('new_customer_phone') }}">
        </div>
    </div>

    <datalist id="items">
        @foreach ($items as $i)<option value="{{ $i['name'] }}"></option>@endforeach
    </datalist>

    <div class="table-scroll" style="margin-top:1rem">
        <table id="lines"><caption class="visually-hidden">{{ __('messages.bill_lines') }}</caption>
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

    <label style="display:flex;gap:.5rem;align-items:center"><input type="checkbox" id="incl" name="prices_include_gst" value="1" style="width:auto" @checked(old('prices_include_gst', true))> {{ __('retail.prices_include_gst') }}</label>

    <table class="totals" aria-live="polite" role="status">
        <tr><th scope="row"><strong>{{ __('messages.total') }}</strong></th><td class="right"><strong id="t-total">0.00</strong></td></tr>
    </table>

    <div class="row">
        <div>
            <label for="received">{{ __('retail.received_now') }}</label>
            <input id="received" name="received" type="number" step="0.01" min="0" required value="{{ old('received', '0') }}">
        </div>
        <div>
            <label for="method">{{ __('messages.method') }}</label>
            <select id="method" name="method">
                @foreach (['cash', 'upi'] as $m)
                    <option value="{{ $m }}" @selected(old('method', 'cash') === $m)>{{ __('messages.method_' . $m) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="due_date">{{ __('retail.udhari_due_date') }}</label>
            <input id="due_date" name="due_date" type="date" min="{{ now()->toDateString() }}" value="{{ old('due_date', now()->addDays(15)->toDateString()) }}">
        </div>
    </div>
    <p class="muted" id="balanceNote" aria-live="polite" role="status"></p>
    <div class="actions"><button class="btn">{{ __('retail.make_bill') }}</button></div>
</form>

<script>
(function () {
    const ITEMS = @json($items);
    const initial = Object.values({{ \Illuminate\Support\Js::from(old('lines', [['description' => '', 'qty' => '1', 'rate' => '', 'gst_rate' => '0']])) }});
    const GST = @json(\App\Support\InvoiceCalculator::ALLOWED_GST);
    const byName = {}; ITEMS.forEach(function (i) { byName[i.name.toLowerCase()] = i; });

    const tbody = document.querySelector('#lines tbody');
    const received = document.getElementById('received');
    const incl = document.getElementById('incl');
    let idx = 0, receivedTouched = {{ old('received') !== null ? 'true' : 'false' }};

    const esc = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
    const fmt = (paise) => (paise / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function addRow(v) {
        const i = idx++;
        const tr = document.createElement('tr');
        tr.innerHTML =
            '<td><input aria-label="' + esc(@json(__('messages.item_description'))) + ' ' + (i + 1) + '" class="desc" list="items" autocomplete="off" name="lines[' + i + '][description]" value="' + esc(v.description) + '" required maxlength="200"></td>' +
            '<td><input aria-label="' + esc(@json(__('messages.quantity'))) + ' ' + (i + 1) + '" class="num qty" name="lines[' + i + '][qty]" type="number" step="0.001" min="0.001" value="' + esc(v.qty) + '" required></td>' +
            '<td><input aria-label="' + esc(@json(__('messages.rate'))) + ' ' + (i + 1) + '" class="num rate" name="lines[' + i + '][rate]" type="number" step="0.01" min="0" value="' + esc(v.rate) + '" required></td>' +
            '<td><select aria-label="' + esc(@json(__('messages.gst_rate'))) + ' ' + (i + 1) + '" class="gst" name="lines[' + i + '][gst_rate]">' +
            GST.map(function (g) { return '<option value="' + g + '"' + (String(v.gst_rate) === g ? ' selected' : '') + '>' + g + '%</option>'; }).join('') +
            '</select></td><td class="amt right">0.00</td><td><button type="button" class="btn link rm" aria-label="' + esc(@json(__('messages.remove_line'))) + '">✕</button></td>';
        tbody.appendChild(tr);
        recalc();
    }

    function recalc() {
        let total = 0;
        tbody.querySelectorAll('tr').forEach(function (tr) {
            const qty = parseFloat(tr.querySelector('.qty').value) || 0;
            const rate = parseFloat(tr.querySelector('.rate').value) || 0;
            const gst = parseFloat(tr.querySelector('.gst').value) || 0;
            const base = Math.round(qty * Math.round(rate * 100));
            const lineTotal = incl.checked ? base : base + Math.round(base * gst / 100);
            tr.querySelector('.amt').textContent = fmt(lineTotal);
            total += lineTotal;
        });
        document.getElementById('t-total').textContent = fmt(total);
        if (!receivedTouched) received.value = (total / 100).toFixed(2);
        const rec = Math.round((parseFloat(received.value) || 0) * 100);
        const left = total - rec;
        document.getElementById('balanceNote').textContent =
            left > 0 ? '{{ __('retail.udhari_will_be') }}: ₹' + fmt(left) : '';
    }

    document.getElementById('addLine').addEventListener('click', function () { addRow({ qty: '1', gst_rate: '0' }); });
    incl.addEventListener('change', recalc);
    received.addEventListener('input', function () { receivedTouched = true; recalc(); });
    tbody.addEventListener('input', function (e) {
        if (e.target.classList.contains('desc')) {
            const item = byName[e.target.value.trim().toLowerCase()];
            if (item) {
                const tr = e.target.closest('tr');
                tr.querySelector('.rate').value = item.rate;
                tr.querySelector('.gst').value = item.gst;
            }
        }
        recalc();
    });
    tbody.addEventListener('change', recalc);
    tbody.addEventListener('click', function (e) {
        if (!e.target.classList.contains('rm')) return;
        if (tbody.querySelectorAll('tr').length > 1) {
            const row = e.target.closest('tr');
            const prev = row.previousElementSibling;
            row.remove(); recalc();
            const target = document.getElementById('addLine') || (prev ? prev.querySelector('.rm') : null);
            if (target) target.focus();
        }
    });

    initial.forEach(addRow);
})();
</script>
@endsection
