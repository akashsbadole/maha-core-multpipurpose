@extends('layouts.app')
@section('title', $invoice->number)
@section('content')
<h1>{{ $invoice->number }}</h1>
<p class="muted">{{ $invoice->party?->name }} @if ($village) · {{ $village }} @endif · {{ $invoice->issue_date?->format('d/m/Y') }} · {{ __('agri.due') }} <span class="bad">@inr($invoice->duePaise())</span></p>
@if ($invoice->party && $invoice->party->phone && $balance > 0)
<form method="post" action="{{ route('reminders.store', $invoice->party) }}" target="_blank" style="display:inline">
    @csrf
    <button class="btn wa">{{ __('messages.send_reminder') }} <span class="visually-hidden">{{ __('messages.opens_in_new_window') }}</span></button>
</form>
@endif

<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('agri.product_name') }}</th><th scope="col" class="right">{{ __('agri.qty') }}</th><th scope="col" class="right">{{ __('agri.rate') }}</th><th scope="col" class="right">{{ __('agri.amount') }}</th></tr></thead>
<tbody>
@foreach ($invoice->items as $item)<tr><td>{{ $item->description }}</td><td class="right">{{ rtrim(rtrim((string)$item->qty,'0'),'.') }}</td><td class="right">@inr((int)$item->rate_paise)</td><td class="right">@inr((int)$item->amount_paise)</td></tr>@endforeach
</tbody></table></div>

<div class="card">
<h2>{{ __('agri.collect') }}</h2>
<form method="post" action="{{ route('agri.sales.collect', $invoice) }}">
@csrf
<div class="row">
<div><label for="amount">{{ __('agri.amount') }}</label><input id="amount" type="number" step="0.01" min="0.01" name="amount" required></div>
<div><label for="method">{{ __('agri.method') }}</label><select id="method" name="method">@foreach (\App\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ __('messages.method_'.$m) }}</option>@endforeach</select></div>
<div><label for="paid_on">{{ __('agri.paid_on') }}</label><input id="paid_on" type="date" name="paid_on" required value="{{ today()->toDateString() }}"></div>
</div>
<div class="actions"><button class="btn">{{ __('agri.collect') }}</button></div>
</form>
</div>

<div class="card">
<h2>{{ __('agri.promise') }}</h2>
<form method="post" action="{{ route('agri.sales.promise', $invoice) }}">
@csrf
<label for="promised_on">{{ __('agri.promised_on') }}</label>
<input id="promised_on" type="date" name="promised_on" required value="{{ $sale?->promised_on?->toDateString() }}">
<button class="btn secondary">{{ __('agri.promise') }}</button>
</form>
</div>

<div class="card">
<h2>{{ __('agri.write_off') }}</h2>
<form method="post" action="{{ route('agri.sales.write-off', $invoice) }}">
@csrf
<div class="row">
<div><label for="wamount">{{ __('agri.amount') }}</label><input id="wamount" type="number" step="0.01" min="0.01" name="amount" required></div>
<div><label for="notes">{{ __('agri.notes') }}</label><input id="notes" name="notes" maxlength="255"></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('agri.write_off') }}</button></div>
</form>
<p><a href="{{ route('invoices.show', $invoice) }}">{{ __('agri.invoice') }}</a></p>
</div>
@endsection
