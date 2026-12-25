@extends('layouts.app')
@section('title', __('catalogue.title'))
@section('content')
<h1>{{ __('catalogue.entries_title') }}</h1>
<div class="card">
    <p><strong>{{ __('catalogue.share_link') }}:</strong> @if ($published)<a href="{{ $shareUrl }}" target="_blank" rel="noopener">{{ $shareUrl }}</a>@else<span class="muted">{{ $shareUrl }}</span>@endif</p>
    <div class="actions no-print" style="margin-top:.6rem">
        @if (auth()->user()?->hasPermission('catalogue.manage'))
        <a class="btn" href="{{ route('catalogue.entries.create') }}">+ {{ __('catalogue.add_entry') }}</a>
        <a class="btn secondary" href="{{ route('catalogue.enquiries.index') }}">{{ __('catalogue.enquiries_title') }}</a>
        <a class="btn secondary" href="https://wa.me/?text={{ rawurlencode(__('catalogue.whatsapp_share_text').' '.$shareUrl) }}" target="_blank" rel="noopener">{{ __('catalogue.whatsapp_share') }}</a>
        <form method="post" action="{{ route('catalogue.publish') }}" style="display:inline">@csrf<input type="hidden" name="published" value="{{ $published ? 0 : 1 }}"><button class="btn secondary">{{ $published ? __('catalogue.unpublish') : __('catalogue.publish') }}</button></form>
        @endif
    </div>
</div>

@if (auth()->user()?->hasPermission('catalogue.manage'))
<form class="card no-print" method="post" action="{{ route('catalogue.settings.update') }}" style="margin-top:1rem">
    @csrf @method('PUT')
    <h2 style="margin-top:0">{{ __('catalogue.landing_settings') }}</h2>
    <p class="muted" style="margin-top:-.25rem">{{ __('catalogue.landing_settings_hint') }}</p>
    <div class="row">
        <div>
            <label for="catalog_theme">{{ __('catalogue.theme') }}</label>
            <select id="catalog_theme" name="catalog_theme">
                @foreach (['classic', 'modern', 'minimal', 'bold', 'spotlight'] as $value)
                    <option value="{{ $value }}" @selected(old('catalog_theme', $tenant->catalog_theme ?? 'classic') === $value)>{{ __('catalogue.theme_' . $value) }}</option>
                @endforeach
            </select>
        </div>
        <div><label for="catalog_hero_title">{{ __('catalogue.hero_title') }}</label><input id="catalog_hero_title" name="catalog_hero_title" maxlength="160" value="{{ old('catalog_hero_title', $tenant->catalog_hero_title) }}" placeholder="{{ $tenant->name }}"></div>
        <div><label for="catalog_tagline">{{ __('catalogue.tagline') }}</label><input id="catalog_tagline" name="catalog_tagline" maxlength="255" value="{{ old('catalog_tagline', $tenant->catalog_tagline) }}" placeholder="{{ __('catalogue.tagline_placeholder') }}"></div>
        <div><label for="catalog_cta_label">{{ __('catalogue.cta_label') }}</label><input id="catalog_cta_label" name="catalog_cta_label" maxlength="60" value="{{ old('catalog_cta_label', $tenant->catalog_cta_label) }}" placeholder="{{ __('catalogue.cta_placeholder') }}"></div>
        <div><label for="catalog_contact_email">{{ __('catalogue.contact_email') }}</label><input id="catalog_contact_email" name="catalog_contact_email" type="email" maxlength="190" value="{{ old('catalog_contact_email', $tenant->catalog_contact_email) }}"></div>
        <div><label for="catalog_whatsapp">{{ __('catalogue.whatsapp_number') }}</label><input id="catalog_whatsapp" name="catalog_whatsapp" maxlength="30" value="{{ old('catalog_whatsapp', $tenant->catalog_whatsapp) }}" placeholder="919876543210"></div>
        <div style="grid-column:1/-1"><label for="catalog_address">{{ __('catalogue.contact_address') }}</label><input id="catalog_address" name="catalog_address" maxlength="500" value="{{ old('catalog_address', $tenant->catalog_address ?? $tenant->address) }}" placeholder="{{ $tenant->address }}"></div>
        <div style="grid-column:1/-1"><label for="catalog_about">{{ __('catalogue.about_us') }}</label><textarea id="catalog_about" name="catalog_about" rows="4" maxlength="3000" placeholder="{{ __('catalogue.about_placeholder') }}">{{ old('catalog_about', $tenant->catalog_about) }}</textarea></div>
        <div style="grid-column:1/-1"><label for="catalog_map_embed_url">{{ __('catalogue.map_embed_url') }}</label><input id="catalog_map_embed_url" name="catalog_map_embed_url" maxlength="1000" value="{{ old('catalog_map_embed_url', $tenant->catalog_map_embed_url) }}" placeholder="https://www.google.com/maps/embed?pb=..."><p class="muted" style="margin:.25rem 0 0">{{ __('catalogue.map_embed_help') }}</p></div>
    </div>
    <label style="display:flex;gap:.5rem;align-items:center;margin-top:.75rem"><input type="checkbox" name="catalog_show_prices" value="1" @checked(old('catalog_show_prices', $tenant->catalog_show_prices ?? true))> {{ __('catalogue.show_prices') }}</label>
    <div class="actions"><button class="btn">{{ __('catalogue.save_landing_settings') }}</button>@if($published) <a class="btn secondary" href="{{ $shareUrl }}" target="_blank" rel="noopener">{{ __('catalogue.open_landing_page') }}</a>@endif</div>
</form>
@endif

<div class="card table-scroll" style="margin-top:1rem"><table>
<thead><tr><th scope="col">{{ __('catalogue.profile_name') }}</th><th scope="col">{{ __('catalogue.company_name') }}</th><th scope="col">{{ __('catalogue.price') }}</th><th scope="col">{{ __('catalogue.active') }}</th><th scope="col">{{ __('catalogue.enquiries_count') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($entries as $e)
<tr><td><strong>{{ $e->profile_name }}</strong>@if ($e->url)<br><a href="{{ $e->url }}" target="_blank" rel="noopener">{{ $e->url }}</a>@endif</td><td>{{ $e->company_name }}</td><td>{{ $e->price_paise !== null ? '₹'.number_format($e->price_paise / 100, 0) : __('catalogue.price_on_enquiry') }}</td><td>{{ $e->is_active ? '✓' : '—' }}</td><td>{{ $e->enquiries_count }}</td>
<td class="no-print right" style="white-space:nowrap">
@if (auth()->user()?->hasPermission('catalogue.manage'))
<a href="{{ route('catalogue.enquiries.index', ['entry' => $e->id]) }}">{{ __('catalogue.enquiries_title') }}</a>
<a href="{{ route('catalogue.entries.edit', $e) }}">{{ __('messages.edit') }}</a>
<form method="post" action="{{ route('catalogue.entries.toggle-active', $e) }}" style="display:inline">@csrf<button class="btn link">{{ __('catalogue.active') }}</button></form>
<form method="post" action="{{ route('catalogue.entries.destroy', $e) }}" style="display:inline" onsubmit="return confirm(@js(__('catalogue.entry_deleted'))+'?')">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form>
@endif</td></tr>
@empty<tr><td colspan="6" class="muted">{{ __('catalogue.nothing_entries') }}</td></tr>@endforelse
</tbody></table></div>
@endsection
