@extends('layouts.app')
@section('title', __('messages.invoices_title'))
@section('content')
<h1>{{ __('messages.invoices_title') }}</h1>

<form method="get" action="{{ route('invoices.index') }}" class="actions no-print" style="align-items:center">
    @if (!empty($status))<input type="hidden" name="status" value="{{ $status }}">@endif
    <input id="q" name="q" value="{{ $q ?? '' }}" placeholder="{{ __('messages.search') }}" aria-label="{{ __('messages.search_invoices') }}" style="max-width:320px">
    <button class="btn secondary">{{ __('messages.search') }}</button>
</form>

<div class="actions no-print">
    @if (auth()->user()?->hasPermission('invoices.create'))
    <a class="btn" href="{{ route('invoices.create') }}">+ {{ __('messages.new_invoice') }}</a>
    @endif
    <a class="btn secondary" href="{{ route('invoices.index', array_filter(['q' => $q ?? null, 'type' => $type ?? null])) }}" @if (empty($status)) aria-current="page" @endif>{{ __('messages.all') }}</a>
    @foreach (['unpaid', 'partial', 'paid', 'void'] as $s)
        <a class="btn secondary" href="{{ route('invoices.index', array_filter(['status' => $s, 'q' => $q ?? null, 'type' => $type ?? null])) }}" @if (($status ?? null) === $s) aria-current="page" @endif>{{ __('messages.status_' . $s) }}</a>
    @endforeach
    <span class="muted" style="margin-left:.5rem">Type:</span>
    @foreach (['invoice' => 'Invoices', 'estimate' => 'Estimates', 'proforma' => 'Proformas'] as $k => $label)
        <a class="btn secondary" href="{{ route('invoices.index', array_filter(['status' => $status ?? null, 'q' => $q ?? null, 'type' => $k])) }}" @if (($type ?? null) === $k) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</div>

<div class="card table-scroll">
    <table><caption class="visually-hidden">{{ __('messages.invoices_title') }}</caption>
        <thead>
        <tr>
            <th scope="col">{{ __('messages.invoice_no') }}</th><th scope="col">{{ __('messages.customer') }}</th><th scope="col">{{ __('messages.issue_date') }}</th>
            <th scope="col">{{ __('messages.due_date') }}</th><th scope="col" class="right">{{ __('messages.total') }}</th><th scope="col" class="right">{{ __('messages.due') }}</th><th scope="col">{{ __('messages.status') }}</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($invoices as $i)
            <tr>
                <td><a href="{{ route('invoices.show', $i) }}">{{ $i->number }}</a>@if(($i->document_type ?? 'invoice') !== 'invoice') <span class="muted" style="font-size:.8em">({{ ucfirst($i->document_type) }})</span>@endif</td>
                <td>{{ $i->party->name }}</td>
                <td>{{ $i->issue_date->format('d/m/Y') }}</td>
                <td>{{ $i->due_date?->format('d/m/Y') ?? '—' }}</td>
                <td class="right">@inr($i->total_paise)</td>
                <td class="right">@inr($i->status === 'void' ? 0 : $i->duePaise())</td>
                <td><span class="badge {{ $i->status }}">{{ __('messages.status_' . $i->status) }}</span></td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">{{ __('messages.nothing_yet') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $invoices->links() }}
@endsection
