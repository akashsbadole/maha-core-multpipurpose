@extends('layouts.app')
@section('title', __('coaching.students_title'))
@section('content')
<h1>{{ __('coaching.students_title') }}</h1>
<div class="actions no-print">
<a class="btn" href="{{ route('coaching.students.create') }}">+ {{ __('coaching.add_student') }}</a>
<a class="btn secondary" href="{{ route('coaching.students.import') }}">{{ __('coaching.import_title') }}</a>
</div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('coaching.student_name') }}</th><th scope="col">{{ __('coaching.guardian') }}</th><th scope="col">{{ __('coaching.class_name') }}</th><th scope="col">{{ __('coaching.batch') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($students as $s)
<tr><td><a href="{{ route('coaching.students.show', $s) }}"><strong>{{ $s->name }}</strong></a></td><td>{{ $s->party?->name }}</td><td>{{ $s->class_name ?? '—' }}</td><td>{{ $s->enrollments->map(fn($e) => $e->batch?->name)->filter()->implode(', ') ?: '—' }}</td>
<td class="no-print right"><form method="post" action="{{ route('coaching.students.destroy', $s) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="5" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $students->links() }}
@endsection
