@extends('layouts.app')
@section('title', __('salon.jobcards_title'))
@section('content')
<h1>{{ __('salon.jobcards_title') }}</h1>

@if ($uncollected->isNotEmpty())
<div class="card"><h2 class="bad">{{ __('salon.uncollected_title') }}</h2>
@foreach ($uncollected as $j)<p>{{ $j->item_desc }} — {{ $j->party?->name }} ({{ $j->received_on?->format('d/m/Y') }})</p>@endforeach
</div>
@endif

<div class="card">
<h2>{{ __('salon.add_jobcard') }}</h2>
<form method="post" action="{{ route('salon.jobcards.store') }}">
@csrf
<div class="row">
<div><label for="party_id">{{ __('salon.customer') }}</label><select id="party_id" name="party_id" required>@foreach ($parties as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
<div><label for="item_desc">{{ __('salon.item_desc') }}</label><input id="item_desc" name="item_desc" required maxlength="255"></div>
<div><label for="received_on">{{ __('salon.received_on') }}</label><input id="received_on" type="date" name="received_on" required value="{{ today()->toDateString() }}"></div>
<div><label for="estimate">{{ __('salon.estimate') }}</label><input id="estimate" type="number" step="0.01" min="0" name="estimate"></div>
<div><label for="warranty_until">{{ __('salon.warranty_until') }}</label><input id="warranty_until" type="date" name="warranty_until"></div>
</div>
<div class="actions"><button class="btn">{{ __('salon.add_jobcard') }}</button></div>
</form>
</div>

<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('salon.customer') }}</th><th scope="col">{{ __('salon.item_desc') }}</th><th scope="col" class="right">{{ __('salon.estimate') }}</th><th scope="col">{{ __('salon.status') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($jobCards as $j)
<tr><td>{{ $j->party?->name }}</td><td><strong>{{ $j->item_desc }}</strong><br><span class="muted">{{ $j->received_on?->format('d/m/Y') }}</span></td><td class="right">@inr((int)$j->estimate_paise)</td><td>{{ __('salon.jstatus_'.$j->status) }}</td>
<td class="no-print right" style="white-space:nowrap">
@if ($j->status === 'received')
<form method="post" action="{{ route('salon.jobcards.approve', $j) }}" style="display:inline">@csrf<button class="btn secondary">{{ __('salon.approve') }}</button></form>
<form method="post" action="{{ route('salon.jobcards.ready', $j) }}" style="display:inline">@csrf<button class="btn secondary">{{ __('salon.mark_ready') }}</button></form>
@endif
@if ($j->status !== 'delivered')
<form method="post" action="{{ route('salon.jobcards.deliver', $j) }}" style="display:inline-flex;gap:.25rem">@csrf
<input type="number" step="0.01" min="0.01" name="amount" required placeholder="{{ __('salon.actual_amount') }}" aria-label="{{ __('salon.actual_amount') }}" style="width:8rem">
<input type="number" step="0.01" min="0" name="collect" placeholder="{{ __('salon.collect') }}" aria-label="{{ __('salon.collect') }}" style="width:7rem">
<button class="btn">{{ __('salon.deliver') }}</button></form>
@endif
</td></tr>
@empty<tr><td colspan="5" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $jobCards->links() }}
@endsection
