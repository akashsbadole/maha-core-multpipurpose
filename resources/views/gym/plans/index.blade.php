@extends('layouts.app')
@section('title', __('gym.plans_title'))
@section('content')
<h1>{{ __('gym.plans_title') }}</h1>
<div class="actions no-print">
<a class="btn" href="{{ route('gym.plans.create') }}">+ {{ __('gym.add_plan') }}</a>
<a class="btn secondary" href="{{ route('gym.memberships.index') }}">{{ __('gym.members_title') }}</a>
<a class="btn secondary" href="{{ route('gym.checkin.page') }}">{{ __('gym.checkin_title') }}</a>
<a class="btn secondary" href="{{ route('gym.memberships.lists') }}">{{ __('gym.expiring_title') }}</a>
<a class="btn secondary" href="{{ route('gym.pt.index') }}">{{ __('gym.pt_title') }}</a>
<a class="btn secondary" href="{{ route('gym.classes.index') }}">{{ __('gym.classes_title') }}</a>
</div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('gym.plan_name') }}</th><th scope="col">{{ __('gym.duration_months') }}</th><th scope="col" class="right">{{ __('gym.price') }}</th><th scope="col" class="right">{{ __('gym.joining_fee') }}</th><th scope="col">{{ __('gym.active') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($plans as $p)
<tr><td><strong>{{ $p->name }}</strong></td><td>{{ $p->duration_months }}</td><td class="right">@inr($p->price_paise)</td><td class="right">@inr($p->joining_fee_paise)</td><td>{{ $p->active ? '✓' : '—' }}</td>
<td class="no-print right" style="white-space:nowrap"><a href="{{ route('gym.plans.edit', $p) }}">{{ __('messages.edit') }}</a>
<form method="post" action="{{ route('gym.plans.destroy', $p) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="6" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $plans->links() }}
@endsection
