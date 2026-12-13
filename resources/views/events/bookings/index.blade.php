@extends('layouts.app')
@section('title', __('events.bookings_title'))
@section('content')
<h1>{{ __('events.bookings_title') }}</h1>
<div class="actions no-print">
<a class="btn" href="{{ route('events.bookings.create') }}">+ {{ __('events.add_booking') }}</a>
<a class="btn secondary" href="{{ route('events.calendar') }}">{{ __('events.calendar_title') }}</a>
<a class="btn secondary" href="{{ route('events.resources.index') }}">{{ __('events.resources_title') }}</a>
<a class="btn secondary" href="{{ route('events.auspicious.index') }}">{{ __('events.auspicious_title') }}</a>
</div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('events.date_from') }}</th><th scope="col">{{ __('events.title') }}</th><th scope="col">{{ __('events.customer') }}</th><th scope="col">{{ __('events.resource_name') }}</th><th scope="col">{{ __('events.slot') }}</th><th scope="col">{{ __('events.stage') }}</th></tr></thead>
<tbody>
@forelse ($bookings as $b)
<tr><td>{{ $b->date_from?->format('d/m/Y') }}@if ($b->date_to && $b->date_to->ne($b->date_from)) – {{ $b->date_to->format('d/m/Y') }} @endif
@if (isset($auspicious[$b->date_from->toDateString()])) <span class="muted">★ {{ $auspicious[$b->date_from->toDateString()]->label }}</span> @endif
@if ($b->isTentativeExpired()) <span class="bad">{{ __('events.tentative_expired') }}</span> @endif</td>
<td><a href="{{ route('events.bookings.show', $b) }}"><strong>{{ $b->title }}</strong></a></td><td>{{ $b->party?->name }}</td><td>{{ $b->resource?->name }}</td><td>{{ __('events.slot_'.$b->slot) }}</td><td>{{ __('events.stage_'.$b->stage) }}</td></tr>
@empty<tr><td colspan="6" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $bookings->links() }}
@endsection
