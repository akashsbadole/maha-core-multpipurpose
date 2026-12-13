@extends('layouts.app')
@section('title', __('gym.classes_title'))
@section('content')
<h1>{{ __('gym.classes_title') }}</h1>

<div class="card">
<h2>{{ __('gym.add_class') }}</h2>
<form method="post" action="{{ route('gym.classes.store') }}">
@csrf
<div class="row">
<div><label for="name">{{ __('gym.class_name') }}</label><input id="name" name="name" required maxlength="120"></div>
<div><label for="schedule_text">{{ __('gym.schedule_text') }}</label><input id="schedule_text" name="schedule_text" maxlength="200"></div>
<div><label for="capacity">{{ __('gym.capacity') }}</label><input id="capacity" type="number" min="1" name="capacity" required value="20"></div>
</div>
<div class="actions"><button class="btn">{{ __('gym.add_class') }}</button></div>
</form>
</div>

<form method="get" class="card" style="margin-bottom:1rem">
<label for="date">{{ __('messages.date') }}</label><input id="date" type="date" name="date" value="{{ $date }}">
<button class="btn secondary">{{ __('messages.search') }}</button>
</form>

<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('gym.class_name') }}</th><th scope="col">{{ __('gym.schedule_text') }}</th><th scope="col" class="right">{{ __('gym.capacity') }}</th><th scope="col">{{ __('gym.seats_left') }}</th><th scope="col" class="no-print">{{ __('gym.book_class') }}</th></tr></thead>
<tbody>
@forelse ($classes as $c)
<tr><td><strong>{{ $c->name }}</strong></td><td>{{ $c->schedule_text ?? '—' }}</td><td class="right">{{ $c->capacity }}</td><td>{{ max(0, (int)$c->capacity - (int)$c->booked_count) }}</td>
<td class="no-print">
<form method="post" action="{{ route('gym.classes.book', $c) }}" style="display:flex;gap:.25rem">@csrf
<select name="membership_id" required aria-label="{{ __('gym.member') }}">@foreach ($memberships as $m)<option value="{{ $m->id }}">{{ $m->party?->name }}</option>@endforeach</select>
<input type="date" name="on_date" required value="{{ $date }}" aria-label="{{ __('messages.date') }}">
<button class="btn">{{ __('gym.book_class') }}</button></form>
<form method="post" action="{{ route('gym.classes.destroy', $c) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form>
</td></tr>
@empty<tr><td colspan="5" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>

<h2>{{ __('gym.book_class') }} — {{ \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') }}</h2>
@forelse ($bookings as $b)<p>{{ $b->gymClass?->name }} — {{ $b->membership?->party?->name }}</p>@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse
@endsection
