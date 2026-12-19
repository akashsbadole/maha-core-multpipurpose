@extends('layouts.app')
@section('title', __('driving_school.instructors'))
@section('content')
<h1>{{ __('driving_school.instructors') }}</h1>
<form class="card" method="post" action="{{ route('driving-school.instructors.store') }}">
    @csrf
    <div class="row">
        <div><label for="name">{{ __('driving_school.instructor_name') }}</label><input id="name" name="name" maxlength="120" required value="{{ old('name') }}"></div>
        <div><label for="phone">{{ __('messages.phone') }}</label><input id="phone" name="phone" type="tel" value="{{ old('phone') }}"></div>
        <div><label for="user_id">{{ __('driving_school.linked_staff_user') }}</label><select id="user_id" name="user_id"><option value="">{{ __('driving_school.not_linked') }}</option>@foreach ($users as $user)<option value="{{ $user->id }}" @selected((int) old('user_id') === $user->id)>{{ $user->name }} · {{ __('admin.role_' . $user->role) }}</option>@endforeach</select></div>
    </div>
    @error('user_id')<p class="bad" role="alert">{{ $message }}</p>@enderror
    <button class="btn">{{ __('messages.save') }}</button>
</form>
<div class="table-scroll"><table><thead><tr><th>{{ __('driving_school.instructor_name') }}</th><th>{{ __('messages.phone') }}</th><th>{{ __('driving_school.linked_staff_user') }}</th><th>{{ __('messages.status') }}</th><th>{{ __('messages.actions') }}</th></tr></thead><tbody>
@forelse ($instructors as $instructor)
    <tr><td>{{ $instructor->name }}</td><td>{{ $instructor->phone ?? '—' }}</td><td>{{ $instructor->user?->name ?? __('driving_school.not_linked') }}</td><td>{{ $instructor->active ? __('driving_school.active') : __('driving_school.inactive') }}</td><td><form method="post" action="{{ route('driving-school.instructors.toggle', $instructor) }}">@csrf<button class="btn secondary">{{ $instructor->active ? __('driving_school.deactivate') : __('driving_school.activate') }}</button></form></td></tr>
@empty
    <tr><td colspan="5">{{ __('messages.nothing_yet') }}</td></tr>
@endforelse
</tbody></table></div>
@endsection
