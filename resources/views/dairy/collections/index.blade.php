@extends('layouts.app')
@section('title', __('dairy.collections_title'))
@section('content')
<h1>{{ __('dairy.collections_title') }}</h1>
<div class="actions no-print">
<a class="btn secondary" href="{{ route('dairy.farmers.index') }}">{{ __('dairy.farmers_title') }}</a>
<a class="btn secondary" href="{{ route('dairy.rates.index') }}">{{ __('dairy.rates_title') }}</a>
<a class="btn secondary" href="{{ route('dairy.cycles.index') }}">{{ __('dairy.cycles_title') }}</a>
</div>

<div class="card">
<h2>{{ __('dairy.record_collection') }}</h2>
<form method="post" action="{{ route('dairy.collections.store') }}">
@csrf
<div class="row">
<div><label for="farmer_party_id">{{ __('dairy.farmer') }}</label><select id="farmer_party_id" name="farmer_party_id" required>
@foreach ($farmers as $f)<option value="{{ $f->party_id }}">{{ $f->code }} — {{ $f->party?->name }}</option>@endforeach
</select></div>
<div><label for="on_date">{{ __('dairy.on_date') }}</label><input id="on_date" type="date" name="on_date" required value="{{ today()->toDateString() }}"></div>
<div><label for="session">{{ __('dairy.session') }}</label><select id="session" name="session"><option value="morning">{{ __('dairy.session_morning') }}</option><option value="evening">{{ __('dairy.session_evening') }}</option></select></div>
<div><label for="litres">{{ __('dairy.litres') }}</label><input id="litres" type="number" step="0.001" min="0.001" name="litres" required autofocus></div>
<div><label for="fat_pct">{{ __('dairy.fat') }}</label><input id="fat_pct" type="number" step="0.01" min="0" name="fat_pct" required></div>
<div><label for="snf_pct">{{ __('dairy.snf') }}</label><input id="snf_pct" type="number" step="0.01" min="0" name="snf_pct" required></div>
</div>
<div class="actions"><button class="btn">{{ __('dairy.record_collection') }}</button></div>
</form>
</div>

<form method="get" class="card" style="margin-bottom:1rem">
<label for="date">{{ __('dairy.on_date') }}</label><input id="date" type="date" name="date" value="{{ $date }}">
<button class="btn secondary">{{ __('dairy.daily_sheet') }}</button>
</form>

<div class="card table-scroll"><table>
<caption>{{ __('dairy.daily_sheet') }} — {{ \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') }}</caption>
<thead><tr><th scope="col">{{ __('dairy.farmer') }}</th><th scope="col" class="right">{{ __('dairy.morning') }}</th><th scope="col" class="right">{{ __('dairy.evening') }}</th><th scope="col" class="right">{{ __('dairy.total') }}</th><th scope="col" class="right">{{ __('dairy.amount') }}</th></tr></thead>
<tbody>
@forelse ($sheet as $row)
<tr><td><strong>{{ $row['farmer']?->name }}</strong></td><td class="right">{{ rtrim(rtrim(number_format($row['morning_litres'],3,'.',''),'0'),'.') }}</td><td class="right">{{ rtrim(rtrim(number_format($row['evening_litres'],3,'.',''),'0'),'.') }}</td><td class="right">{{ rtrim(rtrim(number_format($row['total_litres'],3,'.',''),'0'),'.') }}</td><td class="right">@inr((int)$row['total_paise'])</td></tr>
@empty<tr><td colspan="5" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
@endsection
