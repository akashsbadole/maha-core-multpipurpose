@extends('layouts.admin')
@section('title', $error->exception_class)
@section('content')
<div class="adm-page-head"><div>
    <h1>{{ $error->exception_class }}</h1>
    <p class="muted">{{ $error->message }}</p>
    <p class="muted">{{ __('support.status') }}: {{ $error->status }} · {{ __('support.errors_occurrences') }}: {{ $error->occurrences }} · {{ __('support.errors_first_seen') }}: {{ $error->first_seen_at?->format('d/m/Y H:i') }} · {{ __('support.errors_last_seen') }}: {{ $error->last_seen_at?->format('d/m/Y H:i') }} · {{ __('support.tenant') }}: {{ $error->tenant?->name ?? '—' }} · {{ $error->route_name ?? '—' }}</p>
</div></div>
<form class="card" method="post" action="{{ route('admin.errors.update', $error) }}">
@csrf @method('PUT')
<label for="status">{{ __('support.status') }}</label>
<select id="status" name="status">@foreach (\App\Models\ErrorIssue::STATUSES as $s)<option value="{{ $s }}" @selected($error->status === $s)>{{ $s }}</option>@endforeach</select>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button></div>
</form>
<div class="card">
    <h2>{{ __('support.errors_trace') }}</h2>
    <pre style="white-space:pre-wrap;word-break:break-word">@foreach ($error->trace ?? [] as $f){{ $f['file'] ?? '' }}:{{ $f['line'] ?? '' }} {{ $f['function'] ?? '' }}()
@endforeach</pre>
</div>
<div class="card">
    <h2>{{ __('support.errors_context') }}</h2>
    <pre style="white-space:pre-wrap;word-break:break-word">{{ json_encode($error->context, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
</div>
<p><a href="{{ route('admin.errors.index') }}">← {{ __('support.errors_title') }}</a></p>
@endsection
