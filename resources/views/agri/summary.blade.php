@extends('layouts.app')
@section('title', __('agri.summary_title'))
@section('content')
<h1>{{ __('agri.summary_title') }} — {{ $season->label() }}</h1>
<div class="grid">
<div class="card stat"><div class="label">{{ __('agri.sales_total') }}</div><div class="value">@inr((int)$summary['sales_paise'])</div></div>
<div class="card stat"><div class="label">{{ __('agri.collected') }}</div><div class="value ok">@inr((int)$summary['paid_paise'])</div></div>
<div class="card stat"><div class="label">{{ __('agri.recovery_pct') }}</div><div class="value">{{ $summary['recovery_pct'] }}%</div></div>
<div class="card stat"><div class="label">{{ __('agri.bad_debt') }}</div><div class="value bad">@inr((int)$summary['bad_debt_paise'])</div></div>
</div>

<h2>{{ __('agri.ageing') }}</h2>
@foreach ($ageing as $bucket => $sales)
@if ($sales)
<p><strong>{{ __('agri.bucket') }} {{ $bucket }}:</strong>
@foreach ($sales as $sale) <a href="{{ route('agri.sales.show', $sale->invoice) }}">{{ $sale->invoice?->number }}</a> (@inr($sale->invoice->duePaise())) @endforeach</p>
@endif
@endforeach
@endsection
