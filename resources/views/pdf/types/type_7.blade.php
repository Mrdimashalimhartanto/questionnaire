{{-- Nested Yes/No --}}
@php $lowerAnswer = strtolower(is_string($answer) ? $answer : ''); @endphp
<label class="radio-label">
    <span class="radio {{ $lowerAnswer === 'yes' ? 'is-checked' : '' }}" aria-hidden="true"></span>
    <span class="radio-text">Ya</span>
</label>
<label class="radio-label" style="margin-left: var(--radio-choice-gap);">
    <span class="radio {{ $lowerAnswer === 'no' ? 'is-checked' : '' }}" aria-hidden="true"></span>
    <span class="radio-text">Tidak</span>
</label>

@if (!empty($item['nested']) && is_array($item['nested']))
    <div style="margin-left: 20px; margin-top:6pt;">
        @foreach ($item['nested'] as $nested)
            <p><strong>- {{ $nested['question'] ?? '-' }}</strong></p>
            <div class="box">{{ $nested['answer'] ?? '-' }}</div>
        @endforeach
    </div>
@endif
