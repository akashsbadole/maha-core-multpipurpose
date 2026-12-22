@extends('layouts.app')
@section('title', __('messages.edit_customer'))
@section('content')
<h1>{{ __('messages.edit_customer') }}</h1>
<form class="card" method="post" action="{{ route('clinic.patients.update', $patient) }}">
    @csrf @method('PUT')
    <label for="name">{{ __('messages.name') }}</label>
    <input id="name" name="name" required maxlength="120" value="{{ old('name', $patient->party->name) }}">
    <div class="row">
        <div><label for="phone">{{ __('messages.phone') }}</label><input id="phone" name="phone" type="tel" inputmode="numeric" value="{{ old('phone', $patient->party->phone ? substr($patient->party->phone, 2) : '') }}"></div>
        <div><label for="age">{{ __('clinic.age') }}</label><input id="age" name="age" type="number" min="0" max="120" value="{{ old('age', $patient->age) }}"></div>
        <div>
            <label for="sex">{{ __('clinic.sex') }}</label>
            <select id="sex" name="sex">
                <option value="">—</option>
                @foreach (\App\Clinic\Models\Patient::SEX as $s)<option value="{{ $s }}" @selected(old('sex', $patient->sex) === $s)>{{ __('clinic.sex_' . $s) }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="blood_group">{{ __('clinic.blood_group') }}</label>
            <select id="blood_group" name="blood_group">
                <option value="">—</option>
                @foreach (\App\Clinic\Models\Patient::BLOOD_GROUPS as $bg)<option value="{{ $bg }}" @selected(old('blood_group', $patient->blood_group) === $bg)>{{ $bg }}</option>@endforeach
            </select>
        </div>
    </div>
    <label for="address">{{ __('messages.address') }}</label>
    <textarea id="address" name="address" rows="2" maxlength="500">{{ old('address', $patient->party->address) }}</textarea>
    <label for="allergies">{{ __('clinic.allergies') }}</label>
    <input id="allergies" name="allergies" maxlength="500" value="{{ old('allergies', $patient->allergies) }}">
    <div class="row">
        <div><label for="emergency_contact_name">{{ __('clinic.emergency_contact_name') }}</label><input id="emergency_contact_name" name="emergency_contact_name" maxlength="120" value="{{ old('emergency_contact_name', $patient->emergency_contact_name) }}"></div>
        <div><label for="emergency_contact_phone">{{ __('clinic.emergency_contact_phone') }}</label><input id="emergency_contact_phone" name="emergency_contact_phone" type="tel" inputmode="numeric" maxlength="20" value="{{ old('emergency_contact_phone', $patient->emergency_contact_phone) }}"></div>
    </div>
    <div class="actions">
        <button class="btn">{{ __('messages.save') }}</button>
        <a class="btn secondary" href="{{ route('clinic.patients.show', $patient) }}">{{ __('messages.cancel') }}</a>
    </div>
</form>
@endsection
