@extends('layouts.app')
@section('title', __('messages.customers_title'))
@section('content')
<h1>{{ __('messages.customers_title') }}</h1>

<form method="get" class="actions no-print" style="align-items:center">
    <label class="visually-hidden" for="q">{{ __('messages.search') }}</label>
    <input id="q" name="q" value="{{ $q }}" placeholder="{{ __('messages.name') }} / {{ __('messages.phone') }}" style="max-width:320px">
    <button class="btn secondary">{{ __('messages.search') }}</button>
    <a class="btn" href="{{ route('parties.create') }}">+ {{ __('messages.add_customer') }}</a>
</form>

<div class="card table-scroll">
    <table><caption class="visually-hidden">{{ __('messages.customers_title') }}</caption>
        <thead><tr><th scope="col">{{ __('messages.name') }}</th><th scope="col">{{ __('messages.phone') }}</th><th scope="col" class="right">{{ __('messages.balance') }}</th></tr></thead>
        <tbody>
        @forelse ($parties as $p)
            <tr>
                <td><a href="{{ route('parties.show', $p) }}">{{ $p->name }}</a></td>
                <td>{{ $p->phone ? '+' . $p->phone : '—' }}</td>
                <td class="right {{ (int) $p->balance_paise > 0 ? 'bad' : '' }}">@inr($p->balance_paise)</td>
            </tr>
        @empty
            <tr><td colspan="3" class="muted">{{ __('messages.nothing_yet') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $parties->links() }}
@endsection
