@extends('layouts.app')
@section('title', __('dairy.history_title').' — '.$commodity->name)
@section('content')
<h1>{{ __('dairy.history_title') }} — {{ $commodity->name }}</h1>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('dairy.on_date') }}</th><th scope="col" class="right">{{ __('dairy.rate_per_kg') }}</th><th scope="col" class="right">{{ __('dairy.hamali_per_kg') }}</th><th scope="col" class="right">{{ __('dairy.commission_pct') }}</th></tr></thead>
<tbody>
@forelse ($rates as $r)<tr><td>{{ $r->on_date?->format('d/m/Y') }}</td><td class="right">@inr((int)$r->rate_paise_per_kg)</td><td class="right">@inr((int)$r->hamali_paise_per_kg)</td><td class="right">{{ rtrim(rtrim((string)$r->commission_pct,'0'),'.') }}%</td></tr>@empty<tr><td colspan="4" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
<h2>{{ __('dairy.slips') }}</h2>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('dairy.on_date') }}</th><th scope="col">{{ __('dairy.farmer') }}</th><th scope="col" class="right">{{ __('dairy.net_kg') }}</th><th scope="col" class="right">{{ __('dairy.amount') }}</th></tr></thead>
<tbody>
@forelse ($slips as $s)<tr><td>{{ $s->on_date?->format('d/m/Y') }}</td><td>{{ $s->farmer?->name }}</td><td class="right">{{ rtrim(rtrim((string)$s->net_kg,'0'),'.') }}</td><td class="right">@inr((int)$s->amount_paise)</td></tr>@empty<tr><td colspan="4" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
@endsection
