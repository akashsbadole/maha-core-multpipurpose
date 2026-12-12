@if (session('status'))
    <div class="flash ok">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="flash err">{{ session('error') }}</div>
@endif
@if ($errors->any())
    <div class="flash err">
        <ul style="margin:0;padding-left:1.1rem">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
