@extends('layouts.app')
@section('title', __('support.title'))
@section('content')
<h1>{{ __('support.title') }}</h1>
<p class="muted">{{ __('support.subtitle') }}</p>
<div class="actions no-print">
    <a class="btn" href="{{ route('support.create') }}">+ {{ __('support.new_ticket') }}</a>
</div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('support.subject') }}</th><th scope="col">{{ __('support.category') }}</th><th scope="col">{{ __('support.priority') }}</th><th scope="col">{{ __('support.status') }}</th><th scope="col">{{ __('support.last_reply') }}</th></tr></thead>
<tbody>
@forelse ($tickets as $t)
<tr><td><a href="{{ route('support.show', $t->id) }}"><strong>{{ $t->subject }}</strong></a></td><td>{{ __('support.category_'.$t->category) }}</td><td>{{ __('support.priority_'.$t->priority) }}</td><td>{{ __('support.status_'.$t->status) }}</td><td>{{ $t->last_reply_at?->format('d/m/Y H:i') ?? '—' }}</td></tr>
@empty<tr><td colspan="5" class="muted">{{ __('support.no_tickets') }}</td></tr>@endforelse
</tbody></table></div>
@endsection
