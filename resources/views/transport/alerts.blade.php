@extends('layouts.app')
@section('title', __('transport.alerts_title'))
@section('content')
<h1>{{ __('transport.alerts_title') }}</h1>
<p class="muted">{{ __('transport.alerts_help') }}</p>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('transport.registration') }}</th><th scope="col">{{ __('transport.doc_label') }}</th><th scope="col">{{ __('transport.expires_on') }}</th><th scope="col">{{ __('transport.days_left') }}</th><th scope="col">{{ __('messages.status') }}</th></tr></thead>
<tbody>
@forelse ($alerts as $a)
<tr><td><strong>{{ $a['registration'] }}</strong></td><td>{{ __('transport.doc_'.$a['doc']) }}</td><td>{{ \Illuminate\Support\Carbon::parse($a['expires_on'])->format('d/m/Y') }}</td><td class="{{ $a['days_until'] < 0 ? 'bad' : '' }}">{{ $a['days_until'] }}</td><td class="{{ $a['status'] === 'expired' ? 'bad' : '' }}">{{ $a['status'] === 'expired' ? __('transport.status_expired') : __('transport.status_due') }}</td></tr>
@empty<tr><td colspan="5" class="muted">{{ __('transport.no_alerts') }}</td></tr>@endforelse
</tbody></table></div>
@endsection
