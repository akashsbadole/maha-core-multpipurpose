@extends('layouts.app')
@section('title', __('photographer.crew_title'))
@section('content')
<h1>{{ __('photographer.crew_title') }}</h1>
<div class="actions no-print"><a class="btn" href="{{ route('photographer.crew.create') }}">+ {{ __('photographer.add_crew') }}</a>
<a class="btn secondary" href="{{ route('photographer.gear.index') }}">{{ __('photographer.gear_title') }}</a></div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('photographer.name') }}</th><th scope="col">{{ __('photographer.phone') }}</th><th scope="col">{{ __('photographer.role_note') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($crew as $c)
<tr><td><strong>{{ $c->name }}</strong></td><td>{{ $c->phone ? '+'.$c->phone : '—' }}</td><td>{{ $c->role_note ?? '—' }}</td>
<td class="no-print right" style="white-space:nowrap"><a href="{{ route('photographer.crew.edit', $c) }}">{{ __('messages.edit') }}</a>
<form method="post" action="{{ route('photographer.crew.destroy', $c) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="4" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $crew->links() }}
@endsection
