@extends('layouts.app')
@section('title', __('transport.pending_title'))
@section('content')
<h1>{{ __('transport.pending_title') }}</h1>
<p class="muted">{{ __('transport.pending_help') }}</p>
@forelse ($rows as $bucket => $items)
<h2>{{ __('transport.bucket') }}: {{ $bucket }}</h2>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('transport.lr_number') }}</th><th scope="col">{{ __('transport.consignor') }}</th><th scope="col">{{ __('transport.lr_date') }}</th><th scope="col">{{ __('transport.freight_type') }}</th><th scope="col" class="right">{{ __('transport.amount_pending') }}</th></tr></thead>
<tbody>
@foreach ($items as $row)
<tr><td><a href="{{ route('transport.lrs.show', $row['lr']) }}">{{ $row['lr']->number }}</a></td><td>{{ $row['lr']->consignorParty?->name }}</td><td>{{ $row['lr']->lr_date?->format('d/m/Y') }}</td><td>{{ __('transport.freight_'.$row['lr']->freight_type) }}</td><td class="right">@inr($row['lr']->totalPaise())</td></tr>
@endforeach
</tbody></table></div>
@empty
<p class="muted">{{ __('messages.nothing_yet') }}</p>
@endforelse
@endsection
