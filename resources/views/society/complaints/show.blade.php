@extends('layouts.app')
@section('title', $complaint->title)
@section('content')
<div class="actions no-print">
    <a class="btn secondary" href="{{ route('society.complaints.edit', $complaint) }}">{{ __('society.edit') }}</a>
    <a class="btn secondary" href="{{ route('society.complaints.index') }}">{{ __('society.complaints_title') }}</a>
    <form method="post" action="{{ route('society.complaints.destroy', $complaint) }}" onsubmit="return confirm(@js(__('society.delete_confirm')))">
        @csrf @method('DELETE')
        <button class="btn secondary" style="color:var(--bad);border-color:var(--bad)">{{ __('messages.remove') }}</button>
    </form>
</div>

<div class="card">
    <div class="inv-head">
        <h1 style="margin:0">{{ $complaint->title }}</h1>
        <span class="badge {{ $complaint->status === 'resolved' ? 'paid' : ($complaint->status === 'in_progress' ? 'partial' : 'unpaid') }}">{{ __('society.cstatus_' . $complaint->status) }}</span>
    </div>
    <div class="table-scroll">
        <table>
            <tbody>
                <tr>
                    <th scope="row">{{ __('society.flat') }}</th>
                    <td>
                        @if ($complaint->flat)
                            <a href="{{ route('society.flats.show', $complaint->flat) }}">{{ $complaint->flat->label }}</a>
                        @else
                            {{ __('society.common_area') }}
                        @endif
                    </td>
                </tr>
                <tr><th scope="row">{{ __('society.category') }}</th><td>{{ __('society.cat_' . $complaint->category) }}</td></tr>
                <tr><th scope="row">{{ __('messages.status') }}</th><td>{{ __('society.cstatus_' . $complaint->status) }}</td></tr>
                <tr><th scope="row">{{ __('society.created_on') }}</th><td>{{ $complaint->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td></tr>
                <tr><th scope="row">{{ __('society.updated_on') }}</th><td>{{ $complaint->updated_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td></tr>
                @if ($complaint->resolved_at)
                    <tr><th scope="row">{{ __('society.resolved_on') }}</th><td>{{ $complaint->resolved_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td></tr>
                @endif
            </tbody>
        </table>
    </div>
    @if ($complaint->description)
        <h2>{{ __('society.description') }}</h2>
        <div style="white-space:pre-line">{{ $complaint->description }}</div>
    @endif
    @if ($complaint->resolution_note)
        <h2>{{ __('society.resolution_note') }}</h2>
        <p class="ok" style="white-space:pre-line">{{ $complaint->resolution_note }}</p>
    @endif
</div>
@endsection
