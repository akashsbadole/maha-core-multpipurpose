@extends('layouts.app')
@section('title', __('broker.leads_title'))
@section('content')
<h1>{{ __('broker.leads_title') }}</h1>
<div class="actions no-print">
<a class="btn" href="{{ route('broker.leads.create') }}">+ {{ __('broker.add_lead') }}</a>
<a class="btn secondary" href="{{ route('broker.leads.import') }}">{{ __('broker.import_title') }}</a>
<a class="btn secondary" href="{{ route('broker.rentals.index') }}">{{ __('broker.rentals_title') }}</a>
<a class="btn secondary" href="{{ route('broker.followups.index') }}">{{ __('broker.followups_title') }} ({{ $dueCount }})</a>
<a class="btn secondary" href="{{ route('broker.properties.index') }}">{{ __('broker.properties_title') }}</a>
<a class="btn secondary" href="{{ route('broker.visits.index') }}">{{ __('broker.visits_title') }}</a>
<a class="btn secondary" href="{{ route('broker.deals.index') }}">{{ __('broker.deals_title') }}</a>
</div>
<p class="muted">{{ __('broker.privacy_notice') }}</p>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('broker.name') }}</th><th scope="col">{{ __('broker.phone') }}</th><th scope="col">{{ __('broker.intent') }}</th><th scope="col">{{ __('broker.locality') }}</th><th scope="col">{{ __('broker.bhk') }}</th><th scope="col">{{ __('broker.stage') }}</th><th scope="col">{{ __('broker.next_follow_up_on') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($leads as $l)
<tr><td><a href="{{ route('broker.leads.show', $l) }}"><strong>{{ $l->name }}</strong></a></td><td>{{ $l->phone ? '+'.$l->phone : '—' }}</td><td>{{ __('broker.intent_'.$l->intent) }}</td><td>{{ $l->locality ?? '—' }}</td><td>{{ $l->bhk ?? '—' }}</td><td>{{ __('broker.stage_'.$l->stage) }}</td><td>{{ $l->next_follow_up_on?->format('d/m/Y') ?? '—' }}</td>
<td class="no-print right" style="white-space:nowrap"><a href="{{ route('broker.leads.edit', $l) }}">{{ __('messages.edit') }}</a>
<form method="post" action="{{ route('broker.leads.destroy', $l) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="8" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $leads->links() }}
@endsection
