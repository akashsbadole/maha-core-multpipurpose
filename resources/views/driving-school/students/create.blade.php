@extends('layouts.app')
@section('title', __('driving_school.new_student'))
@section('content')
<h1>{{ __('driving_school.new_student') }}</h1>
<form class="card" method="post" action="{{ route('driving-school.students.store') }}">
    @csrf
    <input type="hidden" name="enrollment_key" value="{{ old('enrollment_key', $enrollmentKey) }}">
    <label for="name">{{ __('driving_school.student_name') }}</label>
    <input id="name" name="name" maxlength="120" required value="{{ old('name') }}">
    @error('name')<p class="bad" role="alert">{{ $message }}</p>@enderror
    <div class="row">
        <div><label for="phone">{{ __('messages.phone') }}</label><input id="phone" name="phone" type="tel" value="{{ old('phone') }}">@error('phone')<p class="bad" role="alert">{{ $message }}</p>@enderror</div>
        <div><label for="birth_date">{{ __('driving_school.birth_date') }}</label><input id="birth_date" name="birth_date" type="date" max="{{ today()->toDateString() }}" value="{{ old('birth_date') }}">@error('birth_date')<p class="bad" role="alert">{{ $message }}</p>@enderror</div>
        <div><label for="gstin">{{ __('messages.gstin') }}</label><input id="gstin" name="gstin" maxlength="15" value="{{ old('gstin') }}">@error('gstin')<p class="bad" role="alert">{{ $message }}</p>@enderror</div>
    </div>
    <label for="address">{{ __('messages.address') }}</label><textarea id="address" name="address" rows="2" maxlength="500">{{ old('address') }}</textarea>
    <div class="row">
        <div><label for="state_code">{{ __('messages.state') }}</label><select id="state_code" name="state_code"><option value="">—</option>@foreach ($states as $code => $state)<option value="{{ $code }}" @selected(old('state_code') === $code)>{{ $state }} ({{ $code }})</option>@endforeach</select>@error('state_code')<p class="bad" role="alert">{{ $message }}</p>@enderror</div>
        <div><label for="course_id">{{ __('driving_school.course') }}</label><select id="course_id" name="course_id" required><option value="">—</option>@foreach ($courses as $course)<option value="{{ $course->id }}" @selected((int) old('course_id') === $course->id)>{{ $course->name }} — @inr($course->price_paise)</option>@endforeach</select>@error('course_id')<p class="bad" role="alert">{{ $message }}</p>@enderror</div>
    </div>
    <div class="row">
        <div><label for="enrolled_on">{{ __('driving_school.enrolled_on') }}</label><input id="enrolled_on" name="enrolled_on" type="date" max="{{ today()->toDateString() }}" required value="{{ old('enrolled_on', today()->toDateString()) }}">@error('enrolled_on')<p class="bad" role="alert">{{ $message }}</p>@enderror</div>
        <div><label for="due_date">{{ __('driving_school.due_date') }}</label><input id="due_date" name="due_date" type="date" value="{{ old('due_date', today()->addDays(15)->toDateString()) }}">@error('due_date')<p class="bad" role="alert">{{ $message }}</p>@enderror</div>
        <div><label for="place_of_supply_code">{{ __('messages.place_of_supply') }}</label><select id="place_of_supply_code" name="place_of_supply_code"><option value="">—</option>@foreach ($states as $code => $state)<option value="{{ $code }}" @selected(old('place_of_supply_code', $defaultPlaceOfSupply) === $code)>{{ $state }} ({{ $code }})</option>@endforeach</select>@error('place_of_supply_code')<p class="bad" role="alert">{{ $message }}</p>@enderror</div>
    </div>
    <p class="muted">{{ __('driving_school.gst_note') }} {{ __('driving_school.gst_compliance_note') }}</p>
    <div class="actions"><button class="btn">{{ __('driving_school.new_student') }}</button><a class="btn secondary" href="{{ route('driving-school.students.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
<script>
(function () {
    const state = document.getElementById('state_code');
    const gstin = document.getElementById('gstin');
    const place = document.getElementById('place_of_supply_code');
    function syncState() {
        const code = gstin.value.trim().slice(0, 2) || state.value;
        if (code && state.querySelector('option[value="' + code + '"]')) {
            state.value = code;
            place.value = code;
        }
    }
    state.addEventListener('change', syncState);
    gstin.addEventListener('input', syncState);
})();
</script>
@endsection
