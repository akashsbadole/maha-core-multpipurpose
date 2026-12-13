@extends('layouts.app')
@section('title', __('builder.projects_title'))
@section('content')
<h1>{{ __('builder.projects_title') }}</h1>
<div class="actions no-print">
<a class="btn" href="{{ route('builder.projects.create') }}">+ {{ __('builder.add_project') }}</a>
<a class="btn secondary" href="{{ route('builder.labour.attendance') }}">{{ __('builder.attendance_title') }}</a>
<a class="btn secondary" href="{{ route('builder.labour.wages') }}">{{ __('builder.wages_title') }}</a>
<a class="btn secondary" href="{{ route('builder.workers.index') }}">{{ __('builder.workers_title') }}</a>
</div>
<p class="muted">{{ __('builder.deferred_notice') }}</p>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('builder.project_name') }}</th><th scope="col">{{ __('builder.client') }}</th><th scope="col" class="right">{{ __('builder.contract') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($projects as $p)
<tr><td><a href="{{ route('builder.projects.show', $p) }}"><strong>{{ $p->name }}</strong></a></td><td>{{ $p->client?->name ?? '—' }}</td><td class="right">@inr((int)$p->contract_paise)</td>
<td class="no-print right"><form method="post" action="{{ route('builder.projects.destroy', $p) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="4" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $projects->links() }}
@endsection
