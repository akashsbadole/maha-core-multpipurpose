@extends('layouts.app')
@section('title', __('settings.staff_title'))
@section('content')
<h1>{{ __('settings.staff_title') }}</h1>
<p class="muted">{{ __('settings.staff_help') }}</p>

<div class="card table-scroll">
    <table>
        <thead><tr><th>{{ __('messages.name') }}</th><th>{{ __('messages.phone') }}</th><th>{{ __('settings.role') }}</th><th></th></tr></thead>
        <tbody>
        @foreach ($users as $u)
            <tr>
                <td>{{ $u->name }}</td>
                <td>+{{ $u->phone }}</td>
                <td>{{ __('settings.role_' . $u->role) }}</td>
                <td class="right" style="white-space:nowrap">
                    @if ($u->role === 'staff')
                        <form method="post" action="{{ route('staff.password', $u->id) }}" style="display:inline-flex;gap:.3rem">
                            @csrf
                            <input name="password" type="password" minlength="8" required placeholder="{{ __('settings.new_password') }}" style="min-width:150px">
                            <button class="btn secondary">{{ __('settings.reset_password') }}</button>
                        </form>
                        <form method="post" action="{{ route('staff.destroy', $u->id) }}" style="display:inline" onsubmit="return confirm(@js(__('settings.remove_confirm')))">
                            @csrf @method('DELETE')
                            <button class="btn link">{{ __('messages.remove') }}</button>
                        </form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<form class="card" method="post" action="{{ route('staff.store') }}">
    @csrf
    <h2>{{ __('settings.add_staff') }}</h2>
    <div class="row">
        <div><label for="name">{{ __('messages.name') }}</label><input id="name" name="name" required maxlength="80" value="{{ old('name') }}"></div>
        <div><label for="phone">{{ __('messages.phone') }}</label><input id="phone" name="phone" type="tel" inputmode="numeric" required value="{{ old('phone') }}"></div>
        <div><label for="password">{{ __('messages.password') }}</label><input id="password" name="password" type="password" required minlength="8"></div>
    </div>
    <div class="actions"><button class="btn">{{ __('settings.add_staff') }}</button></div>
</form>
@endsection
