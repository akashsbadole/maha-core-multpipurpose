@extends('layouts.app')
@section('title', __('agri.seasons_title'))
@section('content')
<h1>{{ __('agri.seasons_title') }}</h1>
<div class="actions no-print">
<a class="btn secondary" href="{{ route('agri.sales.index') }}">{{ __('agri.sales_title') }}</a>
<a class="btn secondary" href="{{ route('agri.farmers.index') }}">{{ __('agri.farmers_title') }}</a>
<a class="btn secondary" href="{{ route('agri.products.index') }}">{{ __('agri.products_title') }}</a>
<a class="btn secondary" href="{{ route('agri.village') }}">{{ __('agri.village_title') }}</a>
<a class="btn secondary" href="{{ route('agri.targets.index') }}">{{ __('agri.targets_title') }}</a>
<a class="btn secondary" href="{{ route('agri.advisories.index') }}">{{ __('agri.advisories_title') }}</a>
</div>
<div class="card">
<form method="post" action="{{ route('agri.seasons.store') }}">
@csrf
<div class="row">
<div><label for="name">{{ __('agri.season_name') }}</label><input id="name" name="name" required maxlength="60"></div>
<div><label for="year_label">{{ __('agri.year_label') }}</label><input id="year_label" name="year_label" maxlength="30"></div>
<div><label for="starts_on">{{ __('agri.starts_on') }}</label><input id="starts_on" type="date" name="starts_on"></div>
<div><label for="ends_on">{{ __('agri.ends_on') }}</label><input id="ends_on" type="date" name="ends_on"></div>
</div>
<div class="actions"><button class="btn">{{ __('agri.add_season') }}</button></div>
</form>
</div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('agri.season_name') }}</th><th scope="col">{{ __('agri.year_label') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($seasons as $s)
<tr><td><a href="{{ route('agri.seasons.summary', $s) }}"><strong>{{ $s->label() }}</strong></a></td><td>{{ $s->year_label ?? '—' }}</td>
<td class="no-print right"><form method="post" action="{{ route('agri.seasons.destroy', $s) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="3" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $seasons->links() }}
@endsection
