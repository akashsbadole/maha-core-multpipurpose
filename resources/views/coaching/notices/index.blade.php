@extends('layouts.app')
@section('title', __('coaching.notices_title'))
@section('content')
<h1>{{ __('coaching.notices_title') }}</h1>

<div class="grid">
<div class="card">
<h2>{{ __('coaching.add_notice') }}</h2>
<form method="post" action="{{ route('coaching.notices.store') }}">
@csrf
<div class="row">
<div><label for="nbatch">{{ __('coaching.batch') }}</label><select id="nbatch" name="batch_id"><option value="">— {{ __('coaching.all_batches') }} —</option>
@foreach ($batches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
<div><label for="on_date">{{ __('coaching.on_date') }}</label><input id="on_date" type="date" name="on_date" required value="{{ today()->toDateString() }}"></div>
</div>
<label for="ntitle">{{ __('coaching.notice_title') }}</label><input id="ntitle" name="title" required maxlength="200">
<label for="nbody">{{ __('coaching.notes') }}</label><textarea id="nbody" name="body" rows="3" required></textarea>
<div class="actions"><button class="btn">{{ __('coaching.add_notice') }}</button></div>
</form>
<ul>
@foreach ($notices as $n)<li><strong>{{ $n->title }}</strong> ({{ $n->on_date?->format('d/m/Y') }}{{ $n->batch ? ' · '.$n->batch->name : '' }})<br>{{ $n->body }}
<form method="post" action="{{ route('coaching.notices.destroy', $n) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></li>@endforeach
</ul>
{{ $notices->links() }}
</div>

<div class="card">
<h2>{{ __('coaching.homework_title') }}</h2>
<form method="post" action="{{ route('coaching.homework.store') }}">
@csrf
<div class="row">
<div><label for="hbatch">{{ __('coaching.batch') }}</label><select id="hbatch" name="batch_id" required>@foreach ($batches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
<div><label for="due_on">{{ __('coaching.due_date') }}</label><input id="due_on" type="date" name="due_on"></div>
</div>
<label for="htitle">{{ __('coaching.notice_title') }}</label><input id="htitle" name="title" required maxlength="200">
<label for="hdesc">{{ __('coaching.notes') }}</label><textarea id="hdesc" name="description" rows="3"></textarea>
<div class="actions"><button class="btn">{{ __('coaching.homework_title') }}</button></div>
</form>
<ul>
@foreach ($homework as $h)<li><strong>{{ $h->title }}</strong> — {{ $h->batch?->name }} @if ($h->due_on) · {{ __('coaching.due_date') }} {{ $h->due_on->format('d/m/Y') }} @endif<br>{{ $h->description }}
<form method="post" action="{{ route('coaching.homework.destroy', $h) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></li>@endforeach
</ul>
{{ $homework->links() }}
</div>
</div>
@endsection
