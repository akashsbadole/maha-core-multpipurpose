@extends('layouts.app')
@section('title', __('coaching.billing_title'))
@section('content')
<h1>{{ __('coaching.billing_title') }}</h1>

<div class="card">
<h2>{{ __('coaching.run_billing') }}</h2>
<form method="post" action="{{ route('coaching.billing.run') }}">
@csrf
<div class="row">
<div><label for="period">{{ __('coaching.period') }}</label><input id="period" name="period" required value="{{ $period }}" placeholder="2026-12"></div>
<div><label for="issue_date">{{ __('coaching.issue_date') }}</label><input id="issue_date" type="date" name="issue_date" value="{{ today()->toDateString() }}"></div>
</div>
<div class="actions"><button class="btn">{{ __('coaching.run_billing') }}</button></div>
</form>
</div>

<div class="card">
<h2>{{ __('coaching.instalment') }}</h2>
<form method="post" action="{{ route('coaching.billing.instalment') }}">
@csrf
<div class="row">
<div><label for="party_id">{{ __('coaching.guardian') }}</label><select id="party_id" name="party_id" required>@foreach ($parties as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
<div><label for="amount">{{ __('coaching.amount') }}</label><input id="amount" type="number" step="0.01" min="0.01" name="amount" required></div>
<div><label for="due_date">{{ __('coaching.due_date') }}</label><input id="due_date" type="date" name="due_date" required></div>
<div><label for="description">{{ __('coaching.description') }}</label><input id="description" name="description" required maxlength="255"></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('coaching.instalment') }}</button></div>
</form>
</div>

<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('coaching.period') }}</th><th scope="col">{{ __('coaching.guardian') }}</th><th scope="col">{{ __('photographer.invoice_linked') }}</th><th scope="col" class="right">{{ __('photographer.total') }}</th><th scope="col" class="right">{{ __('photographer.due') }}</th></tr></thead>
<tbody>
@forelse ($bills as $b)
<tr><td>{{ $b->period }}</td><td>{{ $b->party?->name }}</td><td><a href="{{ route('invoices.show', $b->invoice) }}">{{ $b->invoice?->number }}</a></td><td class="right">@inr($b->invoice?->total_paise ?? 0)</td><td class="right bad">@inr($b->invoice?->duePaise() ?? 0)</td></tr>
@empty<tr><td colspan="5" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $bills->links() }}
@endsection
