@extends('layouts.app')
@section('title', __('society.flats_title'))
@section('content')
<h1>{{ __('society.flats_title') }}</h1>

<div class="actions no-print">
    <a class="btn" href="{{ route('society.flats.create') }}">+ {{ __('society.add_flat') }}</a>
    <a class="btn secondary" href="{{ route('society.flats.import') }}">{{ __('society.import_flats') }}</a>
</div>

<div class="card table-scroll">
    <table><caption class="visually-hidden">{{ __('society.flats_title') }}</caption>
        <thead>
        <tr>
            <th scope="col">{{ __('society.flat') }}</th><th scope="col">{{ __('society.member') }}</th><th scope="col">{{ __('messages.phone') }}</th>
            <th scope="col" class="right">{{ __('society.area_sqft') }}</th><th scope="col" class="right">{{ __('messages.balance') }}</th><th scope="col" class="no-print"><span class="visually-hidden">{{ __('messages.actions') }}</span></th>
        </tr>
        </thead>
        <tbody>
        @forelse ($flats as $flat)
            <tr>
                <td><a href="{{ route('society.flats.show', $flat) }}"><strong>{{ $flat->label }}</strong></a></td>
                <td>
                    @if ($flat->party)
                        <a href="{{ route('parties.show', $flat->party) }}">{{ $flat->party->name }}</a>
                    @else
                        <span class="muted">—</span>
                    @endif
                </td>
                <td>{{ $flat->party?->phone ? '+' . $flat->party->phone : '—' }}</td>
                <td class="right">{{ $flat->area_sqft !== null ? rtrim(rtrim(number_format($flat->area_sqft, 2, '.', ''), '0'), '.') : '—' }}</td>
                <td class="right">
                    @if ($flat->party && isset($balances[$flat->party_id]))
                        @php($b = (int) $balances[$flat->party_id]->balance_paise)
                        <span class="{{ $b > 0 ? 'bad' : '' }}">@inr($b)</span>
                    @else
                        —
                    @endif
                </td>
                <td class="no-print right" style="white-space:nowrap">
                    <a href="{{ route('society.flats.edit', $flat) }}" aria-label="{{ __('messages.edit_flat_named', ['name' => $flat->label]) }}">{{ __('messages.edit') }}</a>
                    <form method="post" action="{{ route('society.flats.destroy', $flat) }}" style="display:inline" onsubmit="return confirm(@js(__('society.delete_confirm')))">@csrf @method('DELETE')<button class="btn link" aria-label="{{ __('messages.delete_flat_named', ['name' => $flat->label]) }}">{{ __('messages.remove') }}</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">{{ __('messages.nothing_yet') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="muted">{{ __('society.balance_note') }}</p>
{{ $flats->links() }}
@endsection
