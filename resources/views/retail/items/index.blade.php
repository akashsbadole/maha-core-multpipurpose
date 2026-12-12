@extends('layouts.app')
@section('title', __('retail.items_title'))
@section('content')
<h1>{{ __('retail.items_title') }}</h1>
<form method="get" class="actions no-print" style="align-items:center">
    <input name="q" value="{{ $q }}" placeholder="{{ __('messages.name') }}" style="max-width:320px">
    <button class="btn secondary">{{ __('messages.search') }}</button>
    <a class="btn" href="{{ route('retail.items.create') }}">+ {{ __('retail.add_item') }}</a>
</form>
<div class="card table-scroll">
    <table>
        <thead><tr><th>{{ __('messages.name') }}</th><th>{{ __('retail.unit') }}</th><th class="right">{{ __('messages.rate') }}</th><th class="right">{{ __('messages.gst_percent') }}</th><th class="no-print"></th></tr></thead>
        <tbody>
        @forelse ($items as $i)
            <tr>
                <td>{{ $i->name }} @unless ($i->active)<span class="badge void">{{ __('society.inactive') }}</span>@endunless</td>
                <td>{{ __('retail.unit_' . $i->unit) }}</td>
                <td class="right">@inr($i->rate_paise)</td>
                <td class="right">{{ rtrim(rtrim((string) $i->gst_rate, '0'), '.') }}%</td>
                <td class="right no-print"><a href="{{ route('retail.items.edit', $i) }}">{{ __('messages.edit_customer') }}</a></td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">{{ __('messages.nothing_yet') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $items->links() }}
@endsection
