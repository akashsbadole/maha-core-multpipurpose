@extends('layouts.app')
@section('title', __('agri.products_title'))
@section('content')
<h1>{{ __('agri.products_title') }}</h1>
<p class="muted">{{ __('agri.register_notice') }}</p>

<div class="card">
<h2>{{ __('agri.add_product') }}</h2>
<form method="post" action="{{ route('agri.products.store') }}">
@csrf
<div class="row">
<div><label for="name">{{ __('agri.product_name') }}</label><input id="name" name="name" required maxlength="150"></div>
<div><label for="category">{{ __('agri.category') }}</label><select id="category" name="category">@foreach (\App\Agri\Models\Product::CATEGORIES as $c)<option value="{{ $c }}">{{ __('agri.cat_'.$c) }}</option>@endforeach</select></div>
<div><label for="batch_no">{{ __('agri.batch_no') }}</label><input id="batch_no" name="batch_no" required maxlength="80"></div>
<div><label for="expiry_on">{{ __('agri.expiry_on') }}</label><input id="expiry_on" type="date" name="expiry_on"></div>
<div><label for="rate">{{ __('agri.rate') }}</label><input id="rate" type="number" step="0.01" min="0" name="rate" required></div>
<div><label for="qty_in_stock">{{ __('agri.qty_in_stock') }}</label><input id="qty_in_stock" type="number" step="0.001" min="0" name="qty_in_stock"></div>
<div><label for="gst_rate">{{ __('agri.gst_rate') }}</label><select id="gst_rate" name="gst_rate">@foreach (\App\Support\InvoiceCalculator::ALLOWED_GST as $g)<option value="{{ $g }}">{{ $g }}</option>@endforeach</select></div>
</div>
<div class="actions"><button class="btn">{{ __('agri.add_product') }}</button></div>
</form>
</div>

<div class="card">
<h2>{{ __('agri.purchase') }}</h2>
<form method="post" action="{{ route('agri.products.purchase') }}">
@csrf
<div class="row">
<div><label for="company_party_id">{{ __('agri.company') }}</label><select id="company_party_id" name="company_party_id" required>@foreach ($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
<div><label for="pname">{{ __('agri.product_name') }}</label><input id="pname" name="name" required maxlength="150"></div>
<div><label for="pcategory">{{ __('agri.category') }}</label><select id="pcategory" name="category">@foreach (\App\Agri\Models\Product::CATEGORIES as $c)<option value="{{ $c }}">{{ __('agri.cat_'.$c) }}</option>@endforeach</select></div>
<div><label for="pbatch_no">{{ __('agri.batch_no') }}</label><input id="pbatch_no" name="batch_no" required maxlength="80"></div>
<div><label for="pexpiry_on">{{ __('agri.expiry_on') }}</label><input id="pexpiry_on" type="date" name="expiry_on"></div>
<div><label for="prate">{{ __('agri.rate') }}</label><input id="prate" type="number" step="0.01" min="0" name="rate" required></div>
<div><label for="pqty">{{ __('agri.qty') }}</label><input id="pqty" type="number" step="0.001" min="0.001" name="qty" required></div>
<div><label for="company_invoice_no">{{ __('agri.company_invoice_no') }}</label><input id="company_invoice_no" name="company_invoice_no" maxlength="100"></div>
<div><label for="received_on">{{ __('agri.received_on') }}</label><input id="received_on" type="date" name="received_on" required value="{{ today()->toDateString() }}"></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('agri.purchase') }}</button></div>
</form>
</div>

<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('agri.product_name') }}</th><th scope="col">{{ __('agri.category') }}</th><th scope="col">{{ __('agri.batch_no') }}</th><th scope="col">{{ __('agri.expiry_on') }}</th><th scope="col" class="right">{{ __('agri.rate') }}</th><th scope="col" class="right">{{ __('agri.qty_in_stock') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($products as $p)
<tr><td><strong>{{ $p->name }}</strong></td><td>{{ __('agri.cat_'.$p->category) }}</td><td>{{ $p->batch_no }}</td><td>{{ $p->expiry_on?->format('d/m/Y') ?? '—' }}</td><td class="right">@inr((int)$p->rate_paise)</td><td class="right">{{ rtrim(rtrim((string)$p->qty_in_stock,'0'),'.') }}</td>
<td class="no-print right"><form method="post" action="{{ route('agri.products.destroy', $p) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="7" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $products->links() }}
@endsection
