@extends('layouts.app')
@section('title', __('events.resources_title'))
@section('content')
<h1>{{ __('events.resources_title') }}</h1>
<div class="actions no-print">
<a class="btn" href="{{ route('events.resources.create') }}">+ {{ __('events.add_resource') }}</a>
<a class="btn secondary" href="{{ route('events.calendar') }}">{{ __('events.calendar_title') }}</a>
<a class="btn secondary" href="{{ route('events.auspicious.index') }}">{{ __('events.auspicious_title') }}</a>
<a class="btn secondary" href="{{ route('events.packages.index') }}">{{ __('events.packages_title') }}</a>
</div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('events.resource_name') }}</th><th scope="col">{{ __('events.kind') }}</th><th scope="col" class="right">{{ __('events.capacity') }}</th><th scope="col">{{ __('events.active') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($resources as $r)
<tr><td><strong>{{ $r->name }}</strong></td><td>{{ __('events.kind_'.$r->kind) }}</td><td class="right">{{ $r->capacity ?? '—' }}</td><td>{{ $r->active ? '✓' : '—' }}</td>
<td class="no-print right" style="white-space:nowrap"><a href="{{ route('events.resources.edit', $r) }}">{{ __('messages.edit') }}</a>
<form method="post" action="{{ route('events.resources.destroy', $r) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="5" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $resources->links() }}
@endsection
