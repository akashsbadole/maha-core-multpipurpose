@extends('layouts.app')
@section('title', __('society.import_flats'))
@section('content')
<h1>{{ __('society.import_flats') }}</h1>

@if (session('import_errors'))
    <div class="flash err" role="alert">
        <strong>{{ __('society.import_fix') }}</strong>
        <ul style="margin:.3rem 0 0;padding-left:1.1rem">
            @foreach (session('import_errors') as $e)
                <li>{{ __('society.import_line', ['line' => $e['line']]) }}: {{ __('society.err_' . $e['key'], ['value' => $e['value']]) }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form class="card" method="post" action="{{ route('society.flats.import.store') }}">
    @csrf
    <p>{{ __('society.import_help') }}</p>
    <pre class="muted" style="background:#f6f7f9;padding:.6rem;border-radius:7px;overflow-x:auto">A-101, सुरेश पाटील, 98220 12345, 850
A-102, मीना जोशी, 98900 12345, 850
B-201, , , 1050</pre>
    <label for="rows">{{ __('society.import_rows') }}</label>
    <textarea id="rows" name="rows" rows="12" required>{{ old('rows') }}</textarea>
    <p class="muted">{{ __('society.import_note') }}</p>
    <div class="actions">
        <button class="btn">{{ __('society.import_flats') }}</button>
        <a class="btn secondary" href="{{ route('society.flats.index') }}">{{ __('messages.cancel') }}</a>
    </div>
</form>
@endsection
