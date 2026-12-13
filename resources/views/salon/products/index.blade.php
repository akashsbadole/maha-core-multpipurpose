@extends('layouts.app')
@section('title', __('salon.products_title'))
@section('content')
<h1>{{ __('salon.products_title') }}</h1>
<div class="card">
<form method="post" action="{{ route('salon.products.store') }}">
@csrf
<div class="row">
<div><label for="name">{{ __('salon.product_name') }}</label><input id="name" name="name" required maxlength="150"></div>
<div><label for="price">{{ __('salon.price') }}</label><input id="price" type="number" step="0.01" min="0" name="price" required></div>
<div><label for="qty_in_stock">{{ __('salon.qty_in_stock') }}</label><input id="qty_in_stock" type="number" step="0.001" min="0" name="qty_in_stock"></div>
<div><label for="gst_rate">{{ __('salon.gst_rate') }}</label><select id="gst_rate" name="gst_rate">@foreach (\App\Support\InvoiceCalculator::ALLOWED_GST as $g)<option value="{{ $g }}">{{ $g }}</option>@endforeach</select></div>
</div>
<div class="actions"><button class="btn">{{ __('salon.add_product') }}</button></div>
</form>
</div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('salon.product_name') }}</th><th scope="col" class="right">{{ __('salon.price') }}</th><th scope="col" class="right">{{ __('salon.qty_in_stock') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($products as $p)
<tr><td><strong>{{ $p->name }}</strong></td><td class="right">@inr((int)$p->price_paise)</td><td class="right">{{ rtrim(rtrim((string)$p->qty_in_stock,'0'),'.') }}</td>
<td class="no-print right">
<form method="post" action="{{ route('salon.products.update', $p) }}" style="display:inline-flex;gap:.25rem">@csrf @method('PUT')
<input type="hidden" name="name" value="{{ $p->name }}"><input type="hidden" name="price" value="{{ \App\Support\Money::rupees((int)$p->price_paise) }}">
<input type="number" step="0.001" min="0" name="qty_in_stock" value="{{ $p->qty_in_stock }}" aria-label="{{ __('salon.qty_in_stock') }}" style="width:6rem">
<button class="btn secondary">{{ __('messages.save') }}</button></form>
<form method="post" action="{{ route('salon.products.destroy', $p) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form>
</td></tr>
@empty<tr><td colspan="4" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $products->links() }}
@endsection
