@extends('layouts.app')
@section('title', __('society.complaints_title'))
@section('content')
<h1>{{ __('society.complaints_title') }}</h1>

<div class="actions no-print">
    <a class="btn" href="{{ route('society.complaints.create') }}">+ {{ __('society.add_complaint') }}</a>
    <a class="btn secondary" href="{{ route('society.complaints.index') }}" @if (!request('status')) aria-current="page" @endif>{{ __('messages.all') }}</a>
    @foreach (\App\Society\Models\Complaint::STATUSES as $s)
        <a class="btn secondary" href="{{ route('society.complaints.index', ['status' => $s]) }}" @if (request('status') === $s) aria-current="page" @endif>{{ __('society.cstatus_' . $s) }}</a>
    @endforeach
</div>

@forelse ($complaints as $c)
    <div class="card">
        <div class="inv-head">
            <div>
                <a href="{{ route('society.complaints.show', $c) }}"><strong>{{ $c->title }}</strong></a>
                <div class="muted">{{ __('society.cat_' . $c->category) }} · {{ $c->flat?->label ?? '—' }} · {{ $c->created_at->timezone(config('app.timezone'))->format('d/m/Y') }}</div>
            </div>
            <span class="badge {{ $c->status === 'resolved' ? 'paid' : ($c->status === 'in_progress' ? 'partial' : 'unpaid') }}">{{ __('society.cstatus_' . $c->status) }}</span>
        </div>
        @if ($c->description)<p>{{ $c->description }}</p>@endif
        @if ($c->resolution_note)<p class="ok">{{ $c->resolution_note }}</p>@endif
        <div class="actions no-print">
            <a class="btn secondary" href="{{ route('society.complaints.edit', $c) }}">{{ __('society.edit') }}</a>
            <form method="post" action="{{ route('society.complaints.destroy', $c) }}" onsubmit="return confirm(@js(__('society.delete_confirm')))">
                @csrf @method('DELETE')
                <button class="btn secondary" style="color:var(--bad);border-color:var(--bad)" aria-label="{{ __('messages.delete_complaint_named', ['name' => $c->title]) }}">{{ __('messages.remove') }}</button>
            </form>
        </div>
        <form method="post" action="{{ route('society.complaints.status', $c) }}" class="no-print row" style="align-items:end">
            @csrf
            <div>
                <label for="complaint-status-{{ $c->id }}">{{ __('messages.status') }}</label>
                <select id="complaint-status-{{ $c->id }}" name="status">
                    @foreach (\App\Society\Models\Complaint::STATUSES as $s)
                        <option value="{{ $s }}" @selected($c->status === $s)>{{ __('society.cstatus_' . $s) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="complaint-note-{{ $c->id }}">{{ __('society.resolution_note') }}</label>
                <input id="complaint-note-{{ $c->id }}" name="resolution_note" maxlength="2000" value="{{ $c->resolution_note }}">
            </div>
            <div><button class="btn secondary" aria-label="{{ __('messages.save_complaint_named', ['name' => $c->title]) }}">{{ __('messages.save') }}</button></div>
        </form>
    </div>
@empty
    <div class="card muted">{{ __('messages.nothing_yet') }}</div>
@endforelse
{{ $complaints->links() }}
@endsection
