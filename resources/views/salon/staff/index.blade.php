@extends('layouts.app')
@section('title', __('salon.staff_title'))
@section('content')
<h1>{{ __('salon.staff_title') }}</h1>
<div class="actions no-print"><a class="btn" href="{{ route('salon.staff.create') }}">+ {{ __('salon.add_staff') }}</a></div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('salon.staff_name') }}</th><th scope="col">{{ __('salon.phone') }}</th><th scope="col" class="right">{{ __('salon.commission_pct') }}</th><th scope="col">{{ __('salon.working_hours') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($staff as $s)
<tr><td><strong>{{ $s->name }}</strong></td><td>{{ $s->phone ? '+'.$s->phone : '—' }}</td><td class="right">{{ rtrim(rtrim((string)$s->commission_pct,'0'),'.') }}%</td><td>{{ $s->working_hours ?? '—' }}</td>
<td class="no-print right" style="white-space:nowrap"><a href="{{ route('salon.staff.edit', $s) }}">{{ __('messages.edit') }}</a>
<form method="post" action="{{ route('salon.staff.destroy', $s) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="5" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $staff->links() }}
@endsection
