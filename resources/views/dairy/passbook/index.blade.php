@extends('layouts.app')
@section('title', __('dairy.passbook_title'))
@section('content')
<h1>{{ __('dairy.passbook_title') }}</h1>
<form method="get" class="card" style="margin-bottom:1rem">
<div class="row">
<div><label for="farmer_id">{{ __('dairy.farmer') }}</label><select id="farmer_id" name="farmer_id" required>
@foreach ($farmers as $f)<option value="{{ $f->id }}" @selected($farmer?->id === $f->id)>{{ $f->code }} — {{ $f->party?->name }}</option>@endforeach
</select></div>
<div><label for="from">{{ __('dairy.from_on') }}</label><input id="from" type="date" name="from" value="{{ $from }}"></div>
<div><label for="to">{{ __('dairy.to_on') }}</label><input id="to" type="date" name="to" value="{{ $to }}"></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('messages.search') }}</button></div>
</form>

@if ($farmer)
<div class="actions no-print">
<a class="btn secondary" href="{{ route('dairy.passbook.pdf', ['farmer' => $farmer, 'from' => $from, 'to' => $to]) }}" target="_blank" rel="noopener">{{ __('dairy.passbook_title') }} PDF</a>
@if ($waLink)<a class="btn wa" href="{{ $waLink }}" target="_blank" rel="noopener">{{ __('messages.send_reminder') }}</a>@endif
@if ($shareLink)<a class="btn secondary" href="{{ $shareLink }}" target="_blank" rel="noopener">{{ __('messages.view_bill') }}</a>@endif
</div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('dairy.on_date') }}</th><th scope="col">{{ __('dairy.label') === 'label' ? __('dairy.passbook_title') : '' }}{{ __('dairy.notes') ?? '' }}</th><th scope="col" class="right">{{ __('dairy.credit') }}</th><th scope="col" class="right">{{ __('dairy.debit') }}</th><th scope="col" class="right">{{ __('dairy.balance') }}</th></tr></thead>
<tbody>
@forelse ($entries as $e)
<tr><td>{{ \Illuminate\Support\Carbon::parse($e['date'])->format('d/m/Y') }}</td><td>{{ $e['label'] }}</td><td class="right">@inr((int)$e['credit_paise'])</td><td class="right">@inr((int)$e['debit_paise'])</td><td class="right">@inr((int)$e['balance_paise'])</td></tr>
@empty<tr><td colspan="5" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
<p><strong>{{ __('dairy.balance') }}: @inr((int)$totalPaise)</strong></p>
@endif
@endsection
