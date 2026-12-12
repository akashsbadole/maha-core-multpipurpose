@extends('layouts.app')
@section('title', __('pharmacy.products_title'))
@section('content')
<h1>{{ __('pharmacy.products_title') }}</h1>

<form method="get" class="actions no-print" style="align-items:center">
    <input name="q" value="{{ $q }}" placeholder="{{ __('pharmacy.medicine') }}" style="max-width:320px">
    <button class="btn secondary">{{ __('messages.search') }}</button>
    <a class="btn" href="{{ route('pharmacy.products.create') }}">+ {{ __('pharmacy.add_product') }}</a>
    <a class="btn secondary" href="{{ route('pharmacy.stock.create') }}">{{ __('pharmacy.add_stock') }}</a>
</form>

<div class="card table-scroll">
    <table>
        <thead><tr><th>{{ __('pharmacy.medicine') }}</th><th>{{ __('pharmacy.unit') }}</th><th class="right">{{ __('messages.gst_percent') }}</th><th class="right">{{ __('pharmacy.stock') }}</th><th class="right">MRP</th><th class="no-print"></th></tr></thead>
        <tbody>
        @forelse ($products as $p)
            <tr>
                <td>{{ $p->name }} @unless ($p->active)<span class="badge void">{{ __('society.inactive') }}</span>@endunless</td>
                <td>{{ __('pharmacy.unit_' . $p->unit) }}</td>
                <td class="right">{{ rtrim(rtrim((string) $p->gst_rate, '0'), '.') }}%</td>
                <td class="right {{ $p->reorder_level > 0 && (int) $p->stock <= $p->reorder_level ? 'bad' : '' }}">{{ (int) $p->stock }}</td>
                <td class="right">{{ $p->next_mrp_paise ? \App\Support\Money::inr((int) $p->next_mrp_paise) : '—' }}</td>
                <td class="right no-print">
                    <a href="{{ route('pharmacy.stock.create', ['product_id' => $p->id]) }}">{{ __('pharmacy.add_stock') }}</a> ·
                    <a href="{{ route('pharmacy.products.edit', $p) }}">{{ __('messages.edit_customer') }}</a>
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
