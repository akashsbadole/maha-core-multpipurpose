@extends('layouts.app')
@section('title', __('photographer.packages_title'))
@section('content')
<h1>{{ __('photographer.packages_title') }}</h1>
<div class="actions no-print"><a class="btn" href="{{ route('photographer.packages.create') }}">+ {{ __('photographer.add_package') }}</a></div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('photographer.name') }}</th><th scope="col">{{ __('photographer.includes') }}</th><th scope="col" class="right">{{ __('photographer.price') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($packages as $p)
<tr><td><strong>{{ $p->name }}</strong></td><td>{{ $p->includes }}</td><td class="right">@inr($p->price_paise)</td>
<td class="no-print right" style="white-space:nowrap"><a href="{{ route('photographer.packages.edit', $p) }}">{{ __('messages.edit') }}</a>
<form method="post" action="{{ route('photographer.packages.destroy', $p) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="4" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $packages->links() }}
@endsection
