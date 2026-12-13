@extends('layouts.app')
@section('title', __('agri.targets_title'))
@section('content')
<h1>{{ __('agri.targets_title') }}</h1>
<div class="card">
<form method="post" action="{{ route('agri.targets.store') }}">
@csrf
<div class="row">
<div><label for="company_party_id">{{ __('agri.company') }}</label><select id="company_party_id" name="company_party_id" required>@foreach ($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
<div><label for="season_id">{{ __('agri.season') }}</label><select id="season_id" name="season_id"><option value="">—</option>@foreach ($seasons as $s)<option value="{{ $s->id }}">{{ $s->label() }}</option>@endforeach</select></div>
<div><label for="category">{{ __('agri.category') }}</label><select id="category" name="category"><option value="">—</option>@foreach (\App\Agri\Models\Product::CATEGORIES as $c)<option value="{{ $c }}">{{ __('agri.cat_'.$c) }}</option>@endforeach</select></div>
<div><label for="target_qty">{{ __('agri.target_qty') }}</label><input id="target_qty" type="number" step="0.001" min="0" name="target_qty"></div>
<div><label for="target_amount">{{ __('agri.target_amount') }}</label><input id="target_amount" type="number" step="0.01" min="0" name="target_amount"></div>
</div>
<label for="scheme_notes">{{ __('agri.scheme_notes') }}</label><textarea id="scheme_notes" name="scheme_notes" rows="2"></textarea>
<div class="actions"><button class="btn">{{ __('agri.add_target') }}</button></div>
</form>
</div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('agri.company') }}</th><th scope="col">{{ __('agri.season') }}</th><th scope="col" class="right">{{ __('agri.achieved') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($targets as $t)
@php($p = $progress[$t->id])
<tr><td><strong>{{ $t->company?->name }}</strong><br><span class="muted">{{ $t->scheme_notes }}</span></td><td>{{ $t->season?->label() ?? '—' }}{{ $t->category ? ' · '.__('agri.cat_'.$t->category) : '' }}</td>
<td class="right">{{ __('agri.qty') }} {{ rtrim(rtrim((string)$p['qty'],'0'),'.') }}@if ($p['qty_pct'] !== null) ({{ $p['qty_pct'] }}%) @endif · @inr((int)$p['amount_paise'])@if ($p['amount_pct'] !== null) ({{ $p['amount_pct'] }}%) @endif</td>
<td class="no-print right"><form method="post" action="{{ route('agri.targets.destroy', $t) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="4" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $targets->links() }}
@endsection
