@extends('layouts.app')
@section('title', __('salon.packages_title'))
@section('content')
<h1>{{ __('salon.packages_title') }}</h1>
<div class="card">
<h2>{{ __('salon.sell_package') }}</h2>
<form method="post" action="{{ route('salon.packages.store') }}">
@csrf
<div class="row">
<div><label for="party_id">{{ __('salon.customer') }}</label><select id="party_id" name="party_id" required>@foreach ($parties as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
<div><label for="name">{{ __('salon.package_name') }}</label><input id="name" name="name" required maxlength="150"></div>
<div><label for="total_sessions">{{ __('salon.sessions') }}</label><input id="total_sessions" type="number" min="1" name="total_sessions" required></div>
<div><label for="price">{{ __('salon.price_paise') }}</label><input id="price" type="number" step="0.01" min="0" name="price" required></div>
<div><label for="collect">{{ __('salon.collect') }}</label><input id="collect" type="number" step="0.01" min="0" name="collect"></div>
<div><label for="method">{{ __('salon.method') }}</label><select id="method" name="method">@foreach (\App\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ __('messages.method_'.$m) }}</option>@endforeach</select></div>
</div>
<div class="actions"><button class="btn">{{ __('salon.sell_package') }}</button></div>
</form>
</div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('salon.customer') }}</th><th scope="col">{{ __('salon.package_name') }}</th><th scope="col" class="right">{{ __('salon.sessions_used') }}</th><th scope="col" class="right">{{ __('salon.remaining') }}</th><th scope="col" class="right">{{ __('salon.price') }}</th></tr></thead>
<tbody>
@forelse ($packages as $pkg)
<tr><td>{{ $pkg->party?->name }}</td><td><strong>{{ $pkg->name }}</strong></td><td class="right">{{ $pkg->sessions_used }}/{{ $pkg->total_sessions }}</td><td class="right">{{ $pkg->remaining_sessions }}</td><td class="right">@inr($pkg->price_paise)</td></tr>
@empty<tr><td colspan="5" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $packages->links() }}
@endsection
