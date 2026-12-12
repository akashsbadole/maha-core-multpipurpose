@extends('layouts.app')
@section('title', __('messages.nav_dashboard'))
@section('content')
<h1>{{ __('messages.dashboard_title') }}</h1>

<div class="grid">
    <div class="card stat"><div class="label">{{ __('messages.total_receivable') }}</div><div class="value">@inr($receivable)</div></div>
    <div class="card stat"><div class="label">{{ __('messages.overdue_amount') }}</div><div class="value {{ $overdue > 0 ? 'bad' : '' }}">@inr($overdue)</div></div>
    <div class="card stat"><div class="label">{{ __('messages.collected_today') }}</div><div class="value ok">@inr($today)</div></div>
</div>

<div class="actions no-print">
    <a class="btn" href="{{ route('invoices.create') }}">+ {{ __('messages.new_invoice') }}</a>
    <a class="btn secondary" href="{{ route('parties.create') }}">+ {{ __('messages.add_customer') }}</a>
    <a class="btn secondary" href="{{ route('reminders.index') }}">{{ __('messages.nav_reminders') }}</a>
</div>

<div class="grid">
    <div class="card">
        <h2>{{ __('messages.top_debtors') }}</h2>
        @forelse ($debtors as $p)
            <div style="display:flex;justify-content:space-between;padding:.3rem 0;border-bottom:1px solid var(--line)">
                <a href="{{ route('parties.show', $p) }}">{{ $p->name }}</a>
                <strong class="bad">@inr($p->balance_paise)</strong>
            </div>
        @empty
            <p class="muted">{{ __('messages.nothing_yet') }}</p>
        @endforelse
    </div>
    <div class="card">
        <h2>{{ __('messages.recent_invoices') }}</h2>
        @forelse ($recent as $i)
            <div style="display:flex;justify-content:space-between;padding:.3rem 0;border-bottom:1px solid var(--line)">
                <a href="{{ route('invoices.show', $i) }}">{{ $i->number }} · {{ $i->party->name }}</a>
                <span>@inr($i->total_paise)</span>
            </div>
        @empty
            <p class="muted">{{ __('messages.nothing_yet') }}</p>
        @endforelse
    </div>
</div>
@endsection
