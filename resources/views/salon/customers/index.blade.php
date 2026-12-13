@extends('layouts.app')
@section('title', __('salon.customers_title'))
@section('content')
<h1>{{ __('salon.customers_title') }}</h1>

@if ($notVisited->isNotEmpty())
<div class="card"><h2>{{ __('salon.not_visited_title') }}</h2>
@foreach ($notVisited as $p)<p><a href="{{ route('salon.customers.show', $p) }}">{{ $p->name }}</a></p>@endforeach
</div>
@endif
@if ($birthdays->isNotEmpty())
<div class="card"><h2>{{ __('salon.birthdays_title') }}</h2>
@foreach ($birthdays as $p)<p><a href="{{ route('salon.customers.show', $p) }}">{{ $p->name }}</a> — {{ $p->birth_date?->format('d/m') }}</p>@endforeach
</div>
@endif

<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('salon.customer') }}</th><th scope="col">{{ __('salon.phone') }}</th><th scope="col" class="right">{{ __('messages.balance') }}</th></tr></thead>
<tbody>
@forelse ($parties as $p)
<tr><td><a href="{{ route('salon.customers.show', $p) }}"><strong>{{ $p->name }}</strong></a></td><td>{{ $p->phone ? '+'.$p->phone : '—' }}</td><td class="right">@inr((int)($p->balance_paise ?? 0))</td></tr>
@empty<tr><td colspan="3" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
@endsection
