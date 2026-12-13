@extends('layouts.app')
@section('title', $test->name)
@section('content')
<h1>{{ $test->name }} — {{ $test->batch?->name }}</h1>
<p class="muted">{{ $test->on_date?->format('d/m/Y') }} · {{ __('coaching.max_marks') }} {{ rtrim(rtrim((string)$test->max_marks,'0'),'.') }}</p>

<div class="card">
<h2>{{ __('coaching.marks') }}</h2>
<form method="post" action="{{ route('coaching.tests.marks', $test) }}">
@csrf
@foreach ($students as $s)
<div class="row" style="align-items:end">
<div><label for="m_{{ $s->id }}">{{ $s->name }}</label><input id="m_{{ $s->id }}" type="number" step="0.01" min="0" name="marks[{{ $s->id }}]" value="{{ old('marks.'.$s->id, $marks[$s->id]?->marks_obtained) }}"></div>
</div>
@endforeach
<div class="actions"><button class="btn">{{ __('messages.save') }}</button></div>
</form>
</div>

@if ($ranked)
<div class="card"><h2>{{ __('coaching.rank') }}</h2>
@foreach ($ranked as $row)
<p>#{{ $row['rank'] }} {{ $row['mark']->student?->name }} — {{ rtrim(rtrim((string)$row['mark']->marks_obtained,'0'),'.') }}
@if ($row['link']) <a class="btn wa" href="{{ $row['link'] }}" target="_blank" rel="noopener">{{ __('messages.send_reminder') }}</a> @endif</p>
@endforeach
</div>
@endif
@endsection
