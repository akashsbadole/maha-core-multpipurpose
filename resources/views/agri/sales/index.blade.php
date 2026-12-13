@extends('layouts.app')
@section('title', __('agri.sales_title'))
@section('content')
<h1>{{ __('agri.sales_title') }}</h1>
<p class="muted">{{ __('agri.register_notice') }}</p>
<div class="actions no-print">
<a class="btn" href="{{ route('agri.sales.create') }}">+ {{ __('agri.new_sale') }}</a>
<a class="btn secondary" href="{{ route('agri.farmers.index') }}">{{ __('agri.farmers_title') }}</a>
<a class="btn secondary" href="{{ route('agri.products.index') }}">{{ __('agri.products_title') }}</a>
<a class="btn secondary" href="{{ route('agri.village') }}">{{ __('agri.village_title') }}</a>
</div>

<form method="get" class="card" style="margin-bottom:1rem">
<label for="season_id">{{ __('agri.season') }}</label>
<select id="season_id" name="season_id"><option value="">—</option>@foreach ($seasons as $s)<option value="{{ $s->id }}" @selected($seasonId === $s->id)>{{ $s->label() }}</option>@endforeach</select>
<button class="btn secondary">{{ __('messages.search') }}</button>
</form>

@if ($dueThisWeek->isNotEmpty())
<div class="card"><h2>{{ __('agri.due_this_week') }}</h2>
@foreach ($dueThisWeek as $sale)<p><a href="{{ route('agri.sales.show', $sale->invoice) }}">{{ $sale->invoice->party?->name }}</a> — {{ $sale->expected_recovery_on?->format('d/m/Y') }} · <span class="bad">@inr($sale->invoice->duePaise())</span></p>@endforeach
</div>
@endif
@if ($promisedToday->isNotEmpty())
<div class="card"><h2>{{ __('agri.promised_today') }}</h2>
@foreach ($promisedToday as $sale)<p><a href="{{ route('agri.sales.show', $sale->invoice) }}">{{ $sale->invoice->party?->name }}</a> · <span class="bad">@inr($sale->invoice->duePaise())</span></p>@endforeach
</div>
@endif

<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('agri.invoice') }}</th><th scope="col">{{ __('agri.farmer') }}</th><th scope="col">{{ __('agri.season') }}</th><th scope="col" class="right">{{ __('agri.due') }}</th><th scope="col">{{ __('agri.expected_recovery_on') }}</th><th scope="col">{{ __('agri.promised_on') }}</th></tr></thead>
<tbody>
@forelse ($sales as $sale)
<tr><td><a href="{{ route('agri.sales.show', $sale->invoice) }}">{{ $sale->invoice?->number }}</a></td><td>{{ $sale->invoice?->party?->name }}</td><td>{{ $sale->season?->label() ?? '—' }}</td><td class="right bad">@inr($sale->invoice?->duePaise() ?? 0)</td><td>{{ $sale->expected_recovery_on?->format('d/m/Y') ?? '—' }}</td><td>{{ $sale->promised_on?->format('d/m/Y') ?? '—' }}</td></tr>
@empty<tr><td colspan="6" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $sales->links() }}
@endsection
