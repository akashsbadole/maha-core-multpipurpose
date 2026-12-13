@extends('layouts.app')
@section('title', __('transport.maintenance_title'))
@section('content')
<h1>{{ __('transport.maintenance_title') }}</h1>
<div class="card">
<form method="post" action="{{ route('transport.maintenance.store') }}">
@csrf
<div class="row">
<div><label for="vehicle_id">{{ __('transport.registration') }}</label><select id="vehicle_id" name="vehicle_id" required>@foreach ($vehicles as $v)<option value="{{ $v->id }}">{{ $v->registration }}</option>@endforeach</select></div>
<div><label for="on_date">{{ __('messages.date') }}</label><input id="on_date" type="date" name="on_date" required value="{{ today()->toDateString() }}"></div>
<div><label for="kind">{{ __('transport.maintenance_title') }}</label><select id="kind" name="kind">@foreach (\App\Transport\Models\VehicleMaintenance::KINDS as $k)<option value="{{ $k }}">{{ __('transport.mkind_'.$k) }}</option>@endforeach</select></div>
<div><label for="label">{{ __('transport.expense_label') }}</label><input id="label" name="label" required maxlength="255"></div>
<div><label for="cost">{{ __('transport.cost') }}</label><input id="cost" type="number" step="0.01" min="0" name="cost" required></div>
<div><label for="notes">{{ __('transport.notes') }}</label><input id="notes" name="notes" maxlength="1000"></div>
</div>
<div class="actions"><button class="btn">{{ __('transport.add_maintenance') }}</button></div>
</form>
</div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('messages.date') }}</th><th scope="col">{{ __('transport.registration') }}</th><th scope="col">{{ __('transport.maintenance_title') }}</th><th scope="col">{{ __('transport.expense_label') }}</th><th scope="col" class="right">{{ __('transport.cost') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($records as $r)
<tr><td>{{ $r->on_date?->format('d/m/Y') }}</td><td><strong>{{ $r->vehicle?->registration }}</strong></td><td>{{ __('transport.mkind_'.$r->kind) }}</td><td>{{ $r->label }}<br><span class="muted">{{ $r->notes }}</span></td><td class="right">@inr((int)$r->cost_paise)</td>
<td class="no-print right"><form method="post" action="{{ route('transport.maintenance.destroy', $r) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="6" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $records->links() }}
@endsection
