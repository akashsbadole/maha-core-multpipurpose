@extends('layouts.app')
@section('title', __('pharmacy.stock_title'))
@section('content')
<h1>{{ __('pharmacy.stock_title') }}</h1>
<div class="actions no-print"><a class="btn" href="{{ route('pharmacy.stock.create') }}">+ {{ __('pharmacy.add_stock') }}</a></div>

<div class="card table-scroll">
    <table><caption class="visually-hidden">{{ __('pharmacy.stock_title') }}</caption>
        <thead><tr><th scope="col">{{ __('pharmacy.medicine') }}</th><th scope="col">{{ __('pharmacy.batch_no') }}</th><th scope="col">{{ __('pharmacy.expiry') }}</th><th scope="col" class="right">{{ __('pharmacy.qty_in_stock') }}</th><th scope="col" class="right">MRP</th><th scope="col" class="no-print"><span class="visually-hidden">{{ __('messages.actions') }}</span></th></tr></thead>
        <tbody>
        @forelse ($batches as $b)
            @php($st = \App\Pharmacy\Support\ExpiryDate::status($b->expiry_date->toDateString(), $today))
            <tr>
                <td>{{ $b->product->name }}</td>
                <td>{{ $b->batch_no }}</td>
                <td>{{ $b->expiry_date->format('m/Y') }} <span class="badge {{ $st === 'expired' ? 'unpaid' : ($st === 'near' ? 'partial' : 'paid') }}">{{ __('pharmacy.exp_' . $st) }}</span></td>
                <td class="right">{{ $b->qty_in_stock }}</td>
                <td class="right">@inr($b->mrp_paise)</td>
                <td class="right no-print" style="white-space:nowrap">
                    <a href="{{ route('pharmacy.stock.edit', $b) }}" aria-label="{{ __('messages.edit_batch_named', ['batch' => $b->batch_no, 'name' => $b->product->name]) }}">{{ __('pharmacy.edit') }}</a> ·
                    <form method="post" action="{{ route('pharmacy.stock.destroy', $b) }}" style="display:inline" onsubmit="return confirm(@js(__('pharmacy.batch_delete_confirm')))">@csrf @method('DELETE')<button class="btn link" aria-label="{{ __('messages.delete_batch_named', ['batch' => $b->batch_no, 'name' => $b->product->name]) }}">{{ __('pharmacy.delete') }}</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">{{ __('messages.nothing_yet') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $batches->links() }}
@endsection
