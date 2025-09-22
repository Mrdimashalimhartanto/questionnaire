{{-- resources/views/pdf/partials/questions-loop.blade.php --}}
@php
    if (!isset($answers) || (!is_array($answers) && !($answers instanceof \Illuminate\Support\Collection))) {
        $answers = [];
    } elseif ($answers instanceof \Illuminate\Support\Collection) {
        $answers = $answers->toArray();
    }
    $norm = fn($s) => strtolower(trim((string) $s));
    $aliasYN = function ($s, $yes = 'yes', $no = 'no') {
        $x = strtolower(trim((string) $s));
        if (in_array($x, ['1', 'true', 'yes', 'y', 'iya', 'ya', 'setuju'], true)) {
            return $yes;
        }
        if (in_array($x, ['0', 'false', 'no', 'n', 'tidak', 'gak', 'enggak'], true)) {
            return $no;
        }
        return $x;
    };
    $toArray = function ($maybe) {
        if ($maybe instanceof \Illuminate\Support\Collection) {
            return $maybe->toArray();
        }
        if (is_string($maybe)) {
            $t = trim($maybe);
            if ($t !== '' && in_array($t[0], ['[', '{'])) {
                $dec = json_decode($t, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    return (array) $dec;
                }
            }
            return array_map('trim', explode(',', $maybe));
        }
        return is_array($maybe) ? $maybe : [];
    };
@endphp

@foreach ($answers as $index => $item)
    @php
        $type = $item['type'] ?? null;
        $answer = $item['answer'] ?? '';
        $lowerAnswer = strtolower(is_string($answer) ? $answer : '');
    @endphp

    <div style="margin-bottom:16pt;">
        <p><strong>{{ $index + 1 }}.</strong> {{ $item['question'] ?? '-' }}</p>

        {{-- ==== SALIN semua @switch($type) besar kamu di sini TANPA diubah ==== --}}
        @switch($type)
            {{-- ... (blok case '1' s/d '8' persis seperti yang kamu kirim) ... --}}

            @default
                <div class="box">{{ $answer }}</div>
        @endswitch
    </div>
@endforeach
