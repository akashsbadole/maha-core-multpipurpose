@extends('layouts.app')
@section('title', __('transport.vehicles_title'))
@section('content')
<h1>{{ __('transport.vehicles_title') }}</h1>
<div class="actions no-print">
<a class="btn" href="{{ route('transport.vehicles.create') }}">+ {{ __('transport.add_vehicle') }}</a>
<a class="btn secondary" href="{{ route('transport.board') }}">{{ __('transport.board_title') }}</a>
<a class="btn secondary" href="{{ route('transport.pending.index') }}">{{ __('transport.pending_title') }}</a>
<a class="btn secondary" href="{{ route('transport.alerts.index') }}">{{ __('transport.alerts_title') }}</a>
<a class="btn secondary" href="{{ route('transport.bill.form') }}">{{ __('transport.bill_title') }}</a>
<a class="btn secondary" href="{{ route('transport.maintenance.index') }}">{{ __('transport.maintenance_title') }}</a>
</div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('transport.registration') }}</th><th scope="col">{{ __('transport.vehicle_kind') }}</th><th scope="col">{{ __('transport.insurance_on') }}</th><th scope="col">{{ __('transport.fitness_on') }}</th><th scope="col">{{ __('transport.permit_on') }}</th><th scope="col">{{ __('transport.puc_on') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($vehicles as $v)
<tr><td><strong>{{ $v->registration }}</strong></td><td>{{ $v->kind ?? '—' }}</td><td>{{ $v->insurance_on?->format('d/m/Y') ?? '—' }}</td><td>{{ $v->fitness_on?->format('d/m/Y') ?? '—' }}</td><td>{{ $v->permit_on?->format('d/m/Y') ?? '—' }}</td><td>{{ $v->puc_on?->format('d/m/Y') ?? '—' }}</td>
<td class="no-print right" style="white-space:nowrap"><a href="{{ route('transport.vehicles.edit', $v) }}">{{ __('messages.edit') }}</a>
<form method="post" action="{{ route('transport.vehicles.destroy', $v) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="7" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $vehicles->links() }}
@endsection
