@extends('layouts.app')
@section('title', __('tailor.orders_title'))
@section('content')
<h1>{{ __('tailor.orders_title') }}</h1>
<div class="actions no-print">
<a class="btn" href="{{ route('tailor.orders.create') }}">+ {{ __('tailor.add_order') }}</a>
<a class="btn secondary" href="{{ route('tailor.profiles.index') }}">{{ __('tailor.profiles_title') }}</a>
<a class="btn secondary" href="{{ route('tailor.workers.index') }}">{{ __('tailor.workers_title') }}</a>
<a class="btn secondary" href="{{ route('tailor.wages.index') }}">{{ __('tailor.wages_title') }}</a>
<a class="btn secondary" href="{{ route('tailor.fabrics.index') }}">{{ __('tailor.fabrics_title') }}</a>
</div>

@if ($overdue->isNotEmpty())
<div class="card"><h2 class="bad">{{ __('tailor.overdue') }}</h2>
<p>@foreach ($overdue as $o)<a href="{{ route('tailor.orders.show', $o) }}">#{{ $o->id }} {{ $o->party?->name }} ({{ $o->delivery_on?->format('d/m/Y') }})</a>@if (!$loop->last) · @endif @endforeach</p></div>
@endif
@if ($dueThisWeek->isNotEmpty())
<div class="card"><h2>{{ __('tailor.due_this_week') }}</h2>
<p>@foreach ($dueThisWeek as $o)<a href="{{ route('tailor.orders.show', $o) }}">#{{ $o->id }} {{ $o->party?->name }} ({{ $o->delivery_on?->format('d/m/Y') }})</a>@if (!$loop->last) · @endif @endforeach</p></div>
@endif
@foreach ($overloadedDays as $day => $count)
<p class="bad">{{ __('tailor.overloaded') }}: {{ \Illuminate\Support\Carbon::parse($day)->format('d/m/Y') }} — {{ $count }}/{{ $capacity }}</p>
@endforeach

<div class="card table-scroll"><table>
<thead><tr><th scope="col">#</th><th scope="col">{{ __('tailor.customer') }}</th><th scope="col">{{ __('tailor.garment') }}</th><th scope="col">{{ __('tailor.delivery_on') }}</th><th scope="col">{{ __('tailor.status') }}</th><th scope="col">{{ __('tailor.worker') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($orders as $o)
<tr><td><a href="{{ route('tailor.orders.show', $o) }}"><strong>#{{ $o->id }}</strong></a></td><td>{{ $o->party?->name }}</td><td>{{ __('tailor.garment_'.$o->garment_type) }}</td><td>{{ $o->delivery_on?->format('d/m/Y') }}</td><td>{{ __('tailor.status_'.$o->status) }}</td><td>{{ $o->worker?->name ?? '—' }}</td>
<td class="no-print right"><form method="post" action="{{ route('tailor.orders.destroy', $o) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="7" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $orders->links() }}
@endsection
