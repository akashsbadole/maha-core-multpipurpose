@extends('layouts.app')
@section('title', __('gym.members_title'))
@section('content')
<h1>{{ __('gym.members_title') }}</h1>
<div class="actions no-print">
<a class="btn" href="{{ route('gym.memberships.create') }}">+ {{ __('gym.join') }}</a>
<a class="btn secondary" href="{{ route('gym.checkin.page') }}">{{ __('gym.checkin_title') }}</a>
<a class="btn secondary" href="{{ route('gym.memberships.lists') }}">{{ __('gym.expiring_title') }}</a>
</div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('gym.member') }}</th><th scope="col">{{ __('gym.plan') }}</th><th scope="col">{{ __('gym.start_on') }}</th><th scope="col">{{ __('gym.end_on') }}</th><th scope="col">{{ __('gym.status') }}</th><th scope="col" class="right">{{ __('gym.due') }}</th></tr></thead>
<tbody>
@forelse ($memberships as $m)
<tr><td><a href="{{ route('gym.memberships.show', $m) }}"><strong>{{ $m->party?->name }}</strong></a></td><td>{{ $m->plan?->name }}</td><td>{{ $m->start_on?->format('d/m/Y') }}</td><td>{{ $m->end_on?->format('d/m/Y') }}</td>
<td>{{ $m->isExpired() ? __('gym.status_expired') : __('gym.status_active') }}</td><td class="right bad">@inr($m->invoice?->duePaise() ?? 0)</td></tr>
@empty<tr><td colspan="6" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $memberships->links() }}
@endsection
