@extends('layouts.app')
@section('title', __('pharmacy.products_title'))
@section('content')
<h1>{{ __('pharmacy.products_title') }}</h1>

<form method="get" class="actions no-print" style="align-items:center">
    <label class="visually-hidden" for="q">{{ __('messages.search') }}</label>
    <input id="q" name="q" value="{{ $q }}" placeholder="{{ __('pharmacy.medicine') }}" style="max-width:320px">
    <button class="btn secondary">{{ __('messages.search') }}</button>
    <a class="btn" href="{{ route('pharmacy.products.create') }}">+ {{ __('pharmacy.add_product') }}</a>
    <a class="btn secondary" href="{{ route('pharmacy.stock.create') }}">{{ __('pharmacy.add_stock') }}</a>
</form>

<div class="card table-scroll">
    <table><caption class="visually-hidden">{{ __('pharmacy.products_title') }}</caption>
        <thead><tr><th scope="col">{{ __('pharmacy.medicine') }}</th><th scope="col">{{ __('pharmacy.unit') }}</th><th scope="col" class="right">{{ __('messages.gst_percent') }}</th><th scope="col" class="right">{{ __('pharmacy.stock') }}</th><th scope="col" class="right">MRP</th><th scope="col" class="no-print"><span class="visually-hidden">{{ __('messages.actions') }}</span></th></tr></thead>
        <tbody>
        @forelse ($products as $p)
            <tr>
                <td>{{ $p->name }} @unless ($p->active)<span class="badge void">{{ __('society.inactive') }}</span>@endunless</td>
                <td>{{ __('pharmacy.unit_' . $p->unit) }}</td>
                <td class="right">{{ rtrim(rtrim((string) $p->gst_rate, '0'), '.') }}%</td>
                <td class="right {{ $p->reorder_level > 0 && (int) $p->stock <= $p->reorder_level ? 'bad' : '' }}">{{ (int) $p->stock }}</td>
                <td class="right">{{ $p->next_mrp_paise ? \App\Support\Money::inr((int) $p->next_mrp_paise) : '—' }}</td>
                <td class="right no-print" style="white-space:nowrap">
                    <a href="{{ route('pharmacy.stock.create', ['product_id' => $p->id]) }}" aria-label="{{ __('messages.add_stock_for', ['name' => $p->name]) }}">{{ __('pharmacy.add_stock') }}</a> ·
                    <a href="{{ route('pharmacy.products.edit', $p) }}" aria-label="{{ __('messages.edit_product_named', ['name' => $p->name]) }}">{{ __('messages.edit') }}</a> ·
                    <form method="post" action="{{ route('pharmacy.products.destroy', $p) }}" style="display:inline" onsubmit="return confirm(@js(__('pharmacy.product_delete_confirm')))">@csrf @method('DELETE')<button class="btn link" aria-label="{{ __('messages.delete_product_named', ['name' => $p->name]) }}">{{ __('pharmacy.delete') }}</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">{{ __('messages.nothing_yet') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $products->links() }}
@endsection
