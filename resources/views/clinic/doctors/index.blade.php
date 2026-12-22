@extends('layouts.app')
@section('title', __('clinic.doctors_title'))
@section('content')
<div class="inv-head">
    <h1 style="margin:0">{{ __('clinic.doctors_title') }}</h1>
    <a class="btn no-print" href="{{ route('clinic.doctors.create') }}">+ {{ __('clinic.new_doctor') }}</a>
</div>
<div class="actions no-print">
    <a class="btn secondary" href="{{ route('clinic.departments.index') }}">{{ __('clinic.departments_title') }}</a>
    <a class="btn secondary" href="{{ route('clinic.services.index') }}">{{ __('clinic.services_title') }}</a>
    <a class="btn secondary" href="{{ route('clinic.today') }}">{{ __('clinic.nav_today') }}</a>
</div>
<div class="card table-scroll">
    <table>
        <caption class="visually-hidden">{{ __('clinic.doctors_title') }}</caption>
        <thead><tr>
            <th scope="col">{{ __('clinic.doctor_name') }}</th>
            <th scope="col">{{ __('clinic.department') }}</th>
            <th scope="col">{{ __('clinic.specialization') }}</th>
            <th scope="col" class="right">{{ __('clinic.consultation_fee') }}</th>
            <th scope="col">{{ __('clinic.photo') }}</th>
            <th scope="col">{{ __('clinic.active') }}</th>
            <th scope="col" class="no-print"><span class="visually-hidden">{{ __('messages.actions') }}</span></th>
        </tr></thead>
        <tbody>
        @forelse ($doctors as $doctor)
            <tr>
                <td><strong>{{ $doctor->name }}</strong>@if ($doctor->qualification)<div class="muted">{{ $doctor->qualification }}</div>@endif</td>
                <td>{{ $doctor->department?->name ?? '—' }}</td>
                <td>{{ $doctor->specialization ?? '—' }}</td>
                <td class="right">@inr($doctor->consultation_fee_paise)</td>
                <td>{{ $doctor->photo_path ? '✓' : '—' }}</td>
                <td>{{ $doctor->is_active ? '✓' : '—' }}</td>
                <td class="right no-print" style="white-space:nowrap">
                    <a href="{{ route('clinic.doctors.edit', $doctor) }}">{{ __('messages.edit') }}</a>
                    <form method="post" action="{{ route('clinic.doctors.destroy', $doctor) }}" style="display:inline" onsubmit="return confirm(@js(__('clinic.doctor_delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">{{ __('clinic.no_doctors') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $doctors->links() }}
@endsection
