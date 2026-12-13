@extends('layouts.app')
@section('title', __('coaching.enquiries_title'))
@section('content')
<h1>{{ __('coaching.enquiries_title') }}</h1>
<div class="actions no-print"><a class="btn" href="{{ route('coaching.enquiries.create') }}">+ {{ __('coaching.add_enquiry') }}</a></div>
@if ($due->isNotEmpty())
<div class="card"><h2 class="bad">{{ __('coaching.followups_due') }}</h2>
@foreach ($due as $e)<p>{{ $e->name }} — {{ $e->follow_up_on?->format('d/m/Y') }} <a href="{{ route('coaching.enquiries.edit', $e) }}">{{ __('messages.edit') }}</a></p>@endforeach
</div>
@endif
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('coaching.batch_name') }}</th><th scope="col">{{ __('coaching.phone') }}</th><th scope="col">{{ __('coaching.class_name') }}</th><th scope="col">{{ __('coaching.status') }}</th><th scope="col">{{ __('coaching.follow_up_on') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($enquiries as $e)
<tr><td><strong>{{ $e->name }}</strong></td><td>{{ $e->phone ? '+'.$e->phone : '—' }}</td><td>{{ $e->class_name ?? '—' }}</td><td>{{ __('coaching.estatus_'.$e->status) }}</td><td>{{ $e->follow_up_on?->format('d/m/Y') ?? '—' }}</td>
<td class="no-print right" style="white-space:nowrap"><a href="{{ route('coaching.enquiries.edit', $e) }}">{{ __('messages.edit') }}</a>
<form method="post" action="{{ route('coaching.enquiries.destroy', $e) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="6" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $enquiries->links() }}
@endsection
