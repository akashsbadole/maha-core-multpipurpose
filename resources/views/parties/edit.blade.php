@extends('layouts.app')
@section('title', __('messages.edit_customer'))
@section('content')
<h1>{{ __('messages.edit_customer') }}</h1>
<form class="card" method="post" action="{{ route('parties.update', $party) }}">
    @method('PUT')
    @include('parties._form', ['party' => $party])
</form>

@if (auth()->user()?->hasPermission('parties.delete'))
<form method="post" action="{{ route('parties.destroy', $party) }}" onsubmit="return confirm(@js(__('messages.party_delete_confirm')))">
    @csrf @method('DELETE')
    <button class="btn secondary" style="color:var(--bad);border-color:var(--bad)">{{ __('messages.delete') }}</button>
</form>
@endif
@endsection
