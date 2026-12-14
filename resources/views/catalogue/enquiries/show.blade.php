@extends('layouts.app')
@section('title', $enquiry->name)
@section('content')
<h1>{{ $enquiry->name }}</h1>
<p class="muted">{{ __('catalogue.phone') }}: {{ $enquiry->phone }} · {{ __('catalogue.kind_'.$enquiry->kind) }} · {{ __('catalogue.source_'.$enquiry->source) }} · {{ __('catalogue.status') }}: {{ __('catalogue.status_'.$enquiry->status) }}@if ($enquiry->entry_title) · {{ __('catalogue.entry') }}: {{ $enquiry->entry_title }}@endif</p>
<div class="card">
    <p style="white-space:pre-wrap">{{ $enquiry->message }}</p>
    @if ($enquiry->party)<p><strong>{{ __('catalogue.customer') }}:</strong> <a href="{{ route('parties.index') }}">{{ $enquiry->party->name }}</a></p>@endif
    <div class="actions no-print" style="margin-top:.6rem">
        <a class="btn secondary" href="{{ $whatsAppLink }}" target="_blank" rel="noopener">WhatsApp</a>
        @if (!$enquiry->party && auth()->user()?->hasPermission('parties.create'))
        <form method="post" action="{{ route('catalogue.enquiries.convert', $enquiry) }}" style="display:inline">@csrf<button class="btn">{{ __('catalogue.convert_to_customer') }}</button></form>
        @endif
    </div>
</div>
@if (auth()->user()?->hasPermission('catalogue.manage'))
<form class="card" method="post" action="{{ route('catalogue.enquiries.status', $enquiry) }}">
@csrf @method('PUT')
<div class="row">
<div><label for="status">{{ __('catalogue.status') }}</label><select id="status" name="status">@foreach ($statuses as $s)<option value="{{ $s }}" @selected(old('status', $enquiry->status) === $s)>{{ __('catalogue.status_'.$s) }}</option>@endforeach</select></div>
<div><label for="follow_up_on">{{ __('catalogue.follow_up_on') }}</label><input id="follow_up_on" name="follow_up_on" type="date" value="{{ old('follow_up_on', $enquiry->follow_up_on?->toDateString()) }}"></div>
</div>
<label for="notes">{{ __('catalogue.notes') }}</label>
<textarea id="notes" name="notes" rows="3">{{ old('notes', $enquiry->notes) }}</textarea>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button></div>
</form>
@endif
<p><a href="{{ route('catalogue.enquiries.index') }}">← {{ __('catalogue.enquiries_title') }}</a></p>
@endsection
