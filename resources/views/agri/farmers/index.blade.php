@extends('layouts.app')
@section('title', __('agri.farmers_title'))
@section('content')
<h1>{{ __('agri.farmers_title') }}</h1>
<div class="actions no-print"><a class="btn" href="{{ route('agri.farmers.create') }}">+ {{ __('agri.add_farmer') }}</a></div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('agri.farmer') }}</th><th scope="col">{{ __('agri.village') }}</th><th scope="col">{{ __('agri.taluka') }}</th><th scope="col" class="right">{{ __('agri.acres') }}</th><th scope="col">{{ __('agri.crops') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($profiles as $p)
<tr><td><strong>{{ $p->party?->name }}</strong></td><td>{{ $p->village }}</td><td>{{ $p->taluka ?? '—' }}</td><td class="right">{{ $p->acres ?? '—' }}</td><td>{{ $p->crops ?? '—' }}</td>
<td class="no-print right" style="white-space:nowrap"><a href="{{ route('agri.farmers.edit', $p) }}">{{ __('messages.edit') }}</a>
<form method="post" action="{{ route('agri.farmers.destroy', $p) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="6" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $profiles->links() }}
@endsection
