@extends('layouts.app')
@section('title', $enquiry ? __('coaching.edit_enquiry') : __('coaching.add_enquiry'))
@section('content')
<h1>{{ $enquiry ? __('coaching.edit_enquiry') : __('coaching.add_enquiry') }}</h1>
<form class="card" method="post" action="{{ $enquiry ? route('coaching.enquiries.update', $enquiry) : route('coaching.enquiries.store') }}">
@csrf @if ($enquiry) @method('PUT') @endif
<div class="row">
<div><label for="name">{{ __('coaching.batch_name') }}</label><input id="name" name="name" required maxlength="120" value="{{ old('name', $enquiry?->name) }}"></div>
<div><label for="phone">{{ __('coaching.phone') }}</label><input id="phone" name="phone" maxlength="20" value="{{ old('phone', $enquiry?->phone) }}"></div>
<div><label for="class_name">{{ __('coaching.class_name') }}</label><input id="class_name" name="class_name" maxlength="50" value="{{ old('class_name', $enquiry?->class_name) }}"></div>
<div><label for="source">{{ __('coaching.source') }}</label><input id="source" name="source" maxlength="100" value="{{ old('source', $enquiry?->source) }}"></div>
<div><label for="status">{{ __('coaching.status') }}</label><select id="status" name="status">@foreach (\App\Coaching\Models\Enquiry::STATUSES as $s)<option value="{{ $s }}" @selected(old('status', $enquiry?->status ?? 'new') === $s)>{{ __('coaching.estatus_'.$s) }}</option>@endforeach</select></div>
<div><label for="follow_up_on">{{ __('coaching.follow_up_on') }}</label><input id="follow_up_on" type="date" name="follow_up_on" value="{{ old('follow_up_on', $enquiry?->follow_up_on?->toDateString()) }}"></div>
</div>
<label for="notes">{{ __('coaching.notes') }}</label>
<textarea id="notes" name="notes" rows="3">{{ old('notes', $enquiry?->notes) }}</textarea>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('coaching.enquiries.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
