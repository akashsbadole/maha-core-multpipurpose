@extends('layouts.app')
@section('title', __('society.charges_title'))
@section('content')
<h1>{{ __('society.charges_title') }}</h1>
<p class="muted">{{ __('society.charges_help') }}</p>

<div class="card table-scroll">
    <table><caption class="visually-hidden">{{ __('society.charges_title') }}</caption>
        <thead>
        <tr><th scope="col">{{ __('messages.name') }}</th><th scope="col">{{ __('society.calc_type') }}</th><th scope="col" class="right">{{ __('messages.amount') }}</th><th scope="col" class="right">{{ __('messages.gst_percent') }}</th><th scope="col">{{ __('messages.status') }}</th><th scope="col"><span class="visually-hidden">{{ __('messages.actions') }}</span></th></tr>
        </thead>
        <tbody>
        @forelse ($heads as $h)
            <tr>
                <td>{{ $h->name }}</td>
                <td>{{ __('society.calc_' . $h->calc_type) }}</td>
                <td class="right">@inr($h->amount_paise){{ $h->calc_type === 'per_sqft' ? ' / ' . __('society.sqft') : '' }}</td>
                <td class="right">{{ rtrim(rtrim((string) $h->gst_rate, '0'), '.') }}%</td>
                <td><span class="badge {{ $h->active ? 'paid' : 'void' }}">{{ $h->active ? __('society.active') : __('society.inactive') }}</span></td>
                <td class="right no-print" style="white-space:nowrap">
                    <a href="{{ route('society.charges.edit', $h) }}" aria-label="{{ __('messages.edit_charge_named', ['name' => $h->name]) }}">{{ __('society.edit') }}</a>
                    <form method="post" action="{{ route('society.charges.toggle', $h) }}" style="display:inline">@csrf<button class="btn link" style="color:var(--brand-dark)" aria-label="{{ $h->active ? __('messages.deactivate_charge_named', ['name' => $h->name]) : __('messages.activate_charge_named', ['name' => $h->name]) }}">{{ $h->active ? __('society.deactivate') : __('society.activate') }}</button></form>
                    <form method="post" action="{{ route('society.charges.destroy', $h) }}" style="display:inline" onsubmit="return confirm(@js(__('society.delete_confirm')))">@csrf @method('DELETE')<button class="btn link" aria-label="{{ __('messages.delete_charge_named', ['name' => $h->name]) }}">{{ __('messages.remove') }}</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">{{ __('messages.nothing_yet') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<form class="card" method="post" action="{{ route('society.charges.store') }}">
    @csrf
    <h2>{{ __('society.add_charge') }}</h2>
    <div class="row">
        <div>
            <label for="name">{{ __('messages.name') }}</label>
            <input id="name" name="name" required maxlength="80" value="{{ old('name') }}" placeholder="{{ __('society.charge_placeholder') }}">
        </div>
        <div>
            <label for="calc_type">{{ __('society.calc_type') }}</label>
            <select id="calc_type" name="calc_type">
                @foreach (\App\Society\Models\ChargeHead::TYPES as $t)
                    <option value="{{ $t }}" @selected(old('calc_type') === $t)>{{ __('society.calc_' . $t) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="amount">{{ __('society.amount_or_rate') }}</label>
            <input id="amount" name="amount" type="number" step="0.01" min="0.01" required value="{{ old('amount') }}">
        </div>
        <div>
            <label for="gst_rate">{{ __('messages.gst_percent') }}</label>
            <select id="gst_rate" name="gst_rate">
                @foreach (\App\Support\InvoiceCalculator::ALLOWED_GST as $g)
                    <option value="{{ $g }}" @selected(old('gst_rate', '0') === $g)>{{ $g }}%</option>
                @endforeach
            </select>
        </div>
    </div>
    <p class="muted">{{ __('society.gst_note') }}</p>
    <div class="actions"><button class="btn">{{ __('messages.save') }}</button></div>
</form>
@endsection
