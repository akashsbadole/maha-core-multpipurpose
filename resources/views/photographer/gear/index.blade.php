@extends('layouts.app')
@section('title', __('photographer.gear_title'))
@section('content')
<h1>{{ __('photographer.gear_title') }}</h1>
<div class="card">
<form method="post" action="{{ route('photographer.gear.store') }}">
@csrf
<div class="row">
<div><label for="name">{{ __('photographer.gear_name') }}</label><input id="name" name="name" required maxlength="150"></div>
<div><label for="status">{{ __('photographer.gear_status') }}</label><select id="status" name="status">@foreach (\App\Photographer\Models\Gear::STATUSES as $s)<option value="{{ $s }}">{{ __('photographer.gstatus_'.$s) }}</option>@endforeach</select></div>
<div><label for="note">{{ __('photographer.note') }}</label><input id="note" name="note" maxlength="255"></div>
</div>
<div class="actions"><button class="btn">{{ __('photographer.add_gear') }}</button></div>
</form>
</div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('photographer.gear_name') }}</th><th scope="col">{{ __('photographer.gear_status') }}</th><th scope="col">{{ __('photographer.assigned_booking') }}</th><th scope="col">{{ __('photographer.note') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($gear as $g)
<tr><td><strong>{{ $g->name }}</strong></td><td>{{ __('photographer.gstatus_'.$g->status) }}</td><td>{{ $g->assignedBooking ? $g->assignedBooking->event_on?->format('d/m/Y') : '—' }}</td><td>{{ $g->note ?? '—' }}</td>
<td class="no-print">
<form method="post" action="{{ route('photographer.gear.update', $g) }}" style="display:flex;gap:.25rem;flex-wrap:wrap">@csrf @method('PUT')
<select name="status" aria-label="{{ __('photographer.gear_status') }}">@foreach (\App\Photographer\Models\Gear::STATUSES as $s)<option value="{{ $s }}" @selected($g->status === $s)>{{ __('photographer.gstatus_'.$s) }}</option>@endforeach</select>
<select name="assigned_booking_id" aria-label="{{ __('photographer.assigned_booking') }}"><option value="">—</option>@foreach ($bookings as $b)<option value="{{ $b->id }}" @selected($g->assigned_booking_id === $b->id)>{{ $b->event_on?->format('d/m/Y') }} {{ $b->party?->name }}</option>@endforeach</select>
<input type="hidden" name="name" value="{{ $g->name }}">
<button class="btn secondary">{{ __('messages.save') }}</button></form>
<form method="post" action="{{ route('photographer.gear.destroy', $g) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form>
</td></tr>
@empty<tr><td colspan="5" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $gear->links() }}
@endsection
