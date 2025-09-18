{{-- Multiple Choice --}}
@php
    $opts = [];
    if (is_array($answer)) {
        $opts = $answer;
    } elseif (is_string($answer)) {
        $decoded = json_decode($answer, true);
        if (is_array($decoded) && isset($decoded[0]['option_text'])) {
            $opts = $decoded;
        } else {
            $opts = explode(',', $answer);
            $opts = array_map(fn($v) => ['option_text'=>trim($v), 'selected'=>true], $opts);
        }
    }
@endphp
<div class="q-answers">
    @foreach ($opts as $opt)
        <span class="checkbox-label">
            <input type="checkbox" {{ !empty($opt['selected']) ? 'checked' : '' }} disabled>
            <span>{{ $opt['option_text'] ?? '-' }}</span>
        </span>
    @endforeach
</div>
