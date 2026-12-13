@extends('layouts.app')
@section('title', __('coaching.tests_title'))
@section('content')
<h1>{{ __('coaching.tests_title') }}</h1>
<div class="card">
<h2>{{ __('coaching.add_test') }}</h2>
<form method="post" action="{{ route('coaching.tests.store') }}">
@csrf
<div class="row">
<div><label for="batch_id">{{ __('coaching.batch') }}</label><select id="batch_id" name="batch_id" required>@foreach ($batches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
<div><label for="name">{{ __('coaching.test_name') }}</label><input id="name" name="name" required maxlength="150"></div>
<div><label for="on_date">{{ __('coaching.on_date') }}</label><input id="on_date" type="date" name="on_date" required value="{{ today()->toDateString() }}"></div>
<div><label for="max_marks">{{ __('coaching.max_marks') }}</label><input id="max_marks" type="number" step="0.01" min="0" name="max_marks" required></div>
</div>
<div class="actions"><button class="btn">{{ __('coaching.add_test') }}</button></div>
</form>
</div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('coaching.test_name') }}</th><th scope="col">{{ __('coaching.batch') }}</th><th scope="col">{{ __('coaching.on_date') }}</th><th scope="col" class="right">{{ __('coaching.max_marks') }}</th></tr></thead>
<tbody>
@forelse ($tests as $t)
<tr><td><a href="{{ route('coaching.tests.show', $t) }}"><strong>{{ $t->name }}</strong></a></td><td>{{ $t->batch?->name }}</td><td>{{ $t->on_date?->format('d/m/Y') }}</td><td class="right">{{ rtrim(rtrim((string)$t->max_marks,'0'),'.') }}</td></tr>
@empty<tr><td colspan="4" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $tests->links() }}
@endsection
