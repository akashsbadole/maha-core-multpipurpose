@extends('layouts.app')
@section('title', __('society.complaints_title'))
@section('content')
<h1>{{ __('society.complaints_title') }}</h1>

<div class="actions no-print">
    <a class="btn" href="{{ route('society.complaints.create') }}">+ {{ __('society.add_complaint') }}</a>
    <a class="btn secondary" href="{{ route('society.complaints.index') }}">{{ __('messages.all') }}</a>
    @foreach (\App\Society\Models\Complaint::STATUSES as $s)
        <a class="btn secondary" href="{{ route('society.complaints.index', ['status' => $s]) }}">{{ __('society.cstatus_' . $s) }}</a>
    @endforeach
</div>

@forelse ($complaints as $c)
    <div class="card">
        <div class="inv-head">
            <div>
                <strong>{{ $c->title }}</strong>
                <div class="muted">{{ __('society.cat_' . $c->category) }} · {{ $c->flat?->label ?? '—' }} · {{ $c->created_at->timezone(config('app.timezone'))->format('d/m/Y') }}</div>
            </div>
            <span class="badge {{ $c->status === 'resolved' ? 'paid' : ($c->status === 'in_progress' ? 'partial' : 'unpaid') }}">{{ __('society.cstatus_' . $c->status) }}</span>
        </div>
        @if ($c->description)<p>{{ $c->description }}</p>@endif
        @if ($c->resolution_note)<p class="ok">{{ $c->resolution_note }}</p>@endif
        <form method="post" action="{{ route('society.complaints.status', $c) }}" class="no-print row" style="align-items:end">
            @csrf
            <div>
                <label>{{ __('messages.status') }}</label>
                <select name="status">
                    @foreach (\App\Society\Models\Complaint::STATUSES as $s)
                        <option value="{{ $s }}" @selected($c->status === $s)>{{ __('society.cstatus_' . $s) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>{{ __('society.resolution_note') }}</label>
                <input name="resolution_note" maxlength="2000" value="{{ $c->resolution_note }}">
            </div>
            <div><button class="btn secondary">{{ __('messages.save') }}</button></div>
        </form>
    </div>
@empty
    <div class="card muted">{{ __('messages.nothing_yet') }}</div>
@endforelse
{{ $complaints->links() }}
@endsection
