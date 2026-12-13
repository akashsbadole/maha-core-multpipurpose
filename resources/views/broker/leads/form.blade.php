@extends('layouts.app')
@section('title', $lead ? __('broker.edit_lead') : __('broker.add_lead'))
@section('content')
<h1>{{ $lead ? __('broker.edit_lead') : __('broker.add_lead') }}</h1>
<form class="card" method="post" action="{{ $lead ? route('broker.leads.update', $lead) : route('broker.leads.store') }}">
@csrf @if ($lead) @method('PUT') @endif
<div class="row">
<div><label for="name">{{ __('broker.name') }}</label><input id="name" name="name" required maxlength="120" value="{{ old('name', $lead?->name) }}"></div>
<div><label for="phone">{{ __('broker.phone') }}</label><input id="phone" name="phone" required maxlength="20" value="{{ old('phone', $lead?->phone) }}"></div>
<div><label for="source">{{ __('broker.source') }}</label><input id="source" name="source" maxlength="100" value="{{ old('source', $lead?->source) }}"></div>
<div><label for="assigned_agent">{{ __('broker.assigned_agent') }}</label><input id="assigned_agent" name="assigned_agent" maxlength="120" value="{{ old('assigned_agent', $lead?->assigned_agent) }}"></div>
<div><label for="intent">{{ __('broker.intent') }}</label><select id="intent" name="intent">@foreach (\App\Broker\Models\Lead::INTENTS as $i)<option value="{{ $i }}" @selected(old('intent', $lead?->intent ?? 'buy') === $i)>{{ __('broker.intent_'.$i) }}</option>@endforeach</select></div>
</div>
<div class="row">
<div><label for="budget_min">{{ __('broker.budget_min') }}</label><input id="budget_min" type="number" step="0.01" min="0" name="budget_min" value="{{ old('budget_min', $lead ? \App\Support\Money::rupees((int)$lead->budget_min_paise) : '') }}"></div>
<div><label for="budget_max">{{ __('broker.budget_max') }}</label><input id="budget_max" type="number" step="0.01" min="0" name="budget_max" value="{{ old('budget_max', $lead ? \App\Support\Money::rupees((int)$lead->budget_max_paise) : '') }}"></div>
<div><label for="locality">{{ __('broker.locality') }}</label><input id="locality" name="locality" maxlength="120" value="{{ old('locality', $lead?->locality) }}"></div>
<div><label for="bhk">{{ __('broker.bhk') }}</label><input id="bhk" name="bhk" maxlength="20" value="{{ old('bhk', $lead?->bhk) }}"></div>
</div>
<div class="row">
<div><label for="stage">{{ __('broker.stage') }}</label><select id="stage" name="stage">@foreach (\App\Broker\Models\Lead::STAGES as $s)<option value="{{ $s }}" @selected(old('stage', $lead?->stage ?? 'new') === $s)>{{ __('broker.stage_'.$s) }}</option>@endforeach</select></div>
<div><label for="next_follow_up_on">{{ __('broker.next_follow_up_on') }}</label><input id="next_follow_up_on" type="date" name="next_follow_up_on" value="{{ old('next_follow_up_on', $lead?->next_follow_up_on?->toDateString()) }}"></div>
<div><label for="lost_reason">{{ __('broker.lost_reason') }}</label><input id="lost_reason" name="lost_reason" maxlength="200" value="{{ old('lost_reason', $lead?->lost_reason) }}"></div>
</div>
<label for="notes">{{ __('broker.notes') }}</label>
<textarea id="notes" name="notes" rows="3">{{ old('notes', $lead?->notes) }}</textarea>
@if (!$lead)<label><input type="checkbox" name="allow_duplicate" value="1" @checked(old('allow_duplicate'))> {{ __('broker.allow_duplicate') }}</label>@endif
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('broker.leads.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
