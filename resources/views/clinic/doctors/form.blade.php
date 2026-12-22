@extends('layouts.app')
@section('title', $doctor ? __('clinic.edit_doctor') : __('clinic.new_doctor'))
@section('content')
<h1>{{ $doctor ? __('clinic.edit_doctor') : __('clinic.new_doctor') }}</h1>
<form class="card" method="post" enctype="multipart/form-data" action="{{ $doctor ? route('clinic.doctors.update', $doctor) : route('clinic.doctors.store') }}">
    @csrf @if ($doctor) @method('PUT') @endif
    <div class="row">
        <div>
            <label for="name">{{ __('clinic.doctor_name') }}</label>
            <input id="name" name="name" required maxlength="150" value="{{ old('name', $doctor?->name) }}">
        </div>
        <div>
            <label for="department_id">{{ __('clinic.department') }}</label>
            <select id="department_id" name="department_id">
                <option value="">{{ __('clinic.any_department') }}</option>
                @foreach ($departments as $d)
                    <option value="{{ $d->id }}" @selected((string) old('department_id', $doctor?->department_id) === (string) $d->id)>{{ $d->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="specialization">{{ __('clinic.specialization') }}</label>
            <input id="specialization" name="specialization" maxlength="150" value="{{ old('specialization', $doctor?->specialization) }}">
        </div>
    </div>
    <div class="row">
        <div>
            <label for="qualification">{{ __('clinic.qualification') }}</label>
            <input id="qualification" name="qualification" maxlength="150" value="{{ old('qualification', $doctor?->qualification) }}">
        </div>
        <div>
            <label for="registration_no">{{ __('clinic.registration_no') }}</label>
            <input id="registration_no" name="registration_no" maxlength="80" value="{{ old('registration_no', $doctor?->registration_no) }}">
        </div>
        <div>
            <label for="experience_years">{{ __('clinic.experience_years') }}</label>
            <input id="experience_years" name="experience_years" type="number" min="0" max="80" value="{{ old('experience_years', $doctor?->experience_years) }}">
        </div>
        <div>
            <label for="consultation_fee">{{ __('clinic.consultation_fee') }}</label>
            <input id="consultation_fee" name="consultation_fee" type="number" step="0.01" min="0" value="{{ old('consultation_fee', $doctor ? \App\Support\Money::rupees($doctor->consultation_fee_paise) : '0') }}">
        </div>
    </div>
    <div class="row">
        <div>
            <label for="phone">{{ __('messages.phone') }}</label>
            <input id="phone" name="phone" type="tel" inputmode="numeric" maxlength="20" value="{{ old('phone', $doctor?->phone) }}">
        </div>
        <div>
            <label for="email">{{ __('messages.email') }}</label>
            <input id="email" name="email" type="email" maxlength="190" value="{{ old('email', $doctor?->email) }}">
        </div>
        <div>
            <label for="availability">{{ __('clinic.availability') }}</label>
            <input id="availability" name="availability" maxlength="255" value="{{ old('availability', $doctor?->availability) }}" placeholder="{{ __('clinic.availability_placeholder') }}">
        </div>
    </div>
    <label for="bio">{{ __('clinic.bio') }}</label>
    <textarea id="bio" name="bio" rows="4" maxlength="5000">{{ old('bio', $doctor?->bio) }}</textarea>
    <div class="row">
        <div>
            <label for="photo">{{ __('clinic.photo') }}</label>
            <input id="photo" name="photo" type="file" accept="image/*">
            @if ($doctor?->photo_path)
                <label style="display:flex;gap:.5rem;align-items:center;margin-top:.4rem;font-weight:400"><input type="checkbox" name="remove_photo" value="1"> {{ __('clinic.remove_photo') }}</label>
            @endif
        </div>
        <div>
            <label for="sort_order">{{ __('clinic.sort_order') }}</label>
            <input id="sort_order" name="sort_order" type="number" min="0" max="9999" value="{{ old('sort_order', $doctor?->sort_order ?? 0) }}">
        </div>
        <div>
            <label for="is_active">{{ __('clinic.active') }}</label>
            <input type="hidden" name="is_active" value="0">
            <label style="display:flex;gap:.5rem;align-items:center;font-weight:400"><input type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $doctor?->is_active ?? true))> {{ __('clinic.active') }}</label>
        </div>
    </div>
    <div class="actions">
        <button class="btn">{{ __('messages.save') }}</button>
        <a class="btn secondary" href="{{ route('clinic.doctors.index') }}">{{ __('messages.cancel') }}</a>
    </div>
</form>
@endsection
