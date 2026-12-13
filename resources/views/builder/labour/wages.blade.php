@extends('layouts.app')
@section('title', __('builder.wages_title'))
@section('content')
<h1>{{ __('builder.wages_title') }}</h1>
<form method="get" class="card" style="margin-bottom:1rem">
<div class="row">
<div><label for="project_id">{{ __('builder.project') }}</label><select id="project_id" name="project_id" required>@foreach ($projects as $p)<option value="{{ $p->id }}" @selected($project?->id === $p->id)>{{ $p->name }}</option>@endforeach</select></div>
<div><label for="from">{{ __('tailor.from') }}</label><input id="from" type="date" name="from" value="{{ $from }}"></div>
<div><label for="to">{{ __('tailor.to') }}</label><input id="to" type="date" name="to" value="{{ $to }}"></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('messages.search') }}</button></div>
</form>

@if ($project)
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('builder.name') }}</th><th scope="col" class="right">{{ __('builder.earned') }}</th><th scope="col" class="right">{{ __('builder.advance_paid') }}</th></tr></thead>
<tbody>
@forelse ($sheet as $row)<tr><td><strong>{{ $row['worker']?->name }}</strong></td><td class="right">@inr((int)$row['amount_paise'])</td><td class="right">@inr((int)($advances[$row['worker']->id] ?? 0))</td></tr>
@empty<tr><td colspan="3" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
@endif

<div class="grid">
<div class="card">
<h2>{{ __('builder.advance') }}</h2>
<form method="post" action="{{ route('builder.labour.advance') }}">
@csrf
<div class="row">
<div><label for="aworker">{{ __('builder.name') }}</label><select id="aworker" name="worker_id" required>@foreach ($workers as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select></div>
<div><label for="aamount">{{ __('builder.amount') }}</label><input id="aamount" type="number" step="0.01" min="0.01" name="amount" required></div>
<div><label for="amethod">{{ __('builder.method') }}</label><select id="amethod" name="method">@foreach (\App\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ __('messages.method_'.$m) }}</option>@endforeach</select></div>
<div><label for="apaid_on">{{ __('builder.date') }}</label><input id="apaid_on" type="date" name="paid_on" required value="{{ today()->toDateString() }}"></div>
</div>
<div class="actions"><button class="btn">{{ __('builder.advance') }}</button></div>
</form>
</div>

<div class="card">
<h2>{{ __('builder.payout') }}</h2>
<form method="post" action="{{ route('builder.labour.payout') }}">
@csrf
<div class="row">
<div><label for="pworker">{{ __('builder.name') }}</label><select id="pworker" name="worker_id" required>@foreach ($workers as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select></div>
<div><label for="pamount">{{ __('builder.amount') }}</label><input id="pamount" type="number" step="0.01" min="0.01" name="amount" required></div>
<div><label for="pmethod">{{ __('builder.method') }}</label><select id="pmethod" name="method">@foreach (\App\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ __('messages.method_'.$m) }}</option>@endforeach</select></div>
<div><label for="ppaid_on">{{ __('builder.date') }}</label><input id="ppaid_on" type="date" name="paid_on" required value="{{ today()->toDateString() }}"></div>
</div>
<div class="actions"><button class="btn">{{ __('builder.payout') }}</button></div>
</form>
</div>
</div>
@endsection
