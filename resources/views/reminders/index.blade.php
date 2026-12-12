@extends('layouts.app')
@section('title', __('messages.reminders_title'))
@section('content')
<h1>{{ __('messages.reminders_title') }}</h1>

<div class="card table-scroll">
    <table><caption class="visually-hidden">{{ __('messages.reminders_title') }}</caption>
        <thead>
        <tr><th scope="col">{{ __('messages.customer') }}</th><th scope="col">{{ __('messages.oldest_due') }}</th><th scope="col" class="right">{{ __('messages.due') }}</th><th scope="col" class="no-print"><span class="visually-hidden">{{ __('messages.actions') }}</span></th></tr>
        </thead>
        <tbody>
        @forelse ($overdue as $row)
            <tr>
                <td><a href="{{ route('parties.show', $row->party) }}">{{ $row->party->name }}</a></td>
                <td>{{ \Illuminate\Support\Carbon::parse($row->oldest_due)->format('d/m/Y') }}</td>
                <td class="right bad">@inr($row->due_paise)</td>
                <td class="no-print right">
                    @if ($row->party->phone)
                        <form method="post" action="{{ route('reminders.store', $row->party) }}" target="_blank">
                            @csrf
                            <button class="btn wa" aria-label="{{ __('messages.send_reminder_to_new_window', ['name' => $row->party->name]) }}">{{ __('messages.send_reminder') }} <span class="visually-hidden">{{ __('messages.opens_in_new_window') }}</span></button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="muted">{{ __('messages.no_overdue') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card table-scroll">
    <h2>{{ __('messages.reminder_log') }}</h2>
    <table><caption class="visually-hidden">{{ __('messages.reminder_log') }}</caption>
        <thead><tr><th scope="col">{{ __('messages.date') }}</th><th scope="col">{{ __('messages.customer') }}</th><th scope="col">{{ __('messages.status') }}</th></tr></thead>
        <tbody>
        @forelse ($log as $r)
            <tr>
                <td>{{ $r->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                <td>{{ $r->party->name }}</td>
                <td>{{ __('messages.reminder_' . $r->status) }}</td>
            </tr>
        @empty
            <tr><td colspan="3" class="muted">{{ __('messages.nothing_yet') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $logLinks->links() }}
@endsection
