{{-- Date --}}
@php
    try {
        $formatted = \Carbon\Carbon::parse($answer)->format('d/m/Y');
    } catch (\Exception $e) {
        $formatted = $answer;
    }
@endphp
<div class="box">{{ $formatted }}</div>
