@extends('layouts.app')
@section('title', __('gym.pt_title'))
@section('content')
<h1>{{ __('gym.pt_title') }}</h1>
<div class="card">
<h2>{{ __('gym.sell_pt') }}</h2>
<form method="post" action="{{ route('gym.pt.store') }}">
@csrf
<div class="row">
<div><label for="party_id">{{ __('gym.member') }}</label><select id="party_id" name="party_id" required>@foreach ($parties as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
<div><label for="name">{{ __('gym.pack_name') }}</label><input id="name" name="name" required maxlength="150"></div>
<div><label for="total_sessions">{{ __('gym.sessions') }}</label><input id="total_sessions" type="number" min="1" name="total_sessions" required></div>
<div><label for="price">{{ __('gym.price') }}</label><input id="price" type="number" step="0.01" min="0" name="price" required></div>
<div><label for="gst_rate">{{ __('messages.gst_percent') }}</label><select id="gst_rate" name="gst_rate">@foreach (\App\Support\InvoiceCalculator::ALLOWED_GST as $g)<option value="{{ $g }}">{{ $g }}%</option>@endforeach</select></div>
<div><label for="collect">{{ __('gym.collect') }}</label><input id="collect" type="number" step="0.01" min="0" name="collect"></div>
<div><label for="method">{{ __('gym.method') }}</label><select id="method" name="method">@foreach (\App\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ __('messages.method_'.$m) }}</option>@endforeach</select></div>
<div><label for="trainer_name">{{ __('gym.trainer') }}</label><input id="trainer_name" name="trainer_name" maxlength="120"></div>
</div>
<div class="actions"><button class="btn">{{ __('gym.sell_pt') }}</button></div>
</form>
</div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('gym.member') }}</th><th scope="col">{{ __('gym.pack_name') }}</th><th scope="col" class="right">{{ __('gym.sessions_used') }}</th><th scope="col" class="right">{{ __('gym.remaining') }}</th><th scope="col" class="right">{{ __('gym.price') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($packs as $pack)
<tr><td>{{ $pack->party?->name }}</td><td><strong>{{ $pack->name }}</strong> @if ($pack->trainer_name) <span class="muted">({{ $pack->trainer_name }})</span> @endif</td><td class="right">{{ $pack->sessions_used }}/{{ $pack->total_sessions }}</td><td class="right">{{ $pack->remaining_sessions }}</td><td class="right">@inr((int)$pack->price_paise)</td>
<td class="no-print right">@if ($pack->remaining_sessions > 0)<form method="post" action="{{ route('gym.pt.consume', $pack) }}">@csrf<button class="btn secondary">{{ __('gym.consume') }}</button></form>@endif</td></tr>
@empty<tr><td colspan="6" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $packs->links() }}
@endsection
