@extends('layouts.app')
@section('title', __('settings.staff_title'))
@section('content')
<h1>{{ __('settings.staff_title') }}</h1>
<p class="muted">{{ __('settings.staff_help') }}</p>

<div class="card table-scroll">
    <table><caption class="visually-hidden">{{ __('settings.staff_title') }}</caption>
        <thead><tr><th scope="col">{{ __('messages.name') }}</th><th scope="col">{{ __('messages.phone') }}</th><th scope="col">{{ __('messages.email') }}</th><th scope="col">{{ __('settings.role') }}</th><th scope="col"><span class="visually-hidden">{{ __('messages.actions') }}</span></th></tr></thead>
        <tbody>
        @foreach ($users as $u)
            <tr>
                <td>{{ $u->name }}</td>
                <td>+{{ $u->phone }}</td>
                <td>{{ $u->email ?? '—' }}</td>
                <td>{{ __('settings.role_' . $u->role) }}</td>
                <td class="right" style="white-space:nowrap">
                    @if ($u->role === 'staff')
                        <form method="post" action="{{ route('staff.update', $u->id) }}" style="display:inline-flex;gap:.3rem">
                            @csrf @method('PUT')
                            <input id="staff-name-{{ $u->id }}" aria-label="{{ __('messages.name') }} — {{ $u->name }}" name="name" autocomplete="name" required maxlength="80" value="{{ $u->name }}" style="min-width:130px">
                            <input id="staff-phone-{{ $u->id }}" aria-label="{{ __('messages.phone') }} — {{ $u->name }}" name="phone" type="tel" autocomplete="tel" inputmode="numeric" required value="{{ substr($u->phone, 2) }}" style="min-width:120px">
                            <input id="staff-email-{{ $u->id }}" aria-label="{{ __('messages.email') }} — {{ $u->name }}" name="email" type="email" autocomplete="email" maxlength="120" value="{{ $u->email }}" style="min-width:170px">
                            <button class="btn secondary" aria-label="{{ __('messages.edit_staff_named', ['name' => $u->name]) }}">{{ __('messages.edit') }}</button>
                        </form>
                        <form method="post" action="{{ route('staff.password', $u->id) }}" style="display:inline-flex;gap:.3rem">
                            @csrf
                            <input name="password" type="password" autocomplete="new-password" minlength="8" required placeholder="{{ __('settings.new_password') }}" style="min-width:150px" aria-label="{{ __('messages.new_password_for', ['name' => $u->name]) }}">
                            <button class="btn secondary" aria-label="{{ __('messages.reset_password_for', ['name' => $u->name]) }}">{{ __('settings.reset_password') }}</button>
                        </form>
                        <form method="post" action="{{ route('staff.destroy', $u->id) }}" style="display:inline" onsubmit="return confirm(@js(__('settings.remove_confirm')))">
                            @csrf @method('DELETE')
                            <button class="btn link" aria-label="{{ __('messages.delete_staff_named', ['name' => $u->name]) }}">{{ __('messages.remove') }}</button>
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
        <div><label for="name">{{ __('messages.name') }}</label><input id="name" name="name" autocomplete="name" required maxlength="80" value="{{ old('name') }}" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>@error('name')<p id="name-error" class="bad" role="alert">{{ $message }}</p>@enderror</div>
        <div><label for="phone">{{ __('messages.phone') }}</label><input id="phone" name="phone" type="tel" autocomplete="tel" inputmode="numeric" required value="{{ old('phone') }}" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>@error('phone')<p id="phone-error" class="bad" role="alert">{{ $message }}</p>@enderror</div>
        <div><label for="email">{{ __('messages.email_optional') }}</label><input id="email" name="email" type="email" autocomplete="email" maxlength="120" value="{{ old('email') }}" aria-describedby="email-hint @error('email') email-error @enderror" @error('email') aria-invalid="true" @enderror><p id="email-hint" class="muted">{{ __('messages.email_hint') }}</p>@error('email')<p id="email-error" class="bad" role="alert">{{ $message }}</p>@enderror</div>
        <div><label for="password">{{ __('messages.password') }}</label><input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>@error('password')<p id="password-error" class="bad" role="alert">{{ $message }}</p>@enderror</div>
    </div>
    <div class="actions"><button class="btn">{{ __('settings.add_staff') }}</button></div>
</form>
@endsection
