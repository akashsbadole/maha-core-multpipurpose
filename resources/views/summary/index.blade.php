@extends('layouts.app')
@section('title', __('summary.title'))
@section('content')
<div class="inv-head">
    <h1>{{ __('summary.title') }} — {{ \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') }}</h1>
    <form method="get" class="no-print" style="display:flex;gap:.4rem;align-items:center;flex-wrap:wrap">
        <input type="date" name="date" aria-label="{{ __('messages.date') }}" value="{{ $date }}" max="{{ now()->toDateString() }}" style="width:auto">
        <button class="btn secondary">{{ __('messages.search') }}</button>
        <a class="btn secondary" href="{{ route('summary.index') }}">{{ __('clinic.today') }}</a>
        <a class="btn secondary" href="{{ route('reports.outstanding') }}">Outstanding</a>
        <a class="btn secondary" href="{{ route('reports.sales') }}">Sales/Tax</a>
        <a class="btn secondary" href="{{ route('reports.party-ledger') }}">Party ledger</a>
    </form>
</div>

<div class="grid">
    <div class="card stat"><div class="label">{{ __('summary.billed') }} ({{ $data['billed_count'] }})</div><div class="value">@inr($data['billed_paise'])</div></div>
    <div class="card stat"><div class="label">{{ __('summary.collected') }}</div><div class="value ok">@inr($data['collected_paise'])</div>
        @foreach ($data['by_method'] as $m => $v)<div class="muted">{{ __('messages.method_' . $m) }}: @inr($v)</div>@endforeach
    </div>
    <div class="card stat"><div class="label">{{ __('summary.new_udhari') }}</div><div class="value {{ $data['still_due_paise'] > 0 ? 'bad' : '' }}">@inr($data['still_due_paise'])</div></div>
</div>

<div class="grid">
    <div class="card stat"><div class="label">{{ __('summary.receivable') }}</div><div class="value">@inr($data['receivable_paise'])</div></div>
    <div class="card stat"><div class="label">{{ __('summary.overdue') }}</div><div class="value {{ $data['overdue_paise'] > 0 ? 'bad' : '' }}">@inr($data['overdue_paise'])</div></div>
</div>

@if ($data['top_debtors'])
    <div class="card">
        <h2>{{ __('messages.top_debtors') }}</h2>
        @foreach ($data['top_debtors'] as $d)
            <div style="display:flex;justify-content:space-between;padding:.3rem 0;border-bottom:1px solid var(--line)"><span>{{ $d['name'] }}</span><strong class="bad">@inr($d['balance_paise'])</strong></div>
        @endforeach
    </div>
@endif

@if ($data['extras'])
    <div class="card">
        @foreach ($data['extras'] as $e)
            <div style="display:flex;justify-content:space-between;padding:.3rem 0;border-bottom:1px solid var(--line)"><span>{{ __('summary.x_' . $e['key']) }}</span><strong>{{ $e['value'] }}</strong></div>
        @endforeach
    </div>
@endif

@if ($shareLink)
    <div class="actions no-print"><a class="btn wa" href="{{ $shareLink }}" target="_blank" rel="noopener noreferrer">{{ __('summary.send_to_me') }} <span class="visually-hidden">{{ __('messages.opens_in_new_window') }}</span></a></div>
    <p class="muted no-print">{{ __('summary.send_hint') }}</p>
@endif
@endsection
