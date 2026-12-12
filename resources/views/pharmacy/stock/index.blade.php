@extends('layouts.app')
@section('title', __('pharmacy.stock_title'))
@section('content')
<h1>{{ __('pharmacy.stock_title') }}</h1>
<div class="actions no-print"><a class="btn" href="{{ route('pharmacy.stock.create') }}">+ {{ __('pharmacy.add_stock') }}</a></div>

<div class="card table-scroll">
    <table>
        <thead><tr><th>{{ __('pharmacy.medicine') }}</th><th>{{ __('pharmacy.batch_no') }}</th><th>{{ __('pharmacy.expiry') }}</th><th class="right">{{ __('pharmacy.qty_in_stock') }}</th><th class="right">MRP</th></tr></thead>
        <tbody>
        @forelse ($batches as $b)
            @php($st = \App\Pharmacy\Support\ExpiryDate::status($b->expiry_date->toDateString(), $today))
            <tr>
                <td>{{ $b->product->name }}</td>
                <td>{{ $b->batch_no }}</td>
                <td>{{ $b->expiry_date->format('m/Y') }} <span class="badge {{ $st === 'expired' ? 'unpaid' : ($st === 'near' ? 'partial' : 'paid') }}">{{ __('pharmacy.exp_' . $st) }}</span></td>
                <td class="right">{{ $b->qty_in_stock }}</td>
                <td class="right">@inr($b->mrp_paise)</td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">{{ __('messages.nothing_yet') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $batches->links() }}
@endsection
