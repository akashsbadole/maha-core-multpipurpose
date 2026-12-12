@extends('layouts.app')
@section('title', $notice->title)
@section('content')
<div class="actions no-print">
    <a class="btn secondary" href="{{ route('society.notices.edit', $notice) }}">{{ __('society.edit') }}</a>
    <a class="btn wa" href="{{ $shareLink }}" target="_blank" rel="noopener noreferrer">{{ __('society.share_whatsapp') }} <span class="visually-hidden">{{ __('messages.opens_in_new_window') }}</span></a>
    <button class="btn secondary" onclick="window.print()">{{ __('messages.print') }}</button>
    <form method="post" action="{{ route('society.notices.destroy', $notice) }}" onsubmit="return confirm(@js(__('society.delete_confirm')))">
        @csrf @method('DELETE')
        <button class="btn secondary" style="color:var(--bad);border-color:var(--bad)">{{ __('messages.remove') }}</button>
    </form>
</div>
<div class="card">
    <div class="inv-head"><h1 style="margin:0">{{ $notice->title }}</h1><span class="muted">{{ $notice->posted_on->format('d/m/Y') }}</span></div>
    <div style="white-space:pre-line;margin-top:1rem">{{ $notice->body }}</div>
    <p class="muted" style="margin-top:1.5rem">— {{ $tenant->name }}</p>
</div>
@endsection
