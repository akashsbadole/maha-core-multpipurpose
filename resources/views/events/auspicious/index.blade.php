@extends('layouts.app')
@section('title', __('events.auspicious_title'))
@section('content')
<h1>{{ __('events.auspicious_title') }}</h1>
<p class="muted">{{ __('events.auspicious_hint') }}</p>
<div class="card">
<form method="post" action="{{ route('events.auspicious.store') }}">
@csrf
<div class="row">
<div><label for="on_date">{{ __('events.on_date') }}</label><input id="on_date" type="date" name="on_date" required></div>
<div><label for="label">{{ __('events.notes_label') }}</label><input id="label" name="label" maxlength="120"></div>
</div>
<div class="actions"><button class="btn">{{ __('events.add_auspicious') }}</button></div>
</form>
</div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('events.on_date') }}</th><th scope="col">{{ __('events.notes_label') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($dates as $d)
<tr><td>{{ $d->on_date?->format('d/m/Y') }}</td><td>{{ $d->label ?? '—' }}</td>
<td class="no-print right"><form method="post" action="{{ route('events.auspicious.destroy', $d) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="3" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $dates->links() }}
@endsection
