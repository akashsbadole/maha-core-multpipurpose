@extends('layouts.app')
@section('title', __('dairy.shares_title'))
@section('content')
<h1>{{ __('dairy.shares_title') }}</h1>

<div class="card">
<h2>{{ __('dairy.add_share_entry') }}</h2>
<form method="post" action="{{ route('dairy.shares.store') }}">
@csrf
<div class="row">
<div><label for="farmer_party_id">{{ __('dairy.farmer') }}</label><select id="farmer_party_id" name="farmer_party_id" required>@foreach ($farmers as $f)<option value="{{ $f->party_id }}">{{ $f->code }} — {{ $f->party?->name }}</option>@endforeach</select></div>
<div><label for="kind">{{ __('dairy.shares_title') }}</label><select id="kind" name="kind">@foreach (\App\Dairy\Models\ShareEntry::KINDS as $k)<option value="{{ $k }}">{{ __('dairy.share_'.$k) }}</option>@endforeach</select></div>
<div><label for="amount">{{ __('dairy.ded_amount') }}</label><input id="amount" type="number" step="0.01" min="0.01" name="amount" required></div>
<div><label for="on_date">{{ __('dairy.on_date') }}</label><input id="on_date" type="date" name="on_date" required value="{{ today()->toDateString() }}"></div>
<div><label for="note">{{ __('agri.notes') }}</label><input id="note" name="note" maxlength="255"></div>
</div>
<div class="actions"><button class="btn">{{ __('dairy.add_share_entry') }}</button></div>
</form>
</div>

<div class="card">
<h2>{{ __('dairy.bank_export') }}</h2>
<form method="get" action="{{ route('dairy.bank-export') }}">
<div class="row">
<div><label for="from">{{ __('dairy.from_on') }}</label><input id="from" type="date" name="from" value="{{ today()->startOfMonth()->toDateString() }}"></div>
<div><label for="to">{{ __('dairy.to_on') }}</label><input id="to" type="date" name="to" value="{{ today()->toDateString() }}"></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('dairy.bank_export') }}</button></div>
</form>
</div>

<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('dairy.farmer') }}</th><th scope="col" class="right">{{ __('dairy.share_balance') }}</th></tr></thead>
<tbody>
@foreach ($farmers as $f)<tr><td>{{ $f->code }} — {{ $f->party?->name }}</td><td class="right">@inr((int)($balances[$f->party_id] ?? 0))</td></tr>@endforeach
</tbody></table></div>

<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('dairy.on_date') }}</th><th scope="col">{{ __('dairy.farmer') }}</th><th scope="col">{{ __('dairy.shares_title') }}</th><th scope="col" class="right">{{ __('dairy.amount') }}</th></tr></thead>
<tbody>
@forelse ($entries as $e)<tr><td>{{ $e->on_date?->format('d/m/Y') }}</td><td>{{ $e->farmer?->name }}</td><td>{{ __('dairy.share_'.$e->kind) }}</td><td class="right">@inr((int)$e->amount_paise)</td></tr>@empty<tr><td colspan="4" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $entries->links() }}
@endsection
