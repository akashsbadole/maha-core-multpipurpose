@extends('layouts.app')
@section('title', $ticket->subject)
@section('content')
<h1>{{ $ticket->subject }}</h1>
<p class="muted">{{ __('support.category_'.$ticket->category) }} · {{ __('support.priority_'.$ticket->priority) }} · {{ __('support.status_'.$ticket->status) }} · {{ __('support.created_by') }}: {{ $ticket->creator?->name }}</p>
<div class="card">
@foreach ($ticket->visibleReplies as $r)
    <div style="display:flex;justify-content:space-between;gap:1rem;padding:.6rem 0;border-bottom:1px solid var(--line)">
        <span><strong>{{ $r->author_type === 'admin' ? __('support.admin_team') : (($r->author?->name) ?? __('support.you')) }}</strong><br>{{ $r->body }}</span>
        <span class="muted">{{ $r->created_at?->format('d/m/Y H:i') }}</span>
    </div>
@endforeach
</div>
@if ($ticket->status !== 'closed')
<form class="card" method="post" action="{{ route('support.replies.store', $ticket->id) }}">
@csrf
<label for="body">{{ __('support.reply') }}</label>
<textarea id="body" name="body" rows="4" required placeholder="{{ __('support.reply_placeholder') }}"></textarea>
<div class="actions">
    <button class="btn">{{ __('support.reply') }}</button>
    <form method="post" action="{{ route('support.close', $ticket->id) }}" style="display:inline">@csrf<button class="btn secondary">{{ __('support.close') }}</button></form>
</div>
</form>
@else
<div class="actions">
    <form method="post" action="{{ route('support.reopen', $ticket->id) }}">@csrf<button class="btn secondary">{{ __('support.reopen') }}</button></form>
</div>
@endif
<p><a href="{{ route('support.index') }}">← {{ __('support.title') }}</a></p>
@endsection
