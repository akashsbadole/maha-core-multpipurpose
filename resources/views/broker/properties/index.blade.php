@extends('layouts.app')
@section('title', __('broker.properties_title'))
@section('content')
<h1>{{ __('broker.properties_title') }}</h1>
<div class="actions no-print"><a class="btn" href="{{ route('broker.properties.create') }}">+ {{ __('broker.add_property') }}</a></div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('broker.title') }}</th><th scope="col">{{ __('broker.locality') }}</th><th scope="col">{{ __('broker.bhk') }}</th><th scope="col" class="right">{{ __('broker.price') }}</th><th scope="col">{{ __('broker.kind') }}</th><th scope="col">{{ __('messages.status') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($properties as $p)
<tr><td><strong>{{ $p->title }}</strong></td><td>{{ $p->locality ?? '—' }}</td><td>{{ $p->bhk ?? '—' }}</td><td class="right">@inr((int)$p->price_paise)</td><td>{{ __('broker.kind_'.$p->kind) }}</td><td>{{ __('broker.pstatus_'.$p->status) }}</td>
<td class="no-print right" style="white-space:nowrap">
@if ($p->owner_phone)
@php($card = \App\Support\WhatsAppLink::to($p->owner_phone, __('broker.property_card_msg', ['title' => $p->title, 'locality' => $p->locality ?? '', 'bhk' => $p->bhk ?? '', 'price' => \App\Support\Money::inr((int)$p->price_paise)], 'mr')))
@if ($card) <a class="btn wa" href="{{ $card }}" target="_blank" rel="noopener">{{ __('broker.property_card') }}</a> @endif
@endif
<a href="{{ route('broker.properties.edit', $p) }}">{{ __('messages.edit') }}</a>
<form method="post" action="{{ route('broker.properties.destroy', $p) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="7" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $properties->links() }}
@endsection
