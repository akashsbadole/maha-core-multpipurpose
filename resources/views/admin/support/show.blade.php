@extends('layouts.admin')
@section('title', $ticket->subject)
@section('content')
<div class="adm-page-head"><div>
    <h1>{{ $ticket->subject }}</h1>
    <p class="muted">{{ $ticket->tenant?->name }} · {{ __('support.category_'.$ticket->category) }} · {{ __('support.priority_'.$ticket->priority) }} · {{ __('support.status_'.$ticket->status) }} · {{ __('support.created_by') }}: {{ $ticket->creator?->name }}</p>
</div></div>
<div class="card">
@foreach ($ticket->replies as $r)
    <div style="display:flex;justify-content:space-between;gap:1rem;padding:.6rem 0;border-bottom:1px solid var(--line);{{ $r->is_internal_note ? 'opacity:.75' : '' }}">
        <span><strong>{{ $r->author_type === 'admin' ? __('support.admin_team') : ($r->author?->name ?? '—') }}</strong>@if ($r->is_internal_note) <em>({{ __('support.internal_note') }})</em>@endif<br>{{ $r->body }}</span>
        <span class="muted">{{ $r->created_at?->format('d/m/Y H:i') }}</span>
    </div>
@endforeach
</div>
@if ($ticket->status !== 'closed')
<form class="card" method="post" action="{{ route('admin.support.replies.store', $ticket) }}">
@csrf
<label for="body">{{ __('support.reply') }}</label>
<textarea id="body" name="body" rows="4" required></textarea>
<label><input type="checkbox" name="internal" value="1"> {{ __('support.internal_note') }}</label>
<div class="actions"><button class="btn">{{ __('support.reply') }}</button></div>
</form>
<div class="actions">
    <form method="post" action="{{ route('admin.support.close', $ticket) }}">@csrf<button class="btn secondary">{{ __('support.close') }}</button></form>
</div>
@else
<div class="actions">
    <form method="post" action="{{ route('admin.support.reopen', $ticket) }}">@csrf<button class="btn secondary">{{ __('support.reopen') }}</button></form>
</div>
@endif
<p><a href="{{ route('admin.support.index') }}">← {{ __('support.title') }}</a></p>
@endsection
