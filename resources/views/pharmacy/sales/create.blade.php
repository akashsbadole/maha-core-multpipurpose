@extends('layouts.app')
@section('title', __('pharmacy.new_sale'))
@section('content')
<h1>{{ __('pharmacy.new_sale') }}</h1>

@if ($products->isEmpty())
    <div class="flash err" role="alert">{{ __('pharmacy.no_sellable_stock') }} <a href="{{ route('pharmacy.stock.create') }}">{{ __('pharmacy.add_stock') }}</a></div>
@endif

<form class="card" method="post" action="{{ route('pharmacy.sale.store') }}" id="saleForm">
    @csrf
    <div class="row">
        <div>
            <label for="party_id">{{ __('messages.customer') }}</label>
            <select id="party_id" name="party_id">
                <option value="">{{ __('pharmacy.walk_in') }}</option>
                @foreach ($parties as $p)
                    <option value="{{ $p->id }}" @selected((int) old('party_id') === $p->id)>{{ $p->name }}{{ $p->phone ? ' (+' . $p->phone . ')' : '' }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="payment_mode">{{ __('pharmacy.payment_mode') }}</label>
            <select id="payment_mode" name="payment_mode">
                @foreach (['cash', 'upi', 'credit'] as $m)
                    <option value="{{ $m }}" @selected(old('payment_mode', 'cash') === $m)>{{ __('pharmacy.mode_' . $m) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="due_date">{{ __('messages.due_date') }}</label>
            <input type="date" id="due_date" name="due_date" value="{{ old('due_date') }}">
        </div>
    </div>

    <datalist id="meds">
        @foreach ($products as $p)<option value="{{ $p['name'] }}"></option>@endforeach
    </datalist>

    <div class="table-scroll" style="margin-top:1rem">
        <table id="lines"><caption class="visually-hidden">{{ __('messages.sale_lines') }}</caption>
            <thead>
            <tr>
                <th scope="col" style="min-width:220px">{{ __('pharmacy.medicine') }}</th><th scope="col">{{ __('messages.qty') }}</th>
                <th scope="col">{{ __('pharmacy.refill_days') }}</th><th scope="col" class="right">{{ __('pharmacy.estimate') }}</th><th scope="col"><span class="visually-hidden">{{ __('messages.actions') }}</span></th>
            </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
    <div class="actions"><button type="button" id="addLine" class="btn secondary">+ {{ __('messages.add_line') }}</button></div>
    <p class="muted">{{ __('pharmacy.refill_hint') }}</p>

    <table class="totals" aria-live="polite" role="status">
        <tr><th scope="row"><strong>{{ __('pharmacy.estimated_total') }}</strong></th><td class="right"><strong id="t-total">0.00</strong></td></tr>
    </table>
    <p class="muted">{{ __('pharmacy.estimate_note') }}</p>

    <div class="actions">
        <button class="btn">{{ __('pharmacy.make_bill') }}</button>
    </div>
</form>

<script>
(function () {
    const PRODUCTS = @json($products);
    const initial = Object.values({{ \Illuminate\Support\Js::from(old('lines', [['product_id' => '', 'qty' => '1', 'refill_days' => '']])) }});
    const byId = {}; const byName = {};
    PRODUCTS.forEach(function (p) { byId[p.id] = p; byName[p.name.toLowerCase()] = p; });

    const tbody = document.querySelector('#lines tbody');
    let idx = 0;
    const esc = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
    const fmt = (paise) => (paise / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function addRow(v) {
        const i = idx++;
        const p = byId[v.product_id];
        const tr = document.createElement('tr');
        tr.innerHTML =
            '<td><input aria-label="' + esc(@json(__('pharmacy.medicine'))) + ' ' + (i + 1) + '" class="med" list="meds" autocomplete="off" value="' + esc(p ? p.name : '') + '" placeholder="{{ __('pharmacy.type_medicine') }}">' +
            '<input type="hidden" class="pid" name="lines[' + i + '][product_id]" value="' + esc(p ? p.id : '') + '">' +
            '<div class="muted info"></div></td>' +
            '<td><input aria-label="' + esc(@json(__('messages.quantity'))) + ' ' + (i + 1) + '" class="num qty" name="lines[' + i + '][qty]" type="number" min="1" step="1" value="' + esc(v.qty || 1) + '" required></td>' +
            '<td><input aria-label="' + esc(@json(__('pharmacy.refill_days'))) + ' ' + (i + 1) + '" class="num" name="lines[' + i + '][refill_days]" type="number" min="1" max="365" step="1" value="' + esc(v.refill_days) + '"></td>' +
            '<td class="amt right">0.00</td>' +
            '<td><button type="button" class="btn link rm" aria-label="' + esc(@json(__('messages.remove_line'))) + '">✕</button></td>';
        tbody.appendChild(tr);
        recalc();
    }

    function recalc() {
        let total = 0;
        tbody.querySelectorAll('tr').forEach(function (tr) {
            const med = tr.querySelector('.med');
            const p = byName[med.value.trim().toLowerCase()];
            tr.querySelector('.pid').value = p ? p.id : '';
            const qty = parseInt(tr.querySelector('.qty').value, 10) || 0;
            tr.querySelector('.info').textContent = p ? ('{{ __('pharmacy.in_stock') }}: ' + p.stock + ' ' + p.unit + ' · MRP ₹' + fmt(p.mrp_paise)) : '';
            const amount = p ? qty * p.mrp_paise : 0;
            tr.querySelector('.amt').textContent = fmt(amount);
            total += amount;
        });
        document.getElementById('t-total').textContent = fmt(total);
    }

    document.getElementById('addLine').addEventListener('click', function () { addRow({ qty: 1 }); });
    tbody.addEventListener('input', recalc);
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
    document.getElementById('saleForm').addEventListener('submit', function (e) {
        recalc();
        let ok = true;
        tbody.querySelectorAll('tr').forEach(function (tr) {
            const med = tr.querySelector('.med');
            const valid = tr.querySelector('.pid').value !== '';
            med.setCustomValidity(valid ? '' : '{{ __('pharmacy.pick_from_list') }}');
            if (!valid) ok = false;
        });
        if (!ok) { e.preventDefault(); tbody.querySelector('.med:invalid').reportValidity(); }
    });

    initial.forEach(addRow);
})();
</script>
@endsection
