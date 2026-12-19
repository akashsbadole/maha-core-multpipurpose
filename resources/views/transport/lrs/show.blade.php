@extends('layouts.app')
@section('title', $lr->number)
@section('content')
<h1>{{ $lr->number }}</h1>
<p class="muted">{{ $lr->lr_date?->format('d/m/Y') }} · {{ __('transport.freight_'.$lr->freight_type) }} · {{ $lr->delivered_on ? __('transport.is_delivered').' '.$lr->delivered_on->format('d/m/Y') : __('transport.not_delivered') }}</p>
<div class="card">
<p><strong>{{ __('transport.consignor') }}:</strong> {{ $lr->consignorParty?->name }}<br>
<strong>{{ __('transport.consignee') }}:</strong> {{ $lr->consignee_name }}<br>
<strong>{{ __('transport.from_place') }} → {{ __('transport.to_place') }}:</strong> {{ $lr->from_place }} → {{ $lr->to_place }}<br>
<strong>{{ __('transport.goods_desc') }}:</strong> {{ $lr->goods_desc }} · {{ __('transport.packages') }} {{ $lr->packages }} · {{ __('transport.weight_kg') }} {{ $lr->weight_kg }}<br>
<strong>{{ __('transport.freight_amount') }}:</strong> @inr($lr->freight_paise) · {{ __('transport.loading_amount') }} @inr($lr->loading_paise) · {{ __('transport.detention_amount') }} @inr($lr->detention_paise) · <strong>{{ __('transport.total') }} @inr($lr->totalPaise())</strong></p>
@if ($lr->invoice)<p>{{ __('photographer.invoice_linked') }}: <a href="{{ route('invoices.show', $lr->invoice) }}">{{ $lr->invoice->number }}</a> · {{ __('photographer.due') }} <span class="bad">@inr($lr->invoice->duePaise())</span></p>@endif
@if ($lr->consignorParty && $lr->consignorParty->phone && $balance > 0)
<form method="post" action="{{ route('reminders.store', $lr->consignorParty) }}" target="_blank" style="display:inline">
    @csrf
    <button class="btn wa">{{ __('messages.send_reminder') }} <span class="visually-hidden">{{ __('messages.opens_in_new_window') }}</span></button>
</form>
@endif
<div class="actions no-print">
<a class="btn secondary" href="{{ route('transport.lrs.pdf', $lr) }}">{{ __('transport.print_lr') }}</a>
</div>
@if ($lr->eway_bill_no)<p>{{ __('transport.eway_bill_no') }}: <strong>{{ $lr->eway_bill_no }}</strong></p>@endif
<p>{{ __('transport.pod_photo') }}:
@if ($lr->pod_photo_path)<a href="{{ route('transport.lrs.pod.download', $lr) }}" target="_blank" rel="noopener">{{ __('transport.view_pod') }}</a>@else — @endif</p>
<form method="post" enctype="multipart/form-data" action="{{ route('transport.lrs.pod', $lr) }}">
@csrf
<label for="pod_photo">{{ __('transport.pod_upload') }}</label>
<input id="pod_photo" type="file" name="pod_photo" accept="image/*,.pdf" required>
<button class="btn secondary">{{ __('transport.pod_upload') }}</button>
</form>
</div>
@if (!$lr->delivered_on)
<div class="card">
<h2>{{ __('transport.deliver_title') }}</h2>
<form method="post" action="{{ route('transport.lrs.deliver', $lr) }}">
@csrf
<div class="row">
<div><label for="collect_rupees">{{ __('transport.collect_amount') }}</label><input id="collect_rupees" type="number" step="0.01" min="0" name="collect_rupees"></div>
<div><label for="method">{{ __('photographer.method') }}</label><select id="method" name="method">@foreach (\App\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ __('messages.method_'.$m) }}</option>@endforeach</select></div>
</div>
<div class="actions"><button class="btn">{{ __('transport.deliver_btn') }}</button></div>
</form>
</div>
@endif
@endsection
