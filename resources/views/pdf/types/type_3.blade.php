{{-- Single Choice --}}
@php
    // 1) Ambil opsi dari repeater/fallback
    $optSource = $item['single_choice_options'] ?? ($item['options'] ?? []);
    $rawOptions = $toArray($optSource);

    $options = []; // label final untuk ditampilkan
    $valueToLabel = []; // map value => label

    foreach ($rawOptions as $row) {
        if (is_array($row)) {
            $label =
                $row['option_text'] ?? ($row['label'] ?? ($row['text'] ?? ($row['name'] ?? ($row['value'] ?? ''))));
            $value = $row['value'] ?? null;
            $label = (string) $label;
            if ($label !== '') {
                $options[] = $label;
            }
            if ($value !== null) {
                $valueToLabel[(string) $value] = $label;
            }
        } else {
            $label = (string) $row;
            if ($label !== '') {
                $options[] = $label;
            }
        }
    }
    $options = array_values(array_unique($options));

    // 2) Ambil jawaban dari banyak kemungkinan key
    $rawVal =
        $item['answer'] ??
        ($item['answer_value'] ??
            ($item['answer_text'] ??
                ($item['value'] ??
                    ($item['selected_value'] ??
                        ($item['selected_label'] ??
                            ($item['selected'] ?? ($item['answer_index'] ?? ($answer ?? null))))))));
    if (is_array($rawVal)) {
        $ansValue = $rawVal['value'] ?? null;
        $ansLabel = $rawVal['label'] ?? ($rawVal['text'] ?? null);
        $currentRaw = $ansValue ?? ($ansLabel ?? '');
    } else {
        $currentRaw = is_bool($rawVal) ? ($rawVal ? 'ya' : 'tidak') : (string) $rawVal;
    }

    // 3) Mapping angka index -> label (0/1-based)
    if ($currentRaw !== '' && is_numeric($currentRaw)) {
        $idx = (int) $currentRaw;
        if (isset($options[$idx])) {
            $currentRaw = (string) $options[$idx];
        } elseif ($idx > 0 && isset($options[$idx - 1])) {
            $currentRaw = (string) $options[$idx - 1];
        }
    } else {
        if ($currentRaw !== '' && isset($valueToLabel[$currentRaw])) {
            $currentRaw = $valueToLabel[$currentRaw];
        } elseif ($currentRaw !== '' && !empty($rawOptions) && is_array($rawOptions[0] ?? null)) {
            foreach ($rawOptions as $row) {
                $lbl = $row['option_text'] ?? ($row['label'] ?? ($row['text'] ?? ($row['name'] ?? '')));
                $val = $row['value'] ?? null;
                if ($val !== null && $norm($val) === $norm($currentRaw)) {
                    $currentRaw = (string) $lbl;
                    break;
                }
            }
        }
    }

    // Aliaskan label Y/N
    $currentAliased = $aliasYN($currentRaw, 'ya', 'tidak');
@endphp

<div class="q-answers">
    @forelse ($options as $label)
        @php $checked = $aliasYN($label, 'ya','tidak') === $currentAliased; @endphp
        <span class="radio-label">
            <span class="radio {{ $checked ? 'is-checked' : '' }}" aria-hidden="true"></span>
            <span class="radio-text">{{ $label !== '' ? $label : '-' }}</span>
        </span>
    @empty
        @php
            $isYes = $currentAliased === 'ya';
            $isNo = $currentAliased === 'tidak';
        @endphp
        <span class="radio-label">
            <span class="radio {{ $isYes ? 'is-checked' : '' }}" aria-hidden="true"></span>
            <span class="radio-text">Ya</span>
        </span>
        <span class="radio-label">
            <span class="radio {{ $isNo ? 'is-checked' : '' }}" aria-hidden="true"></span>
            <span class="radio-text">Tidak</span>
        </span>
    @endforelse
</div>
