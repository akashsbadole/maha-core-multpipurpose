@extends('layouts.app')
@section('title', __('events.packages_title'))
@section('content')
<h1>{{ __('events.packages_title') }}</h1>
<div class="actions no-print"><a class="btn" href="{{ route('events.packages.create') }}">+ {{ __('events.add_package') }}</a></div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('events.package_name') }}</th><th scope="col">{{ __('events.kind') }}</th><th scope="col">{{ __('events.includes') }}</th><th scope="col" class="right">{{ __('events.price') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($packages as $p)
<tr><td><strong>{{ $p->name }}</strong></td><td>{{ __('events.package_kind_'.$p->kind) }}</td><td>{{ $p->includes ?? '—' }}</td><td class="right">@inr((int)$p->price_paise){{ $p->kind === 'catering' ? ' / '.__('events.per_plate') : '' }}</td>
<td class="no-print right" style="white-space:nowrap"><a href="{{ route('events.packages.edit', $p) }}">{{ __('messages.edit') }}</a>
<form method="post" action="{{ route('events.packages.destroy', $p) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="5" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $packages->links() }}
@endsection
