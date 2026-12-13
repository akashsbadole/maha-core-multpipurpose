@extends('layouts.app')
@section('title', $profile ? __('agri.edit_farmer') : __('agri.add_farmer'))
@section('content')
<h1>{{ $profile ? __('agri.edit_farmer') : __('agri.add_farmer') }}</h1>
<form class="card" method="post" action="{{ $profile ? route('agri.farmers.update', $profile) : route('agri.farmers.store') }}">
@csrf @if ($profile) @method('PUT') @endif
<div class="row">
<div><label for="party_id">{{ __('agri.farmer') }}</label><select id="party_id" name="party_id" required>@foreach ($parties as $p)<option value="{{ $p->id }}" @selected((int) old('party_id', $profile?->party_id) === $p->id)>{{ $p->name }}</option>@endforeach</select></div>
<div><label for="village">{{ __('agri.village') }}</label><input id="village" name="village" required maxlength="120" value="{{ old('village', $profile?->village) }}"></div>
<div><label for="taluka">{{ __('agri.taluka') }}</label><input id="taluka" name="taluka" maxlength="120" value="{{ old('taluka', $profile?->taluka) }}"></div>
<div><label for="acres">{{ __('agri.acres') }}</label><input id="acres" type="number" step="0.01" min="0" name="acres" value="{{ old('acres', $profile?->acres) }}"></div>
</div>
<div class="row">
<div><label for="crops">{{ __('agri.crops') }}</label><input id="crops" name="crops" maxlength="500" value="{{ old('crops', $profile?->crops) }}"></div>
<div><label for="guarantor_name">{{ __('agri.guarantor_name') }}</label><input id="guarantor_name" name="guarantor_name" maxlength="120" value="{{ old('guarantor_name', $profile?->guarantor_name) }}"></div>
<div><label for="guarantor_phone">{{ __('agri.guarantor_phone') }}</label><input id="guarantor_phone" name="guarantor_phone" maxlength="20" value="{{ old('guarantor_phone', $profile?->guarantor_phone) }}"></div>
</div>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('agri.farmers.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
