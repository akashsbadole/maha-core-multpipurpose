@extends('layouts.app')
@section('title', __('dairy.farmers_title'))
@section('content')
<h1>{{ __('dairy.farmers_title') }}</h1>
<div class="actions no-print">
<a class="btn" href="{{ route('dairy.farmers.create') }}">+ {{ __('dairy.add_farmer') }}</a>
<a class="btn secondary" href="{{ route('dairy.collections.index') }}">{{ __('dairy.collections_title') }}</a>
<a class="btn secondary" href="{{ route('dairy.rates.index') }}">{{ __('dairy.rates_title') }}</a>
<a class="btn secondary" href="{{ route('dairy.cycles.index') }}">{{ __('dairy.cycles_title') }}</a>
<a class="btn secondary" href="{{ route('dairy.passbook.index') }}">{{ __('dairy.passbook_title') }}</a>
<a class="btn secondary" href="{{ route('dairy.produce.index') }}">{{ __('dairy.produce_title') }}</a>
<a class="btn secondary" href="{{ route('dairy.shares.index') }}">{{ __('dairy.shares_title') }}</a>
</div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('dairy.code') }}</th><th scope="col">{{ __('dairy.farmer') }}</th><th scope="col">{{ __('dairy.village') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($farmers as $f)
<tr><td><strong>{{ $f->code }}</strong></td><td>{{ $f->party?->name }}</td><td>{{ $f->village ?? '—' }}</td>
<td class="no-print right"><form method="post" action="{{ route('dairy.farmers.destroy', $f) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="4" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $farmers->links() }}
@endsection
