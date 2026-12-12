@extends('layouts.app')
@section('title', __('society.notices_title'))
@section('content')
<h1>{{ __('society.notices_title') }}</h1>
<div class="actions no-print"><a class="btn" href="{{ route('society.notices.create') }}">+ {{ __('society.add_notice') }}</a></div>

@forelse ($notices as $n)
    <div class="card">
        <div class="inv-head">
            <a href="{{ route('society.notices.show', $n) }}"><strong>{{ $n->pinned ? '📌 ' : '' }}{{ $n->title }}</strong></a>
            <span>
                <span class="muted">{{ $n->posted_on->format('d/m/Y') }}</span>
                <a href="{{ route('society.notices.edit', $n) }}">{{ __('society.edit') }}</a>
            </span>
        </div>
        <p class="muted" style="margin-bottom:0">{{ \Illuminate\Support\Str::limit($n->body, 160) }}</p>
    </div>
@empty
    <div class="card muted">{{ __('messages.nothing_yet') }}</div>
@endforelse
{{ $notices->links() }}
@endsection
