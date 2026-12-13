@extends('layouts.app')
@section('title', __('coaching.teachers_title'))
@section('content')
<h1>{{ __('coaching.teachers_title') }}</h1>
<div class="actions no-print"><a class="btn" href="{{ route('coaching.teachers.create') }}">+ {{ __('coaching.add_teacher') }}</a></div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('coaching.batch_name') }}</th><th scope="col">{{ __('coaching.phone') }}</th><th scope="col">{{ __('coaching.pay_type') }}</th><th scope="col" class="right">{{ __('coaching.pay_amount') }}</th><th scope="col" class="right">{{ __('coaching.lectures_earned') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($teachers as $t)
<tr><td><strong>{{ $t->name }}</strong></td><td>{{ $t->phone ? '+'.$t->phone : '—' }}</td><td>{{ __('coaching.pay_'.$t->pay_type) }}</td><td class="right">@inr($t->pay_paise)</td><td class="right">{{ $t->lectures()->count() }}</td>
<td class="no-print right" style="white-space:nowrap">
<form method="post" action="{{ route('coaching.teachers.payout', $t) }}" style="display:inline-flex;gap:.25rem">@csrf
<input type="number" step="0.01" min="0.01" name="amount" required aria-label="{{ __('coaching.amount') }}" placeholder="₹" style="width:6rem">
<select name="method" aria-label="{{ __('coaching.method') }}">@foreach (\App\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ __('messages.method_'.$m) }}</option>@endforeach</select>
<button class="btn secondary">{{ __('coaching.payout') }}</button></form>
<a href="{{ route('coaching.teachers.edit', $t) }}">{{ __('messages.edit') }}</a>
<form method="post" action="{{ route('coaching.teachers.destroy', $t) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="6" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $teachers->links() }}
@endsection
