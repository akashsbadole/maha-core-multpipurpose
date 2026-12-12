@extends('layouts.app')
@section('title', __('society.billing_title'))
@section('content')
<h1>{{ __('society.billing_title') }}</h1>

@if (session('billing_result'))
    @php($r = session('billing_result'))
    <div class="card">
        <h2>{{ __('society.result_title', ['period' => \App\Society\Support\Period::label($r['period'], $months)]) }}</h2>
        <ul style="margin:0;padding-left:1.1rem">
            <li><strong>{{ __('society.result_created') }}: {{ $r['created'] }}</strong> — @inr($r['total_paise'])</li>
            <li>{{ __('society.result_already') }}: {{ $r['already_billed'] }}</li>
            <li>{{ __('society.result_no_member') }}: {{ $r['no_member'] }}</li>
            <li>{{ __('society.result_no_charges') }}: {{ $r['no_charges'] }}</li>
            @if ($r['missing_area'])
                <li class="bad">{{ __('society.result_missing_area') }}: {{ implode(', ', $r['missing_area']) }}</li>
            @endif
        </ul>
        <div class="actions no-print"><a class="btn" href="{{ route('invoices.index') }}">{{ __('messages.nav_invoices') }}</a> <a class="btn secondary" href="{{ route('reminders.index') }}">{{ __('messages.nav_reminders') }}</a></div>
    </div>
@endif

@if ($activeHeads === 0)
    <div class="flash err" role="alert">{{ __('society.no_charge_heads') }} <a href="{{ route('society.charges.index') }}">{{ __('society.charges_title') }}</a></div>
@endif

<form class="card" method="post" action="{{ route('society.billing.store') }}">
    @csrf
    <h2>{{ __('society.generate_bills') }}</h2>
    <p class="muted">{{ __('society.billing_help', ['flats' => $flatCount, 'heads' => $activeHeads]) }}</p>
    <div class="row">
        <div>
            <label for="period">{{ __('society.period') }}</label>
            <input id="period" name="period" type="month" required value="{{ old('period', now()->format('Y-m')) }}">
        </div>
        <div>
            <label for="issue_date">{{ __('messages.issue_date') }}</label>
            <input id="issue_date" name="issue_date" type="date" required value="{{ old('issue_date', now()->toDateString()) }}">
        </div>
        <div>
            <label for="due_date">{{ __('messages.due_date') }}</label>
            <input id="due_date" name="due_date" type="date" value="{{ old('due_date', now()->addDays(15)->toDateString()) }}">
        </div>
    </div>
    <div class="actions">
        <button class="btn" onclick="return confirm(@js(__('society.generate_confirm')))">{{ __('society.generate_bills') }}</button>
    </div>
</form>

<div class="card table-scroll">
    <h2>{{ __('society.past_runs') }}</h2>
    <table><caption class="visually-hidden">{{ __('society.past_runs') }}</caption>
        <thead><tr><th scope="col">{{ __('society.period') }}</th><th scope="col">{{ __('messages.date') }}</th><th scope="col" class="right">{{ __('society.result_created') }}</th><th scope="col" class="right">{{ __('society.skipped') }}</th><th scope="col" class="right">{{ __('messages.total') }}</th></tr></thead>
        <tbody>
        @forelse ($runs as $run)
            <tr>
                <td>{{ \App\Society\Support\Period::label($run->period, $months) }}</td>
                <td>{{ $run->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                <td class="right">{{ $run->created_count }}</td>
                <td class="right">{{ $run->skipped_count }}</td>
                <td class="right">@inr($run->total_paise)</td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">{{ __('messages.nothing_yet') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
