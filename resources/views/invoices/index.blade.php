@extends('layouts.app')
@section('title', __('messages.invoices_title'))
@section('content')
<h1>{{ __('messages.invoices_title') }}</h1>

<div class="actions no-print">
    <a class="btn" href="{{ route('invoices.create') }}">+ {{ __('messages.new_invoice') }}</a>
    <a class="btn secondary" href="{{ route('invoices.index') }}">{{ __('messages.all') }}</a>
    @foreach (['unpaid', 'partial', 'paid', 'void'] as $s)
        <a class="btn secondary" href="{{ route('invoices.index', ['status' => $s]) }}">{{ __('messages.status_' . $s) }}</a>
    @endforeach
</div>

<div class="card table-scroll">
    <table>
        <thead>
        <tr>
            <th>{{ __('messages.invoice_no') }}</th><th>{{ __('messages.customer') }}</th><th>{{ __('messages.issue_date') }}</th>
            <th>{{ __('messages.due_date') }}</th><th class="right">{{ __('messages.total') }}</th><th class="right">{{ __('messages.due') }}</th><th>{{ __('messages.status') }}</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($invoices as $i)
            <tr>
                <td><a href="{{ route('invoices.show', $i) }}">{{ $i->number }}</a></td>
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
