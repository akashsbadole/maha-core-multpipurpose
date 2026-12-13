@extends('layouts.app')
@section('title', $teacher ? __('coaching.edit_teacher') : __('coaching.add_teacher'))
@section('content')
<h1>{{ $teacher ? __('coaching.edit_teacher') : __('coaching.add_teacher') }}</h1>
<form class="card" method="post" action="{{ $teacher ? route('coaching.teachers.update', $teacher) : route('coaching.teachers.store') }}">
@csrf @if ($teacher) @method('PUT') @endif
<div class="row">
<div><label for="name">{{ __('coaching.batch_name') }}</label><input id="name" name="name" required maxlength="120" value="{{ old('name', $teacher?->name) }}"></div>
<div><label for="phone">{{ __('coaching.phone') }}</label><input id="phone" name="phone" maxlength="20" value="{{ old('phone', $teacher?->phone) }}"></div>
<div><label for="pay_type">{{ __('coaching.pay_type') }}</label><select id="pay_type" name="pay_type">@foreach (\App\Coaching\Models\Teacher::PAY_TYPES as $pt)<option value="{{ $pt }}" @selected(old('pay_type', $teacher?->pay_type ?? 'salary') === $pt)>{{ __('coaching.pay_'.$pt) }}</option>@endforeach</select></div>
<div><label for="pay">{{ __('coaching.pay_amount') }}</label><input id="pay" type="number" step="0.01" min="0" name="pay" required value="{{ old('pay', $teacher ? \App\Support\Money::rupees($teacher->pay_paise) : '') }}"></div>
</div>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('coaching.teachers.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
