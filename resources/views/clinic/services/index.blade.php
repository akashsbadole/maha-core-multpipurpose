@extends('layouts.app')
@section('title', __('clinic.services_title'))
@section('content')
<div class="inv-head">
    <h1 style="margin:0">{{ __('clinic.services_title') }}</h1>
    <a class="btn no-print" href="{{ route('clinic.services.create') }}">+ {{ __('clinic.new_service') }}</a>
</div>
<div class="actions no-print">
    <a class="btn secondary" href="{{ route('clinic.doctors.index') }}">{{ __('clinic.doctors_title') }}</a>
    <a class="btn secondary" href="{{ route('clinic.departments.index') }}">{{ __('clinic.departments_title') }}</a>
    <a class="btn secondary" href="{{ route('clinic.today') }}">{{ __('clinic.nav_today') }}</a>
</div>
<div class="card table-scroll">
    <table>
        <caption class="visually-hidden">{{ __('clinic.services_title') }}</caption>
        <thead><tr>
            <th scope="col">{{ __('clinic.service_name') }}</th>
            <th scope="col">{{ __('clinic.department') }}</th>
            <th scope="col" class="right">{{ __('clinic.service_price') }}</th>
            <th scope="col" class="right">{{ __('clinic.service_gst') }}</th>
            <th scope="col">{{ __('clinic.active') }}</th>
            <th scope="col" class="no-print"><span class="visually-hidden">{{ __('messages.actions') }}</span></th>
        </tr></thead>
        <tbody>
        @forelse ($services as $s)
            <tr>
                <td><strong>{{ $s->name }}</strong>@if ($s->description)<div class="muted">{{ \Illuminate\Support\Str::limit($s->description, 120) }}</div>@endif</td>
                <td>{{ $s->department?->name ?? '—' }}</td>
                <td class="right">@inr($s->price_paise)</td>
                <td class="right">{{ rtrim(rtrim((string) $s->gst_rate, '0'), '.') ?: '0' }}%</td>
                <td>{{ $s->is_active ? '✓' : '—' }}</td>
                <td class="right no-print" style="white-space:nowrap">
                    <a href="{{ route('clinic.services.edit', $s) }}">{{ __('messages.edit') }}</a>
                    <form method="post" action="{{ route('clinic.services.destroy', $s) }}" style="display:inline" onsubmit="return confirm(@js(__('clinic.service_delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">{{ __('clinic.no_services') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $services->links() }}
@endsection
