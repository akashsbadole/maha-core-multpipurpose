@extends('layouts.app')
@section('title', __('catalogue.title'))
@section('content')
<h1>{{ __('catalogue.entries_title') }}</h1>
<div class="card">
    <p><strong>{{ __('catalogue.share_link') }}:</strong> @if ($published)<a href="{{ $shareUrl }}">{{ $shareUrl }}</a>@else<span class="muted">{{ $shareUrl }}</span>@endif</p>
    <div class="actions no-print" style="margin-top:.6rem">
        <a class="btn" href="{{ route('catalogue.entries.create') }}">+ {{ __('catalogue.add_entry') }}</a>
        <a class="btn secondary" href="{{ route('catalogue.enquiries.index') }}">{{ __('catalogue.enquiries_title') }}</a>
        <a class="btn secondary" href="https://wa.me/?text={{ rawurlencode(__('catalogue.whatsapp_share_text').' '.$shareUrl) }}" target="_blank" rel="noopener">{{ __('catalogue.whatsapp_share') }}</a>
        @if (auth()->user()?->hasPermission('catalogue.manage'))
        <form method="post" action="{{ route('catalogue.publish') }}" style="display:inline">@csrf<input type="hidden" name="published" value="{{ $published ? 0 : 1 }}"><button class="btn secondary">{{ $published ? __('catalogue.unpublish') : __('catalogue.publish') }}</button></form>
        @endif
    </div>
</div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('catalogue.profile_name') }}</th><th scope="col">{{ __('catalogue.company_name') }}</th><th scope="col">{{ __('catalogue.price') }}</th><th scope="col">{{ __('catalogue.active') }}</th><th scope="col">{{ __('catalogue.enquiries_count') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($entries as $e)
<tr><td><strong>{{ $e->profile_name }}</strong>@if ($e->url)<br><a href="{{ $e->url }}" target="_blank" rel="noopener">{{ $e->url }}</a>@endif</td><td>{{ $e->company_name }}</td><td>{{ $e->price_paise !== null ? '₹'.number_format($e->price_paise / 100, 0) : __('catalogue.price_on_enquiry') }}</td><td>{{ $e->is_active ? '✓' : '—' }}</td><td>{{ $e->enquiries_count }}</td>
<td class="no-print right" style="white-space:nowrap"><a href="{{ route('catalogue.enquiries.index', ['entry' => $e->id]) }}">{{ __('catalogue.enquiries_title') }}</a>
@if (auth()->user()?->hasPermission('catalogue.manage'))
<a href="{{ route('catalogue.entries.edit', $e) }}">{{ __('messages.edit') }}</a>
<form method="post" action="{{ route('catalogue.entries.toggle-active', $e) }}" style="display:inline">@csrf<button class="btn link">{{ __('catalogue.active') }}</button></form>
<form method="post" action="{{ route('catalogue.entries.destroy', $e) }}" style="display:inline" onsubmit="return confirm(@js(__('catalogue.entry_deleted'))+'?')">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form>
@endif</td></tr>
@empty<tr><td colspan="6" class="muted">{{ __('catalogue.nothing_entries') }}</td></tr>@endforelse
</tbody></table></div>
@endsection
