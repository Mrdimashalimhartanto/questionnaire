{{-- With Child Question (render child as text / YN) --}}
@php
    $mainAnswer = is_array($answer) ? json_encode($answer, JSON_UNESCAPED_UNICODE) : (string) $answer;

    $childQ =
        $item['question_additional_type_with_child_question'] ??
        ($item['child_question'] ?? ($item['question_additional'] ?? null));

    $childTyp =
        $item['question_additional_type_with_child_question_options'] ??
        ($item['child_type'] ?? ($item['question_additional_type'] ?? null));
    $childTyp = is_string($childTyp) ? strtolower($childTyp) : $childTyp;

    $childRaw =
        $item['answer_additional_type_with_child_question'] ??
        ($item['answer_additional'] ?? ($item['child_answer'] ?? null));

    if ($childRaw === null && is_array($answer)) {
        $childRaw = $answer['child_answer'] ?? ($answer['answer_additional'] ?? ($answer['answer'] ?? null));
    }

    $childView = null;
    $childYN = null;
    switch ($childTyp) {
        case 'format_date':
            if (!empty($childRaw)) {
                try {
                    $childView = \Carbon\Carbon::parse($childRaw)->format('d/m/Y');
                } catch (\Exception $e) {
                    $childView = (string) $childRaw;
                }
            } else {
                $childView = '-';
            }
            break;
        case 'yes_or_no':
            $childYN = is_bool($childRaw) ? ($childRaw ? 'yes' : 'no') : $aliasYN($childRaw, 'yes', 'no');
            break;
        case 'simple_text':
        default:
            $childView =
                $childRaw === '' || $childRaw === null
                    ? '-'
                    : (is_array($childRaw)
                        ? json_encode($childRaw, JSON_UNESCAPED_UNICODE)
                        : (string) $childRaw);
            break;
    }
@endphp

<div class="box">{{ $mainAnswer }}</div>

@if ($childQ)
    <div style="margin-top:8pt;">
        <p><strong>Pertanyaan Tambahan:</strong> {{ $childQ }}</p>

        @if ($childTyp === 'yes_or_no')
            @php
                $isYes = $childYN === 'yes';
                $isNo = $childYN === 'no';
            @endphp
            <div class="q-answers">
                <span class="radio-label">
                    <span class="radio {{ $isYes ? 'is-checked' : '' }}" aria-hidden="true"></span>
                    <span class="radio-text">Ya</span>
                </span>
                <span class="radio-label">
                    <span class="radio {{ $isNo ? 'is-checked' : '' }}" aria-hidden="true"></span>
                    <span class="radio-text">Tidak</span>
                </span>
            </div>
        @else
            <p><strong>Jawaban:</strong> {{ $childView }}</p>
        @endif
    </div>
@endif
