@extends('layouts.app')
@section('title', __('tailor.profiles_title'))
@section('content')
<h1>{{ __('tailor.profiles_title') }}</h1>
<div class="actions no-print"><a class="btn" href="{{ route('tailor.profiles.create') }}">+ {{ __('tailor.add_profile') }}</a></div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('tailor.customer') }}</th><th scope="col">{{ __('tailor.garment') }}</th><th scope="col">{{ __('tailor.design_notes') }}</th></tr></thead>
<tbody>
@forelse ($profiles as $p)
<tr><td><strong>{{ $p->party?->name }}</strong></td><td>{{ __('tailor.garment_'.$p->garment_type) }}</td><td>{{ $p->design_notes ?? '—' }}<br><span class="muted">@foreach (($p->fields ?? []) as $k => $v) {{ __('tailor.field_'.$k) }}: {{ $v }} · @endforeach</span></td></tr>
@empty<tr><td colspan="3" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $profiles->links() }}
@endsection
