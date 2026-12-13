@extends('layouts.app')
@section('title', __('agri.advisories_title'))
@section('content')
<h1>{{ __('agri.advisories_title') }}</h1>
<div class="card">
<form method="post" action="{{ route('agri.advisories.store') }}">
@csrf
<div class="row">
<div><label for="title">{{ __('agri.advisory_title') }}</label><input id="title" name="title" required maxlength="200"></div>
<div><label for="on_date">{{ __('messages.date') }}</label><input id="on_date" type="date" name="on_date" required value="{{ today()->toDateString() }}"></div>
<div><label for="village">{{ __('agri.village') }}</label><select id="village" name="village"><option value="">{{ __('agri.village_all') }}</option>@foreach ($villages as $v)<option value="{{ $v }}">{{ $v }}</option>@endforeach</select></div>
</div>
<label for="body">{{ __('agri.advisory_body') }}</label><textarea id="body" name="body" rows="4" required></textarea>
<div class="actions"><button class="btn">{{ __('agri.add_advisory') }}</button></div>
</form>
</div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('messages.date') }}</th><th scope="col">{{ __('agri.advisory_title') }}</th><th scope="col">{{ __('agri.village') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($advisories as $a)
<tr><td>{{ $a->on_date?->format('d/m/Y') }}</td><td><a href="{{ route('agri.advisories.show', $a) }}"><strong>{{ $a->title }}</strong></a></td><td>{{ $a->village ?? __('agri.village_all') }}</td>
<td class="no-print right"><form method="post" action="{{ route('agri.advisories.destroy', $a) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="4" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $advisories->links() }}
@endsection
