@extends('layouts.app')
@section('title', __('broker.visits_title'))
@section('content')
<h1>{{ __('broker.visits_title') }}</h1>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('broker.scheduled_at') }}</th><th scope="col">{{ __('broker.name') }}</th><th scope="col">{{ __('broker.title') }}</th><th scope="col">{{ __('broker.feedback') }}</th></tr></thead>
<tbody>
@forelse ($visits as $v)
<tr><td>{{ $v->scheduled_at?->format('d/m/Y H:i') }}</td><td><a href="{{ route('broker.leads.show', $v->lead) }}">{{ $v->lead?->name }}</a></td><td>{{ $v->property?->title }}</td><td>{{ $v->feedback ?? '—' }}</td></tr>
@empty<tr><td colspan="4" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
@endsection
