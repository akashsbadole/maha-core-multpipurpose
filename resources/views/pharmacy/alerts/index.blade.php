@extends('layouts.app')
@section('title', __('pharmacy.alerts_title'))
@section('content')
<h1>{{ __('pharmacy.alerts_title') }}</h1>

@foreach ([['expired', $expired, 'bad'], ['near', $near, '']] as [$key, $rows, $cls])
    <div class="card table-scroll">
        <h2 class="{{ $cls }}">{{ __('pharmacy.alert_' . $key) }} ({{ $rows->count() }})</h2>
        <table><caption class="visually-hidden">{{ __('pharmacy.alert_' . $key) }}</caption>
            <thead><tr><th scope="col">{{ __('pharmacy.medicine') }}</th><th scope="col">{{ __('pharmacy.batch_no') }}</th><th scope="col">{{ __('pharmacy.expiry') }}</th><th scope="col" class="right">{{ __('pharmacy.qty_in_stock') }}</th><th scope="col" class="right">{{ __('pharmacy.value_at_mrp') }}</th><th scope="col" class="no-print"><span class="visually-hidden">{{ __('messages.actions') }}</span></th></tr></thead>
            <tbody>
            @forelse ($rows as $b)
                <tr>
                    <td>{{ $b->product->name }}</td><td>{{ $b->batch_no }}</td><td>{{ $b->expiry_date->format('m/Y') }}</td>
                    <td class="right">{{ $b->qty_in_stock }}</td><td class="right">@inr($b->qty_in_stock * $b->mrp_paise)</td>
                    <td class="right no-print"><a href="{{ route('pharmacy.stock.edit', $b) }}" aria-label="{{ __('messages.edit_batch_named', ['batch' => $b->batch_no, 'name' => $b->product->name]) }}">{{ __('pharmacy.edit') }}</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">{{ __('messages.nothing_yet') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endforeach

<div class="card table-scroll">
    <h2>{{ __('pharmacy.alert_low') }} ({{ $low->count() }})</h2>
    <table><caption class="visually-hidden">{{ __('pharmacy.alert_low') }}</caption>
        <thead><tr><th scope="col">{{ __('pharmacy.medicine') }}</th><th scope="col" class="right">{{ __('pharmacy.stock') }}</th><th scope="col" class="right">{{ __('pharmacy.reorder_level') }}</th></tr></thead>
        <tbody>
        @forelse ($low as $p)
            <tr><td>{{ $p->name }}</td><td class="right bad">{{ (int) $p->stock }}</td><td class="right">{{ $p->reorder_level }}</td></tr>
        @empty
            <tr><td colspan="3" class="muted">{{ __('messages.nothing_yet') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
