@extends('layouts.app')
@section('title', $lead->name)
@section('content')
<h1>{{ $lead->name }}</h1>
<p class="muted">{{ '+'.($lead->phone ?? '') }} · {{ __('broker.intent_'.$lead->intent) }} · {{ __('broker.stage_'.$lead->stage) }}
@if ($lead->budget_max_paise) · {{ __('broker.budget_max') }} @inr((int)$lead->budget_max_paise) @endif
@if ($lead->locality) · {{ $lead->locality }} @endif @if ($lead->bhk) · {{ $lead->bhk }} @endif</p>
<div class="actions no-print"><a class="btn secondary" href="{{ route('broker.leads.edit', $lead) }}">{{ __('messages.edit') }}</a>
<a class="btn wa" href="tel:+{{ $lead->phone }}">{{ __('broker.phone') }}</a></div>

<div class="card">
<h2>{{ __('broker.matches') }}</h2>
@forelse ($suggested as $p)
<p><strong>{{ $p->title }}</strong> — {{ $p->locality ?? '' }} · {{ $p->bhk ?? '' }} · @inr((int)$p->price_paise)
<form method="post" action="{{ route('broker.leads.properties.link', $lead) }}" style="display:inline">@csrf<input type="hidden" name="property_id" value="{{ $p->id }}"><button class="btn secondary">{{ __('broker.link_property') }}</button></form></p>
@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse

<h3>{{ __('broker.linked') }}</h3>
@forelse ($lead->properties as $p)
<p>{{ $p->title }} — @inr((int)$p->price_paise)
<form method="post" action="{{ route('broker.leads.properties.unlink', [$lead, $p]) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></p>
@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse

<form method="post" action="{{ route('broker.leads.properties.link', $lead) }}">
@csrf
<label for="property_id">{{ __('broker.link_property') }}</label>
<select id="property_id" name="property_id" required>@foreach ($properties as $p)<option value="{{ $p->id }}">{{ $p->title }}</option>@endforeach</select>
<button class="btn secondary">{{ __('broker.link_property') }}</button>
</form>
</div>

<div class="card">
<h2>{{ __('broker.visits_title') }}</h2>
@forelse ($lead->visits as $v)
<div style="border-bottom:1px solid var(--line);padding:.4rem 0">
<p>{{ $v->property?->title }} — {{ $v->scheduled_at?->format('d/m/Y H:i') }} @if ($v->visited_at) · {{ __('broker.visited') }} {{ $v->visited_at->format('d/m/Y') }} @endif</p>
@if ($v->feedback)<p class="muted">{{ $v->feedback }}</p>@endif
<form method="post" action="{{ route('broker.visits.feedback', $v) }}">
@csrf
<label>{{ __('broker.feedback') }}<input name="feedback" required value="{{ $v->feedback }}"></label>
<label><input type="checkbox" name="visited" value="1" @checked($v->visited_at)> {{ __('broker.visited') }}</label>
<button class="btn secondary">{{ __('messages.save') }}</button>
</form>
</div>
@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse

<form method="post" action="{{ route('broker.leads.visits.store', $lead) }}">
@csrf
<div class="row">
<div><label for="property_id2">{{ __('broker.properties_title') }}</label><select id="property_id2" name="property_id" required>@foreach ($properties as $p)<option value="{{ $p->id }}">{{ $p->title }}</option>@endforeach</select></div>
<div><label for="scheduled_at">{{ __('broker.scheduled_at') }}</label><input id="scheduled_at" type="datetime-local" name="scheduled_at" required></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('broker.schedule_visit') }}</button></div>
</form>
</div>

<div class="card">
<h2>{{ __('broker.close_deal') }}</h2>
@forelse ($lead->deals as $d)
<p>{{ __('broker.commission') }} @inr((int)$d->commission_paise) — {{ $d->party?->name }}
@if ($d->invoice) · <a href="{{ route('invoices.show', $d->invoice) }}">{{ $d->invoice->number }}</a> · {{ __('broker.commission_due') }} <span class="bad">@inr($d->invoice->duePaise())</span> @endif</p>
@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse

<form method="post" action="{{ route('broker.leads.deal.store', $lead) }}">
@csrf
<div class="row">
<div><label for="dproperty">{{ __('broker.properties_title') }}</label><select id="dproperty" name="property_id"><option value="">—</option>@foreach ($properties as $p)<option value="{{ $p->id }}">{{ $p->title }}</option>@endforeach</select></div>
<div><label for="party_id">{{ __('broker.commission_payer') }}</label><select id="party_id" name="party_id" required>@foreach ($parties as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
<div><label for="commission_pct">{{ __('broker.commission_pct') }}</label><input id="commission_pct" type="number" step="0.01" min="0" max="100" name="commission_pct" required></div>
<div><label for="commission_amount">{{ __('broker.commission_amount') }}</label><input id="commission_amount" type="number" step="0.01" min="0" name="commission_amount"></div>
<div><label for="gst_rate">{{ __('messages.gst_percent') }}</label><select id="gst_rate" name="gst_rate">@foreach (\App\Support\InvoiceCalculator::ALLOWED_GST as $g)<option value="{{ $g }}">{{ $g }}%</option>@endforeach</select></div>
<div><label for="due_on">{{ __('broker.due_on') }}</label><input id="due_on" type="date" name="due_on"></div>
</div>
<div class="actions"><button class="btn">{{ __('broker.close_deal') }}</button></div>
</form>
</div>
@endsection
