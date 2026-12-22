@extends('layouts.app')
@section('title', __('clinic.consult'))
@section('content')
@php
    $oldServices = old('services', []);
    $oldCustom = old('custom_service', []);
    $feeInput = old('fee', $lastFee);
    $initialFeePaise = \App\Support\Money::toPaise($feeInput);
    $initialServicesPaise = 0;
    foreach ($clinicServices as $i => $cs) {
        $row = $oldServices[$i] ?? [];
        if (! empty($row['clinic_service_id'])) {
            $initialServicesPaise += (int) $cs->price_paise * max(1, (int) ($row['qty'] ?? 1));
        }
    }
    if (filled($oldCustom['name'] ?? null)) {
        $initialServicesPaise += \App\Support\Money::toPaise($oldCustom['price'] ?? 0) * max(1, (int) ($oldCustom['qty'] ?? 1));
    }
@endphp
<div class="card">
    <div class="inv-head">
        <div>
            <h1 style="margin:0">{{ $patient->party->name }}</h1>
            <div class="muted">{{ __('clinic.token') }} {{ $appointment->token }} · {{ $patient->age !== null ? $patient->age . ' ' . __('clinic.yrs') : '' }}{{ $patient->sex ? ' · ' . __('clinic.sex_' . $patient->sex) : '' }}{{ $patient->blood_group ? ' · ' . __('clinic.blood_group') . ': ' . $patient->blood_group : '' }}{{ $patient->party->phone ? ' · +' . $patient->party->phone : '' }}</div>
            @if ($appointment->doctor || $appointment->department)
                <div class="muted">{{ __('clinic.doctor') }}: {{ $appointment->doctor?->name ?? __('clinic.any_doctor') }} · {{ __('clinic.department') }}: {{ $appointment->department?->name ?? __('clinic.any_department') }}</div>
            @endif
            @if ($appointment->reason)<div>{{ __('clinic.reason') }}: {{ $appointment->reason }}</div>@endif
        </div>
        @if ($patient->allergies)<div class="flash err" role="alert" style="margin:0"><strong>⚠ {{ __('clinic.allergies') }}:</strong> {{ $patient->allergies }}</div>@endif
    </div>
</div>

@if ($previous->isNotEmpty())
    <div class="card">
        <h2>{{ __('clinic.previous_visits') }}</h2>
        @foreach ($previous as $v)
            <div style="padding:.4rem 0;border-bottom:1px solid var(--line)">
                <strong>{{ $v->visited_on->format('d/m/Y') }}</strong> — {{ $v->diagnosis ?: '—' }}
                @if ($v->prescription)<div class="muted" style="white-space:pre-line">{{ \Illuminate\Support\Str::limit($v->prescription, 200) }}</div>@endif
            </div>
        @endforeach
    </div>
@endif

<form class="card" method="post" action="{{ route('clinic.consult.store', $appointment) }}">
    @csrf
    <div class="row">
        <div>
            <label for="doctor_id">{{ __('clinic.doctor') }}</label>
            <select id="doctor_id" name="doctor_id">
                <option value="">{{ __('clinic.any_doctor') }}</option>
                @foreach ($doctors as $d)
                    <option value="{{ $d->id }}" data-fee="{{ \App\Support\Money::rupees($d->consultation_fee_paise) }}" @selected((string) old('doctor_id', $appointment->doctor_id) === (string) $d->id)>{{ $d->name }}@if ($d->department) — {{ $d->department->name }}@endif</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="department_id">{{ __('clinic.department') }}</label>
            <select id="department_id" name="department_id">
                <option value="">{{ __('clinic.any_department') }}</option>
                @foreach ($departments as $dept)
                    <option value="{{ $dept->id }}" @selected((string) old('department_id', $appointment->department_id) === (string) $dept->id)>{{ $dept->name }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <label for="complaints">{{ __('clinic.complaints') }}</label>
    <textarea id="complaints" name="complaints" rows="2" maxlength="5000">{{ old('complaints') }}</textarea>
    <label for="diagnosis">{{ __('clinic.diagnosis') }}</label>
    <textarea id="diagnosis" name="diagnosis" rows="2" maxlength="5000">{{ old('diagnosis') }}</textarea>
    <label for="prescription">{{ __('clinic.prescription') }}</label>
    <textarea id="prescription" name="prescription" rows="6" maxlength="5000" placeholder="{{ __('clinic.prescription_hint') }}">{{ old('prescription') }}</textarea>
    <label for="advice">{{ __('clinic.advice') }}</label>
    <textarea id="advice" name="advice" rows="2" maxlength="5000">{{ old('advice') }}</textarea>

    @if ($clinicServices->isNotEmpty())
        <h2>{{ __('clinic.services_for_visit') }}</h2>
        <div class="table-scroll">
            <table>
                <caption class="visually-hidden">{{ __('clinic.services_for_visit') }}</caption>
                <thead><tr>
                    <th scope="col">{{ __('clinic.service_name') }}</th>
                    <th scope="col">{{ __('clinic.department') }}</th>
                    <th scope="col" class="right">{{ __('clinic.service_price') }}</th>
                    <th scope="col">{{ __('clinic.qty') }}</th>
                </tr></thead>
                <tbody>
                @foreach ($clinicServices as $i => $cs)
                    @php
                        $row = $oldServices[$i] ?? [];
                        $checked = ! empty($row['clinic_service_id']);
                        $qtyValue = $row['qty'] ?? 1;
                    @endphp
                    <tr>
                        <td>
                            <label style="display:flex;gap:.5rem;align-items:flex-start;font-weight:600">
                                <input type="checkbox" class="svc-check" id="svc-{{ $i }}" name="services[{{ $i }}][clinic_service_id]" value="{{ $cs->id }}" data-price="{{ $cs->price_paise }}" data-qty="svc-qty-{{ $i }}" @checked($checked)>
                                <span>{{ $cs->name }}@if ($cs->description)<span class="muted" style="display:block;font-weight:400">{{ \Illuminate\Support\Str::limit($cs->description, 140) }}</span>@endif</span>
                            </label>
                        </td>
                        <td>{{ $cs->department?->name ?? '—' }}</td>
                        <td class="right">@inr($cs->price_paise)</td>
                        <td>
                            <label class="visually-hidden" for="svc-qty-{{ $i }}">{{ __('clinic.qty') }} — {{ $cs->name }}</label>
                            <input id="svc-qty-{{ $i }}" class="svc-qty" type="number" name="services[{{ $i }}][qty]" min="1" max="99" value="{{ $qtyValue }}" style="width:5rem">
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h2>{{ __('clinic.custom_service') }}</h2>
    <div class="row">
        <div>
            <label for="custom_service_name">{{ __('clinic.service_name') }}</label>
            <input id="custom_service_name" name="custom_service[name]" maxlength="150" value="{{ old('custom_service.name') }}">
        </div>
        <div>
            <label for="custom_service_price">{{ __('clinic.fee') }}</label>
            <input id="custom_service_price" name="custom_service[price]" type="number" step="0.01" min="0" value="{{ old('custom_service.price') }}">
        </div>
        <div>
            <label for="custom_service_qty">{{ __('clinic.qty') }}</label>
            <input id="custom_service_qty" name="custom_service[qty]" type="number" min="1" max="99" value="{{ old('custom_service.qty', 1) }}">
        </div>
        <div>
            <label for="custom_service_gst_rate">{{ __('messages.gst_percent') }}</label>
            <select id="custom_service_gst_rate" name="custom_service[gst_rate]">
                @foreach (\App\Support\InvoiceCalculator::ALLOWED_GST as $g)<option value="{{ $g }}" @selected((string) old('custom_service.gst_rate', '0') === (string) $g)>{{ $g }}%</option>@endforeach
            </select>
        </div>
    </div>

    <div class="row">
        <div><label for="follow_up_on">{{ __('clinic.follow_up_on') }}</label><input id="follow_up_on" name="follow_up_on" type="date" min="{{ now()->addDay()->toDateString() }}" value="{{ old('follow_up_on') }}"></div>
        <div><label for="fee">{{ __('clinic.fee') }}</label><input id="fee" name="fee" type="number" step="0.01" min="0" required value="{{ $feeInput }}"></div>
        <div><label for="gst_rate">{{ __('messages.gst_percent') }}</label><select id="gst_rate" name="gst_rate">@foreach (\App\Support\InvoiceCalculator::ALLOWED_GST as $g)<option value="{{ $g }}" @selected((string) old('gst_rate', '0') === (string) $g)>{{ $g }}%</option>@endforeach</select></div>
        <div>
            <label for="pay_mode">{{ __('clinic.pay_mode') }}</label>
            <select id="pay_mode" name="pay_mode">
                @foreach (['cash', 'upi', 'unpaid'] as $m)<option value="{{ $m }}" @selected(old('pay_mode', 'cash') === $m)>{{ __('clinic.pay_' . $m) }}</option>@endforeach
            </select>
        </div>
    </div>

    <div style="margin:1rem 0;padding:.75rem 1rem;border:1px solid var(--line);border-radius:10px;display:flex;gap:.75rem;flex-wrap:wrap;align-items:baseline">
        <span><span class="muted">{{ __('clinic.consultation_fee') }}:</span> <strong id="fee-total">@inr($initialFeePaise)</strong></span>
        <span aria-hidden="true">·</span>
        <span><span class="muted">{{ __('clinic.services_total') }}:</span> <strong id="services-total">@inr($initialServicesPaise)</strong></span>
        <span aria-hidden="true">·</span>
        <span style="font-size:1.1rem">{{ __('clinic.visit_total') }}: <strong id="visit-total">@inr($initialFeePaise + $initialServicesPaise)</strong></span>
    </div>

    <div class="actions">
        <button class="btn">{{ __('clinic.save_visit') }}</button>
        <a class="btn secondary" href="{{ route('clinic.today') }}">{{ __('messages.cancel') }}</a>
    </div>
</form>

<script>
(function () {
    var feeInput = document.getElementById('fee');
    if (!feeInput) { return; }
    var feeTotalEl = document.getElementById('fee-total');
    var servicesTotalEl = document.getElementById('services-total');
    var visitTotalEl = document.getElementById('visit-total');
    var doctorSelect = document.getElementById('doctor_id');

    function inr(paise) {
        return '₹' + (paise / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function recalc() {
        var feePaise = Math.round((parseFloat(feeInput.value) || 0) * 100);
        var servicesPaise = 0;

        document.querySelectorAll('.svc-check:checked').forEach(function (cb) {
            var qtyInput = document.getElementById(cb.getAttribute('data-qty'));
            var qty = Math.max(1, parseInt(qtyInput && qtyInput.value ? qtyInput.value : '1', 10) || 1);
            servicesPaise += (parseInt(cb.getAttribute('data-price'), 10) || 0) * qty;
        });

        var customName = document.getElementById('custom_service_name');
        var customPrice = document.getElementById('custom_service_price');
        var customQty = document.getElementById('custom_service_qty');
        if (customName && customName.value.trim() !== '') {
            var cqty = Math.max(1, parseInt(customQty && customQty.value ? customQty.value : '1', 10) || 1);
            servicesPaise += Math.round((parseFloat(customPrice && customPrice.value ? customPrice.value : '0') || 0) * 100) * cqty;
        }

        if (feeTotalEl) { feeTotalEl.textContent = inr(feePaise); }
        if (servicesTotalEl) { servicesTotalEl.textContent = inr(servicesPaise); }
        if (visitTotalEl) { visitTotalEl.textContent = inr(feePaise + servicesPaise); }
    }

    feeInput.addEventListener('input', recalc);
    document.querySelectorAll('.svc-check, .svc-qty, #custom_service_name, #custom_service_price, #custom_service_qty').forEach(function (el) {
        el.addEventListener('input', recalc);
        el.addEventListener('change', recalc);
    });

    if (doctorSelect) {
        doctorSelect.addEventListener('change', function () {
            var opt = this.options[this.selectedIndex];
            var fee = opt ? opt.getAttribute('data-fee') : null;
            if (fee && parseFloat(fee) > 0) {
                feeInput.value = fee;
            }
            recalc();
        });
    }

    recalc();
})();
</script>
@endsection
