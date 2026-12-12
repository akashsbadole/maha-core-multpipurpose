@extends('layouts.app')
@section('title', __('retail.items_title'))
@section('content')
<h1>{{ __('retail.items_title') }}</h1>
<form method="get" class="actions no-print" style="align-items:center">
    <label class="visually-hidden" for="q">{{ __('messages.search') }}</label>
    <input id="q" name="q" value="{{ $q }}" placeholder="{{ __('messages.name') }}" style="max-width:320px">
    <button class="btn secondary">{{ __('messages.search') }}</button>
    <a class="btn" href="{{ route('retail.items.create') }}">+ {{ __('retail.add_item') }}</a>
</form>
<div class="card table-scroll">
    <table><caption class="visually-hidden">{{ __('retail.items_title') }}</caption>
        <thead><tr><th scope="col">{{ __('messages.name') }}</th><th scope="col">{{ __('retail.unit') }}</th><th scope="col" class="right">{{ __('messages.rate') }}</th><th scope="col" class="right">{{ __('messages.gst_percent') }}</th><th scope="col" class="no-print"><span class="visually-hidden">{{ __('messages.actions') }}</span></th></tr></thead>
        <tbody>
        @forelse ($items as $i)
            <tr>
                <td>{{ $i->name }} @unless ($i->active)<span class="badge void">{{ __('society.inactive') }}</span>@endunless</td>
                <td>{{ __('retail.unit_' . $i->unit) }}</td>
                <td class="right">@inr($i->rate_paise)</td>
                <td class="right">{{ rtrim(rtrim((string) $i->gst_rate, '0'), '.') }}%</td>
                <td class="right no-print" style="white-space:nowrap">
                    <a href="{{ route('retail.items.edit', $i) }}" aria-label="{{ __('messages.edit_item_named', ['name' => $i->name]) }}">{{ __('messages.edit') }}</a>
                    <form method="post" action="{{ route('retail.items.destroy', $i) }}" style="display:inline" onsubmit="return confirm(@js(__('retail.item_delete_confirm')))">@csrf @method('DELETE')<button class="btn link" aria-label="{{ __('retail.delete_item_for', ['name' => $i->name]) }}">{{ __('retail.delete') }}</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">{{ __('messages.nothing_yet') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $items->links() }}
@endsection
