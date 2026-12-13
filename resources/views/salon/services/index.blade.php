@extends('layouts.app')
@section('title', __('salon.services_title'))
@section('content')
<h1>{{ __('salon.services_title') }}</h1>
<div class="actions no-print">
<a class="btn" href="{{ route('salon.services.create') }}">+ {{ __('salon.add_service') }}</a>
<a class="btn secondary" href="{{ route('salon.board') }}">{{ __('salon.appointments') }}</a>
<a class="btn secondary" href="{{ route('salon.staff.index') }}">{{ __('salon.staff_title') }}</a>
<a class="btn secondary" href="{{ route('salon.customers.index') }}">{{ __('salon.customers_title') }}</a>
<a class="btn secondary" href="{{ route('salon.packages.index') }}">{{ __('salon.packages_title') }}</a>
<a class="btn secondary" href="{{ route('salon.commission.index') }}">{{ __('salon.commission_title') }}</a>
<a class="btn secondary" href="{{ route('salon.jobcards.index') }}">{{ __('salon.jobcards_title') }}</a>
<a class="btn secondary" href="{{ route('salon.products.index') }}">{{ __('salon.products_title') }}</a>
</div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('salon.service_name') }}</th><th scope="col" class="right">{{ __('salon.duration') }}</th><th scope="col" class="right">{{ __('salon.price') }}</th><th scope="col">{{ __('salon.active') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($services as $s)
<tr><td><strong>{{ $s->name }}</strong></td><td class="right">{{ $s->duration_minutes }}</td><td class="right">@inr($s->price_paise)</td><td>{{ $s->active ? '✓' : '—' }}</td>
<td class="no-print right" style="white-space:nowrap"><a href="{{ route('salon.services.edit', $s) }}">{{ __('messages.edit') }}</a>
<form method="post" action="{{ route('salon.services.destroy', $s) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="5" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $services->links() }}
@endsection
