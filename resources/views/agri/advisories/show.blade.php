@extends('layouts.app')
@section('title', $advisory->title)
@section('content')
<h1>{{ $advisory->title }}</h1>
<p class="muted">{{ $advisory->on_date?->format('d/m/Y') }} · {{ $advisory->village ?? __('agri.village_all') }}</p>
<div class="card"><p style="white-space:pre-line">{{ $advisory->body }}</p></div>
<div class="card">
<h2>{{ __('agri.send_to_farmers') }}</h2>
@forelse ($recipients as $row)
<p>{{ $row['farmer']?->name }} ({{ $row['profile']->village }})
@if ($row['link']) <a class="btn wa" href="{{ $row['link'] }}" target="_blank" rel="noopener">{{ __('messages.send_reminder') }}</a> @endif</p>
@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse
</div>
@endsection
