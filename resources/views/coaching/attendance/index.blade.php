@extends('layouts.app')
@section('title', __('coaching.attendance_title'))
@section('content')
<h1>{{ __('coaching.attendance_title') }}</h1>

<form method="get" class="card" style="margin-bottom:1rem">
<div class="row">
<div><label for="batch_id">{{ __('coaching.batch') }}</label><select id="batch_id" name="batch_id" required>@foreach ($batches as $b)<option value="{{ $b->id }}" @selected($batchId === $b->id)>{{ $b->name }}</option>@endforeach</select></div>
<div><label for="date">{{ __('coaching.date') }}</label><input id="date" type="date" name="date" value="{{ $date }}"></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('messages.search') }}</button></div>
</form>

@if ($students)
<form class="card" method="post" action="{{ route('coaching.attendance.mark') }}">
@csrf
<input type="hidden" name="batch_id" value="{{ $batchId }}">
<input type="hidden" name="on_date" value="{{ $date }}">
@foreach ($students as $s)
@php($m = $marked[$s->id] ?? null)
<label style="display:block;padding:.3rem 0;border-bottom:1px solid var(--line)">
<input type="hidden" name="student_ids[]" value="{{ $s->id }}">
<input type="checkbox" name="present[]" value="{{ $s->id }}" @checked($m ? (bool)$m->present : true)> {{ $s->name }} <span class="muted">({{ __('coaching.present') }})</span>
</label>
@endforeach
<div class="actions"><button class="btn">{{ __('messages.save') }}</button></div>
</form>
@endif

@if ($absent)
<div class="card"><h2>{{ __('coaching.absent_today') }}</h2>
@foreach ($absent as $row)
<p>{{ $row['student']?->name }} — {{ $row['guardian']?->name }}
@if ($row['link']) <a class="btn wa" href="{{ $row['link'] }}" target="_blank" rel="noopener">{{ __('messages.send_reminder') }}</a> @endif</p>
@endforeach
</div>
@endif

@if ($low)
<div class="card"><h2 class="bad">{{ __('coaching.low_attendance') }}</h2>
@foreach ($low as $row)<p>{{ $row['student']?->name }} — {{ $row['pct'] }}% ({{ $row['present'] }}/{{ $row['sessions'] }})</p>@endforeach
</div>
@endif
@endsection
