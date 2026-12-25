@extends('layouts.app')
@section('title', __('messages.customers_title'))
@section('content')
@php($canCreateParty = auth()->user()?->hasPermission('parties.create'))
<h1>{{ __('messages.customers_title') }}</h1>

<form method="get" class="actions no-print" style="align-items:center;flex-wrap:wrap">
    <label class="visually-hidden" for="q">{{ __('messages.search') }}</label>
    <input id="q" name="q" value="{{ $q }}" placeholder="{{ __('messages.name') }} / {{ __('messages.phone') }}" style="max-width:320px">
    <button class="btn secondary">{{ __('messages.search') }}</button>
    @if ($canCreateParty)
    <a class="btn" href="{{ route('parties.create') }}">+ {{ __('messages.add_customer') }}</a>
    @endif
    <a class="btn secondary" href="{{ route('parties.index', array_merge(request()->query(), ['export' => 'csv'])) }}">Export CSV</a>
</form>

@if ($canCreateParty)
<details class="card no-print" style="margin:.75rem 0">
    <summary style="cursor:pointer;font-weight:700">Import customers (CSV)</summary>
    <form method="post" action="{{ route('parties.import-csv') }}" enctype="multipart/form-data" style="margin-top:.75rem;display:flex;gap:.75rem;flex-wrap:wrap;align-items:end">
        @csrf
        <div>
            <label for="party_csv">CSV file</label>
            <input id="party_csv" type="file" name="csv" accept=".csv,text/csv" required>
        </div>
        <button class="btn secondary" type="submit">Import CSV</button>
    </form>
    <p class="muted" style="margin:.5rem 0 0">Columns: Name, Phone, Address, GSTIN, State Code, Opening Balance (INR), Notes. Existing phone/name matches are skipped.</p>
</details>
@endif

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
