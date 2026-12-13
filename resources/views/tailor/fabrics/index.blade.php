@extends('layouts.app')
@section('title', __('tailor.fabrics_title'))
@section('content')
<h1>{{ __('tailor.fabrics_title') }}</h1>
<div class="card">
<form method="post" action="{{ route('tailor.fabrics.store') }}">
@csrf
<div class="row">
<div><label for="name">{{ __('tailor.name') }}</label><input id="name" name="name" required maxlength="150"></div>
<div><label for="qty_meters">{{ __('tailor.qty_meters') }}</label><input id="qty_meters" type="number" step="0.001" min="0" name="qty_meters"></div>
<div><label for="rate">{{ __('tailor.rate_per_meter') }}</label><input id="rate" type="number" step="0.01" min="0" name="rate_per_meter"></div>
</div>
<div class="actions"><button class="btn">{{ __('tailor.add_fabric') }}</button></div>
</form>
</div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('tailor.name') }}</th><th scope="col" class="right">{{ __('tailor.qty_meters') }}</th><th scope="col" class="right">{{ __('tailor.rate_per_meter') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($fabrics as $f)
<tr><td><strong>{{ $f->name }}</strong></td><td class="right">{{ rtrim(rtrim((string)$f->qty_meters,'0'),'.') }}</td><td class="right">@inr((int)$f->rate_paise_per_meter)</td>
<td class="no-print right">
<form method="post" action="{{ route('tailor.fabrics.update', $f) }}" style="display:inline-flex;gap:.25rem">@csrf @method('PUT')
<input type="hidden" name="name" value="{{ $f->name }}"><input type="hidden" name="rate_per_meter" value="{{ \App\Support\Money::rupees((int)$f->rate_paise_per_meter) }}">
<input type="number" step="0.001" min="0" name="qty_meters" value="{{ $f->qty_meters }}" aria-label="{{ __('tailor.qty_meters') }}" style="width:7rem">
<button class="btn secondary">{{ __('messages.save') }}</button></form>
<form method="post" action="{{ route('tailor.fabrics.destroy', $f) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form>
</td></tr>
@empty<tr><td colspan="4" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $fabrics->links() }}
@endsection
