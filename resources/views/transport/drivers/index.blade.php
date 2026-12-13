@extends('layouts.app')
@section('title', __('transport.drivers_title'))
@section('content')
<h1>{{ __('transport.drivers_title') }}</h1>
<div class="actions no-print"><a class="btn" href="{{ route('transport.drivers.create') }}">+ {{ __('transport.add_driver') }}</a></div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('transport.driver_name') }}</th><th scope="col">{{ __('transport.driver_phone') }}</th><th scope="col">{{ __('transport.licence_no') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($drivers as $d)
<tr><td><strong>{{ $d->name }}</strong></td><td>{{ $d->phone ? '+'.$d->phone : '—' }}</td><td>{{ $d->licence_no ?? '—' }}</td>
<td class="no-print right" style="white-space:nowrap"><a href="{{ route('transport.drivers.edit', $d) }}">{{ __('messages.edit') }}</a>
<form method="post" action="{{ route('transport.drivers.destroy', $d) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="4" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $drivers->links() }}
@endsection
