@extends('layouts.app')
@section('title', __('coaching.add_student'))
@section('content')
<h1>{{ __('coaching.add_student') }}</h1>
<form class="card" method="post" action="{{ route('coaching.students.store') }}">
@csrf
<div class="row">
<div><label for="name">{{ __('coaching.student_name') }}</label><input id="name" name="name" required maxlength="120" value="{{ old('name') }}"></div>
<div><label for="phone">{{ __('coaching.phone') }}</label><input id="phone" name="phone" maxlength="20" value="{{ old('phone') }}"></div>
<div><label for="class_name">{{ __('coaching.class_name') }}</label><input id="class_name" name="class_name" maxlength="50" value="{{ old('class_name') }}"></div>
<div><label for="birth_date">{{ __('coaching.birth_date') }}</label><input id="birth_date" type="date" name="birth_date" value="{{ old('birth_date') }}"></div>
</div>
<div class="row">
<div><label for="party_id">{{ __('coaching.guardian') }}</label><select id="party_id" name="party_id"><option value="">—</option>
@foreach ($parties as $p)<option value="{{ $p->id }}" @selected((int) old('party_id') === $p->id)>{{ $p->name }}{{ $p->phone ? ' (+'.$p->phone.')' : '' }}</option>@endforeach
</select></div>
<div><label for="guardian_name">{{ __('coaching.guardian_name') }}</label><input id="guardian_name" name="guardian_name" maxlength="120" value="{{ old('guardian_name') }}"></div>
<div><label for="guardian_phone">{{ __('coaching.guardian_phone') }}</label><input id="guardian_phone" name="guardian_phone" maxlength="20" value="{{ old('guardian_phone') }}"></div>
</div>
<div class="row">
<div><label for="batch_id">{{ __('coaching.batch') }}</label><select id="batch_id" name="batch_id"><option value="">—</option>
@foreach ($batches as $b)<option value="{{ $b->id }}" @selected((int) old('batch_id') === $b->id)>{{ $b->name }}</option>@endforeach
</select></div>
<div><label for="joined_on">{{ __('coaching.joined_on') }}</label><input id="joined_on" type="date" name="joined_on" value="{{ old('joined_on', today()->toDateString()) }}"></div>
<div><label for="discount">{{ __('coaching.discount') }}</label><input id="discount" type="number" step="0.01" min="0" name="discount" value="{{ old('discount') }}"></div>
<div><label for="fee_due_day">{{ __('coaching.fee_due_day') }}</label><input id="fee_due_day" type="number" min="1" max="31" name="fee_due_day" value="{{ old('fee_due_day') }}"></div>
</div>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('coaching.students.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
