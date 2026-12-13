@extends('layouts.app')
@section('title', __('gym.join'))
@section('content')
<h1>{{ __('gym.join') }}</h1>
<form class="card" method="post" action="{{ route('gym.memberships.store') }}">
@csrf
<div class="row">
<div><label for="party_id">{{ __('gym.member') }}</label><select id="party_id" name="party_id"><option value="">—</option>
@foreach ($parties as $p)<option value="{{ $p->id }}" @selected((int) old('party_id') === $p->id)>{{ $p->name }}{{ $p->phone ? ' (+'.$p->phone.')' : '' }}</option>@endforeach
</select></div>
<div><label for="member_name">{{ __('gym.member_name') }}</label><input id="member_name" name="member_name" maxlength="120" value="{{ old('member_name') }}"></div>
<div><label for="member_phone">{{ __('gym.member_phone') }}</label><input id="member_phone" name="member_phone" maxlength="20" value="{{ old('member_phone') }}"></div>
</div>
<div class="row">
<div><label for="plan_id">{{ __('gym.plan') }}</label><select id="plan_id" name="plan_id" required>@foreach ($plans as $p)<option value="{{ $p->id }}">{{ $p->name }} — @inr($p->price_paise)</option>@endforeach</select></div>
<div><label for="start_on">{{ __('gym.start_on') }}</label><input id="start_on" type="date" name="start_on" required value="{{ old('start_on', today()->toDateString()) }}"></div>
<div><label for="collect">{{ __('gym.collect') }}</label><input id="collect" type="number" step="0.01" min="0" name="collect"></div>
<div><label for="method">{{ __('gym.method') }}</label><select id="method" name="method">@foreach (\App\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ __('messages.method_'.$m) }}</option>@endforeach</select></div>
</div>
<div class="row">
<div><label for="referred_by_party_id">{{ __('gym.referred_by') }}</label><select id="referred_by_party_id" name="referred_by_party_id"><option value="">—</option>
@foreach ($parties as $p)<option value="{{ $p->id }}" @selected((int) old('referred_by_party_id') === $p->id)>{{ $p->name }}</option>@endforeach
</select></div>
<div><label for="trainer_name">{{ __('gym.trainer') }}</label><input id="trainer_name" name="trainer_name" maxlength="120" value="{{ old('trainer_name') }}"></div>
</div>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('gym.memberships.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
