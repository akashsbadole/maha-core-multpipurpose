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
    </div>
    <label for="address">{{ __('messages.address') }}</label>
    <textarea id="address" name="address" rows="2" maxlength="500">{{ old('address', $patient->party->address) }}</textarea>
    <label for="allergies">{{ __('clinic.allergies') }}</label>
    <input id="allergies" name="allergies" maxlength="500" value="{{ old('allergies', $patient->allergies) }}">
    <div class="actions">
        <button class="btn">{{ __('messages.save') }}</button>
        <a class="btn secondary" href="{{ route('clinic.patients.show', $patient) }}">{{ __('messages.cancel') }}</a>
    </div>
</form>
@endsection
