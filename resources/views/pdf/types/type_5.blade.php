{{-- Yes/No with Additional --}}
@php
    $raw = $item['yes_or_no_with_other_question'] ?? ($item['answer'] ?? ($item['answer_value'] ?? ($item['value'] ?? ($answer ?? null))));
    $normYN = is_bool($raw) ? ($raw ? 'yes':'no') : $aliasYN($raw,'yes','no');

    $qYes = $item['question_additional'] ?? ($item['question_yes'] ?? null);
    $aYes = $item['answer_additional'] ?? ($item['answer_yes'] ?? null);
    $qNo  = $item['question_additional_no'] ?? ($item['question_no'] ?? null);
    $aNo  = $item['answer_additional_no'] ?? ($item['answer_no'] ?? null);
@endphp

<div class="q-answers">
    <span class="radio-label">
        <span class="radio {{ $normYN==='yes' ? 'is-checked':'' }}" aria-hidden="true"></span>
        <span class="radio-text">Ya</span>
    </span>
    <span class="radio-label">
        <span class="radio {{ $normYN==='no' ? 'is-checked':'' }}" aria-hidden="true"></span>
        <span class="radio-text">Tidak</span>
    </span>
</div>

@if ($normYN === 'yes')
    <div class="q-additional">
        <p><strong>Pertanyaan Tambahan:</strong> {{ $qYes ?: '-' }}</p>
        <p><strong>Jawaban:</strong> {{ ($aYes === '' || $aYes === null) ? '-' : $aYes }}</p>
    </div>
@elseif ($normYN === 'no')
    <div class="q-additional">
        <p><strong>Pertanyaan Tambahan (No):</strong> {{ $qNo ?: '-' }}</p>
        <p><strong>Jawaban:</strong> {{ ($aNo === '' || $aNo === null) ? '-' : $aNo }}</p>
    </div>
@endif
