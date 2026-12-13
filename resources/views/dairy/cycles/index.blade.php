@extends('layouts.app')
@section('title', __('dairy.cycles_title'))
@section('content')
<h1>{{ __('dairy.cycles_title') }}</h1>

<div class="card">
<h2>{{ __('dairy.close_cycle') }}</h2>
<form method="post" action="{{ route('dairy.cycles.store') }}">
@csrf
<div class="row">
<div><label for="farmer_party_id">{{ __('dairy.farmer') }}</label><select id="farmer_party_id" name="farmer_party_id" required>
@foreach ($farmers as $f)<option value="{{ $f->party_id }}">{{ $f->code }} — {{ $f->party?->name }}</option>@endforeach
</select></div>
<div><label for="from_on">{{ __('dairy.from_on') }}</label><input id="from_on" type="date" name="from_on" required></div>
<div><label for="to_on">{{ __('dairy.to_on') }}</label><input id="to_on" type="date" name="to_on" required></div>
<div><label for="bonus_pct">{{ __('dairy.bonus_pct') }}</label><input id="bonus_pct" type="number" step="0.01" min="0" max="100" name="bonus_pct" value="0"></div>
</div>
@for ($i = 0; $i < 2; $i++)
<div class="row">
<div><label>{{ __('agriculture') ?? __('dairy.deductions') }}<select name="deductions[{{ $i }}][kind]">@foreach (\App\Dairy\Models\Deduction::KINDS as $k)<option value="{{ $k }}">{{ __('dairy.deduction_'.$k) }}</option>@endforeach</select></label></div>
<div><label>{{ __('dairy.ded_label') }}<input name="deductions[{{ $i }}][label]" maxlength="150"></label></div>
<div><label>{{ __('dairy.ded_amount') }}<input type="number" step="0.01" min="0" name="deductions[{{ $i }}][amount]"></label></div>
</div>
@endfor
<div class="actions"><button class="btn">{{ __('dairy.close_cycle') }}</button></div>
</form>
</div>

<div class="card">
<h2>{{ __('dairy.advance') }}</h2>
<form method="post" action="{{ route('dairy.advance') }}">
@csrf
<div class="row">
<div><label for="afarmer">{{ __('dairy.farmer') }}</label><select id="afarmer" name="farmer_party_id" required>
@foreach ($farmers as $f)<option value="{{ $f->party_id }}">{{ $f->code }} — {{ $f->party?->name }}</option>@endforeach
</select></div>
<div><label for="aamount">{{ __('dairy.ded_amount') }}</label><input id="aamount" type="number" step="0.01" min="0.01" name="amount" required></div>
<div><label for="amethod">{{ __('salon.method') }}</label><select id="amethod" name="method">@foreach (\App\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ __('messages.method_'.$m) }}</option>@endforeach</select></div>
<div><label for="apaid_on">{{ __('messages.date') }}</label><input id="apaid_on" type="date" name="paid_on" required value="{{ today()->toDateString() }}"></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('dairy.advance') }}</button></div>
</form>
</div>

<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('dairy.farmer') }}</th><th scope="col">{{ __('dairy.from_on') }}–{{ __('dairy.to_on') }}</th><th scope="col" class="right">{{ __('dairy.gross') }}</th><th scope="col" class="right">{{ __('dairy.net_payable') }}</th><th scope="col" class="right">{{ __('dairy.paid') }}</th><th scope="col" class="right">{{ __('dairy.due') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($cycles as $c)
<tr><td><strong>{{ $c->farmer?->name }}</strong></td><td>{{ $c->from_on?->format('d/m/Y') }} – {{ $c->to_on?->format('d/m/Y') }}</td><td class="right">@inr((int)$c->gross_paise)</td><td class="right">@inr((int)$c->net_payable_paise)</td><td class="right">@inr($c->paidPaise())</td><td class="right bad">@inr($c->payable?->duePaise() ?? (int)$c->net_payable_paise)</td>
<td class="no-print">
@if ($c->payable && !$c->isPaid())
<form method="post" action="{{ route('dairy.cycles.pay', $c) }}" style="display:flex;gap:.25rem">@csrf
<input type="number" step="0.01" min="0.01" name="amount" required aria-label="{{ __('dairy.amount') }}" style="width:7rem">
<select name="method" aria-label="{{ __('salon.method') }}">@foreach (\App\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ __('messages.method_'.$m) }}</option>@endforeach</select>
<input type="date" name="paid_on" required value="{{ today()->toDateString() }}" aria-label="{{ __('messages.date') }}">
<button class="btn">{{ __('dairy.pay_cycle') }}</button></form>
@endif
</td></tr>
@empty<tr><td colspan="7" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $cycles->links() }}
@endsection
