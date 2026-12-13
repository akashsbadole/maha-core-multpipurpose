@extends('layouts.app')
@section('title', $student->name)
@section('content')
<h1>{{ $student->name }}</h1>
<p class="muted">{{ __('coaching.guardian') }}: {{ $student->party?->name }} @if ($student->class_name) · {{ $student->class_name }} @endif</p>

<div class="card">
<h2>{{ __('coaching.batch') }}</h2>
@forelse ($student->enrollments as $e)
<p>{{ $e->batch?->name }} · {{ __('coaching.joined_on') }} {{ $e->joined_on?->format('d/m/Y') }} @if ($e->ended_on) · {{ $e->ended_on->format('d/m/Y') }} @endif · @inr((int)$e->discount_paise) {{ __('coaching.discount') }}</p>
@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse
<form method="post" action="{{ route('coaching.students.enroll', $student) }}">
@csrf
<div class="row">
<div><label for="batch_id">{{ __('coaching.batch') }}</label><select id="batch_id" name="batch_id" required>@foreach ($batches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
<div><label for="joined_on">{{ __('coaching.joined_on') }}</label><input id="joined_on" type="date" name="joined_on" required value="{{ today()->toDateString() }}"></div>
<div><label for="discount">{{ __('coaching.discount') }}</label><input id="discount" type="number" step="0.01" min="0" name="discount"></div>
<div><label for="fee_due_day">{{ __('coaching.fee_due_day') }}</label><input id="fee_due_day" type="number" min="1" max="31" name="fee_due_day"></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('coaching.enroll') }}</button></div>
</form>
</div>

@if ($student->testMarks->isNotEmpty())
<div class="card"><h2>{{ __('coaching.tests_title') }}</h2>
@foreach ($student->testMarks as $m)<p>{{ $m->test?->name }} — {{ rtrim(rtrim((string)$m->marks_obtained,'0'),'.') }}/{{ rtrim(rtrim((string)$m->test?->max_marks,'0'),'.') }}</p>@endforeach
</div>
@endif
@endsection
