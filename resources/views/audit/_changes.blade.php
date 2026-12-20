@php
    $old = is_array($log->old_values) ? $log->old_values : [];
    $new = is_array($log->new_values) ? $log->new_values : [];
    $keys = array_values(array_unique(array_merge(array_keys($old), array_keys($new))));
    $format = function ($value): string {
        if ($value === null) {
            return '—';
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_array($value)) {
            return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return (string) $value;
    };
@endphp
@forelse ($keys as $key)
    <div style="font-size:.85em;overflow-wrap:anywhere">
        <strong>{{ $key }}</strong>:
        @if (array_key_exists($key, $old) && array_key_exists($key, $new))
            <span class="muted">{{ $format($old[$key]) }}</span> → <span>{{ $format($new[$key]) }}</span>
        @elseif (array_key_exists($key, $old))
            <span class="muted">{{ $format($old[$key]) }}</span>
        @else
            <span>{{ $format($new[$key]) }}</span>
        @endif
    </div>
@empty
    <span class="muted">—</span>
@endforelse
