@extends('layouts.app')
@section('title', __('coaching.batches_title'))
@section('content')
<h1>{{ __('coaching.batches_title') }}</h1>
<div class="actions no-print">
<a class="btn" href="{{ route('coaching.batches.create') }}">+ {{ __('coaching.add_batch') }}</a>
<a class="btn secondary" href="{{ route('coaching.students.index') }}">{{ __('coaching.students_title') }}</a>
<a class="btn secondary" href="{{ route('coaching.attendance.index') }}">{{ __('coaching.attendance_title') }}</a>
<a class="btn secondary" href="{{ route('coaching.billing.index') }}">{{ __('coaching.billing_title') }}</a>
<a class="btn secondary" href="{{ route('coaching.tests.index') }}">{{ __('coaching.tests_title') }}</a>
<a class="btn secondary" href="{{ route('coaching.enquiries.index') }}">{{ __('coaching.enquiries_title') }}</a>
<a class="btn secondary" href="{{ route('coaching.notices.index') }}">{{ __('coaching.notices_title') }}</a>
<a class="btn secondary" href="{{ route('coaching.teachers.index') }}">{{ __('coaching.teachers_title') }}</a>
</div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('coaching.batch_name') }}</th><th scope="col">{{ __('coaching.timing') }}</th><th scope="col">{{ __('coaching.teacher') }}</th><th scope="col" class="right">{{ __('coaching.fee') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($batches as $b)
<tr><td><strong>{{ $b->name }}</strong></td><td>{{ $b->timing ?? '—' }}</td><td>{{ $b->teacher?->name ?? '—' }}</td><td class="right">@inr($b->fee_paise)</td>
<td class="no-print right" style="white-space:nowrap"><a href="{{ route('coaching.batches.edit', $b) }}">{{ __('messages.edit') }}</a>
<form method="post" action="{{ route('coaching.batches.destroy', $b) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="5" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $batches->links() }}
@endsection
