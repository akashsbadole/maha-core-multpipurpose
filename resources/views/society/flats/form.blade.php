@extends('layouts.app')
@section('title', $flat ? __('society.edit_flat') : __('society.add_flat'))
@section('content')
<h1>{{ $flat ? __('society.edit_flat') : __('society.add_flat') }}</h1>

<form class="card" method="post" action="{{ $flat ? route('society.flats.update', $flat) : route('society.flats.store') }}">
    @csrf
    @if ($flat) @method('PUT') @endif
    <div class="row">
        <div>
            <label for="wing">{{ __('society.wing') }}</label>
            <input id="wing" name="wing" maxlength="10" value="{{ old('wing', $flat?->wing) }}">
        </div>
        <div>
            <label for="number">{{ __('society.flat_number') }}</label>
            <input id="number" name="number" maxlength="10" required value="{{ old('number', $flat?->number) }}">
        </div>
        <div>
            <label for="area_sqft">{{ __('society.area_sqft') }}</label>
            <input id="area_sqft" name="area_sqft" type="number" step="0.01" min="0" value="{{ old('area_sqft', $flat?->area_sqft) }}">
        </div>
    </div>
    <div class="row">
        <div>
            <label for="party_id">{{ __('society.member') }}</label>
            <select id="party_id" name="party_id">
                <option value="">—</option>
                @foreach ($parties as $p)
                    <option value="{{ $p->id }}" @selected((int) old('party_id', $flat?->party_id) === $p->id)>{{ $p->name }}{{ $p->phone ? ' (+' . $p->phone . ')' : '' }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="occupancy">{{ __('society.occupancy') }}</label>
            <select id="occupancy" name="occupancy">
                @foreach (\App\Society\Models\Flat::OCCUPANCY as $o)
                    <option value="{{ $o }}" @selected(old('occupancy', $flat?->occupancy ?? 'owner') === $o)>{{ __('society.occupancy_' . $o) }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <p class="muted">{{ __('society.member_hint') }}</p>
    <div class="actions">
        <button class="btn">{{ __('messages.save') }}</button>
        <a class="btn secondary" href="{{ route('society.flats.index') }}">{{ __('messages.cancel') }}</a>
    </div>
</form>
@endsection
