@extends('layouts.app')
@section('title', __('pharmacy.sales_title'))
@section('content')
<h1>{{ __('pharmacy.sales_title') }}</h1>

<div class="card table-scroll">
    <table aria-label="{{ __('pharmacy.sales_title') }}">
        <caption>{{ __('pharmacy.sales_title') }}</caption>
        <thead>
        <tr>
            <th scope="col">{{ __('messages.invoice_no') }}</th>
            <th scope="col">{{ __('messages.date') }}</th>
            <th scope="col">{{ __('messages.customer') }}</th>
            <th scope="col" class="right">{{ __('messages.total') }}</th>
            <th scope="col">{{ __('messages.status') }}</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($invoices as $i)
            <tr>
                <td><a href="{{ route('invoices.show', $i) }}">{{ $i->number }}</a></td>
                <td>{{ $i->issue_date->format('d/m/Y') }}</td>
                <td>{{ $i->party?->name ?? '—' }}</td>
                <td class="right">@inr($i->total_paise)</td>
                <td><span class="badge {{ $i->status }}">{{ __('messages.status_' . $i->status) }}</span></td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">{{ __('pharmacy.no_sales') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $invoices->links() }}
@endsection
