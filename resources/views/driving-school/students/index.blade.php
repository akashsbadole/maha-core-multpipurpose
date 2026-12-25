@extends('layouts.app')
@section('title', __('driving_school.students'))
@section('content')
<div class="actions" style="justify-content:space-between"><h1>{{ __('driving_school.students') }}</h1>@if (auth()->user()?->hasAnyPermission('driving_school.operate', 'driving_school.manage'))<a class="btn" href="{{ route('driving-school.students.create') }}">{{ __('driving_school.new_student') }}</a>@endif</div>
<div class="table-scroll"><table>
    <thead><tr><th>{{ __('driving_school.student_name') }}</th><th>{{ __('messages.phone') }}</th><th>{{ __('driving_school.course') }}</th><th>{{ __('driving_school.enrolled_on') }}</th><th>{{ __('driving_school.invoice_summary') }}</th></tr></thead>
    <tbody>
    @forelse ($students as $student)
        @php($enrollment = $student->enrollments->sortByDesc('enrolled_on')->first())
        <tr>
            <td><a href="{{ route('driving-school.students.show', $student) }}">{{ $student->party->name }}</a></td>
            <td>{{ $student->party->phone ? '+' . $student->party->phone : '—' }}</td>
            <td>{{ $enrollment?->course?->name ?? '—' }}</td>
            <td>{{ $enrollment?->enrolled_on?->format('d/m/Y') ?? '—' }}</td>
            <td>@if ($enrollment?->invoice) @inr($enrollment->invoice->duePaise()) @else — @endif</td>
        </tr>
    @empty
        <tr><td colspan="5">{{ __('messages.nothing_yet') }}</td></tr>
    @endforelse
    </tbody>
</table></div>
{{ $students->links() }}
@endsection
