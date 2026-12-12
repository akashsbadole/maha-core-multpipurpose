@if (session('status'))
    <div class="flash ok" role="status" aria-live="polite">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="flash err" role="alert">{{ session('error') }}</div>
@endif
@if ($errors->any())
    <div class="flash err" id="error-summary" tabindex="-1" role="alert">
        <p style="margin:0 0 .3rem"><strong>{{ __('messages.error_summary') }}</strong></p>
        <ul style="margin:0;padding-left:1.1rem">
            @foreach ($errors->getMessages() as $field => $messages)
                @foreach ($messages as $error)
                    @if (!str_contains($field, '.') && !str_contains($field, '['))
                        <li><a href="#{{ $field }}">{{ $error }}</a></li>
                    @else
                        <li>{{ $error }}</li>
                    @endif
                @endforeach
            @endforeach
        </ul>
    </div>
@endif
