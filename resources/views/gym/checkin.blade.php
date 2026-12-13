@extends('layouts.app')
@section('title', __('gym.checkin_title'))
@section('content')
<h1>{{ __('gym.checkin_title') }}</h1>
<p><strong>{{ __('gym.checkins_today') }}: {{ $todayCount }}</strong></p>
@if ($result)
<div class="card"><p>{{ $result['created'] ? __('gym.checkin_done') : __('gym.checkin_already') }}: <strong>{{ $result['name'] }}</strong></p></div>
@endif
<form class="card" method="post" action="{{ route('gym.checkin.store') }}">
@csrf
<label for="phone">{{ __('gym.checkin_phone') }}</label>
<input id="phone" type="tel" name="phone" required maxlength="20" inputmode="tel" autocomplete="tel">
<div class="actions"><button class="btn">{{ __('gym.checkin_btn') }}</button></div>
</form>
@endsection
