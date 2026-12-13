@extends('layouts.app')
@section('title', __('builder.workers_title'))
@section('content')
<h1>{{ __('builder.workers_title') }}</h1>
<div class="actions no-print"><a class="btn" href="{{ route('builder.workers.create') }}">+ {{ __('builder.add_worker') }}</a></div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('builder.name') }}</th><th scope="col">{{ __('builder.phone') }}</th><th scope="col" class="right">{{ __('builder.default_rate') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($workers as $w)
<tr><td><strong>{{ $w->name }}</strong></td><td>{{ $w->phone ? '+'.$w->phone : '—' }}</td><td class="right">@inr((int)$w->default_rate_paise)</td>
<td class="no-print right" style="white-space:nowrap"><a href="{{ route('builder.workers.edit', $w) }}">{{ __('messages.edit') }}</a>
<form method="post" action="{{ route('builder.workers.destroy', $w) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="4" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $workers->links() }}
@endsection
