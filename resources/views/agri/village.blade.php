@extends('layouts.app')
@section('title', __('agri.village_title'))
@section('content')
<h1>{{ __('agri.village_title') }}</h1>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('agri.village') }}</th><th scope="col" class="right">{{ __('agri.due') }}</th></tr></thead>
<tbody>
@forelse ($villages as $village => $due)
<tr><td><strong>{{ $village }}</strong></td><td class="right bad">@inr((int)$due)</td></tr>
@empty<tr><td colspan="2" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
@endsection
