@extends('layouts.app')
@section('title', __('broker.deals_title'))
@section('content')
<h1>{{ __('broker.deals_title') }}</h1>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('broker.name') }}</th><th scope="col">{{ __('broker.title') }}</th><th scope="col" class="right">{{ __('broker.commission') }}</th><th scope="col" class="right">{{ __('broker.commission_due') }}</th><th scope="col" class="right">{{ __('broker.commission_received') }}</th></tr></thead>
<tbody>
@forelse ($deals as $d)
<tr><td>{{ $d->lead?->name }}</td><td>{{ $d->property?->title ?? '—' }}</td><td class="right">@inr((int)$d->commission_paise)</td>
<td class="right bad">@inr($d->invoice?->duePaise() ?? 0)</td><td class="right">@inr($d->invoice?->paid_paise ?? 0)</td></tr>
@empty<tr><td colspan="5" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $deals->links() }}
@endsection
