@extends('layouts.app')
@section('title', $batch ? __('coaching.edit_batch') : __('coaching.add_batch'))
@section('content')
<h1>{{ $batch ? __('coaching.edit_batch') : __('coaching.add_batch') }}</h1>
<form class="card" method="post" action="{{ $batch ? route('coaching.batches.update', $batch) : route('coaching.batches.store') }}">
@csrf @if ($batch) @method('PUT') @endif
<div class="row">
<div><label for="name">{{ __('coaching.batch_name') }}</label><input id="name" name="name" required maxlength="120" value="{{ old('name', $batch?->name) }}"></div>
<div><label for="fee">{{ __('coaching.fee') }}</label><input id="fee" type="number" step="0.01" min="0" name="fee" required value="{{ old('fee', $batch ? \App\Support\Money::rupees($batch->fee_paise) : '') }}"></div>
<div><label for="timing">{{ __('coaching.timing') }}</label><input id="timing" name="timing" maxlength="100" value="{{ old('timing', $batch?->timing) }}"></div>
<div><label for="teacher_id">{{ __('coaching.teacher') }}</label><select id="teacher_id" name="teacher_id"><option value="">—</option>@foreach ($teachers as $t)<option value="{{ $t->id }}" @selected((int) old('teacher_id', $batch?->teacher_id) === $t->id)>{{ $t->name }}</option>@endforeach</select></div>
<div><label for="gst_rate">{{ __('photographer.gst_rate') }}</label><select id="gst_rate" name="gst_rate">@foreach (\App\Support\InvoiceCalculator::ALLOWED_GST as $g)<option value="{{ $g }}" @selected((string) old('gst_rate', $batch?->gst_rate ?? '0') === (string)$g)>{{ $g }}</option>@endforeach</select></div>
</div>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('coaching.batches.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
