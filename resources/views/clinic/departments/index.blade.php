@extends('layouts.app')
@section('title', __('clinic.departments_title'))
@section('content')
<div class="inv-head">
    <h1 style="margin:0">{{ __('clinic.departments_title') }}</h1>
    <a class="btn no-print" href="{{ route('clinic.departments.create') }}">+ {{ __('clinic.new_department') }}</a>
</div>
<div class="actions no-print">
    <a class="btn secondary" href="{{ route('clinic.doctors.index') }}">{{ __('clinic.doctors_title') }}</a>
    <a class="btn secondary" href="{{ route('clinic.services.index') }}">{{ __('clinic.services_title') }}</a>
    <a class="btn secondary" href="{{ route('clinic.today') }}">{{ __('clinic.nav_today') }}</a>
</div>
<div class="card table-scroll">
    <table>
        <caption class="visually-hidden">{{ __('clinic.departments_title') }}</caption>
        <thead><tr>
            <th scope="col">{{ __('clinic.department_name') }}</th>
            <th scope="col">{{ __('clinic.doctors_title') }}</th>
            <th scope="col">{{ __('clinic.services_title') }}</th>
            <th scope="col">{{ __('clinic.sort_order') }}</th>
            <th scope="col">{{ __('clinic.active') }}</th>
            <th scope="col" class="no-print"><span class="visually-hidden">{{ __('messages.actions') }}</span></th>
        </tr></thead>
        <tbody>
        @forelse ($departments as $d)
            <tr>
                <td><strong>{{ $d->name }}</strong>@if ($d->description)<div class="muted">{{ \Illuminate\Support\Str::limit($d->description, 120) }}</div>@endif</td>
                <td>{{ $d->doctors_count }}</td>
                <td>{{ $d->clinic_services_count }}</td>
                <td>{{ $d->sort_order }}</td>
                <td>{{ $d->is_active ? '✓' : '—' }}</td>
                <td class="right no-print" style="white-space:nowrap">
                    <a href="{{ route('clinic.departments.edit', $d) }}">{{ __('messages.edit') }}</a>
                    <form method="post" action="{{ route('clinic.departments.destroy', $d) }}" style="display:inline" onsubmit="return confirm(@js(__('clinic.department_delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">{{ __('clinic.no_departments') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $departments->links() }}
@endsection
