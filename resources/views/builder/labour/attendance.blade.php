@extends('layouts.app')
@section('title', __('builder.attendance_title'))
@section('content')
<h1>{{ __('builder.attendance_title') }}</h1>
<form method="get" class="card" style="margin-bottom:1rem">
<div class="row">
<div><label for="project_id">{{ __('builder.project') }}</label><select id="project_id" name="project_id" required>@foreach ($projects as $p)<option value="{{ $p->id }}" @selected($projectId === $p->id)>{{ $p->name }}</option>@endforeach</select></div>
<div><label for="date">{{ __('builder.date') }}</label><input id="date" type="date" name="date" value="{{ $date }}"></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('messages.search') }}</button></div>
</form>

@if ($projectId)
<form class="card" method="post" action="{{ route('builder.labour.mark') }}">
@csrf
<input type="hidden" name="project_id" value="{{ $projectId }}">
<input type="hidden" name="on_date" value="{{ $date }}">
<table>
<thead><tr><th>{{ __('builder.name') }}</th><th>{{ __('builder.kind_day') }}/{{ __('builder.kind_piece') }}</th><th>{{ __('builder.qty') }}</th><th>{{ __('builder.rate') }}</th></tr></thead>
<tbody>
@foreach ($workers as $i => $w)
@php($m = $marked[$w->id] ?? null)
<tr><td><input type="hidden" name="rows[{{ $i }}][worker_id]" value="{{ $w->id }}">{{ $w->name }}</td>
<td><select name="rows[{{ $i }}][kind]"><option value="day" @selected(($m?->kind ?? 'day') === 'day')>{{ __('builder.kind_day') }}</option><option value="piece" @selected($m?->kind === 'piece')>{{ __('builder.kind_piece') }}</option></select></td>
<td><input type="number" step="0.001" min="0" name="rows[{{ $i }}][qty]" value="{{ $m?->qty ?? '' }}"></td>
<td><input type="number" step="0.01" min="0" name="rows[{{ $i }}][rate]" value="{{ $m ? \App\Support\Money::rupees((int)$m->rate_paise) : \App\Support\Money::rupees((int)$w->default_rate_paise) }}"></td></tr>
@endforeach
</tbody></table>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button></div>
</form>
@endif
@endsection
