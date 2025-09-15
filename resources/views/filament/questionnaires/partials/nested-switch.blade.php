@php
    // Tipe pertanyaan nested
    $nestedType = (int) ($nestedQ['question_type'] ?? 0);

    // Normalisasi opsi (bisa datang sebagai array atau string JSON)
    $single = $nestedQ['single_choice_options'] ?? [];
    if (is_string($single)) {
        $tmp = json_decode($single, true);
        $single = is_array($tmp) ? $tmp : [];
    }

    $multi = $nestedQ['multiple_choice_options'] ?? [];
    if (is_string($multi)) {
        $tmp = json_decode($multi, true);
        $multi = is_array($tmp) ? $tmp : [];
    }

    // Batasi jumlah opsi supaya HTML tidak membengkak jika data anomali
    $MAX_OPTIONS = 50;
    $single = array_slice($single, 0, $MAX_OPTIONS);
    $multi = array_slice($multi, 0, $MAX_OPTIONS);

    // Helper aman untuk teks opsi
    $optText = static function ($opt) {
        return is_array($opt) ? $opt['option_text'] ?? '-' : (string) $opt;
    };
@endphp

@switch($nestedType)
    {{-- 1) Simple Text --}}
    @case(1)
        <input type="text" class="w-full px-3 py-2 text-sm border rounded-md bg-white" placeholder="Teks jawaban" readonly
            disabled>
    @break

    {{-- 2) Format Date --}}
    @case(2)
        <input type="date" class="w-full px-3 py-2 text-sm border rounded-md bg-white" readonly disabled>
    @break

    {{-- 3) Single Choice --}}
    @case(3)
        <div class="flex flex-wrap gap-4">
            @foreach ($single as $i => $option)
                @php
                    $id = "n_single_{$index}_{$nestedIndex}_{$i}";
                    $name = "n_single_{$index}_{$nestedIndex}";
                @endphp
                <label class="inline-flex items-center text-sm" for="{{ $id }}">
                    <input id="{{ $id }}" type="radio" class="form-radio text-primary" name="{{ $name }}"
                        disabled>
                    <span class="ml-2">{{ $optText($option) }}</span>
                </label>
            @endforeach
            @if (empty($single))
                <p class="text-xs text-gray-500">Tidak ada opsi.</p>
            @endif
        </div>
    @break

    {{-- 4) Multiple Choice --}}
    @case(4)
        <div class="flex flex-col gap-2">
            @foreach ($multi as $i => $option)
                @php
                    $id = "n_multi_{$index}_{$nestedIndex}_{$i}";
                @endphp
                <label class="inline-flex items-center text-sm" for="{{ $id }}">
                    <input id="{{ $id }}" type="checkbox" class="form-checkbox text-primary mr-2"
                        name="n_multi_{{ $index }}_{{ $nestedIndex }}[]" disabled>
                    <span>{{ $optText($option) }}</span>
                </label>
            @endforeach
            @if (empty($multi))
                <p class="text-xs text-gray-500">Tidak ada opsi.</p>
            @endif
        </div>
    @break

    {{-- 5) Yes/No dengan pertanyaan tambahan (preview ringan) --}}
    @case(5)
        @php $nm = "n_yn_{$index}_{$nestedIndex}"; @endphp
        <div class="space-y-2">
            <div class="flex gap-6">
                <label class="inline-flex items-center text-sm">
                    <input type="radio" class="form-radio text-primary" name="{{ $nm }}" disabled>
                    <span class="ml-2">Ya</span>
                </label>
                <label class="inline-flex items-center text-sm">
                    <input type="radio" class="form-radio text-primary" name="{{ $nm }}" disabled>
                    <span class="ml-2">Tidak</span>
                </label>
            </div>
            {{-- Tampilkan placeholder field tambahan saja, tanpa logika kondisi berat --}}
            <input type="text" class="w-full px-3 py-2 border rounded-md bg-gray-50 text-sm"
                placeholder="(Preview) Jawaban tambahan" readonly disabled>
        </div>
    @break

    {{-- 6) Question with child question (preview sederhana) --}}
    @case(6)
        <div class="space-y-2">
            <input type="text" class="w-full px-3 py-2 text-sm border rounded-md bg-white" placeholder="Pertanyaan utama"
                readonly disabled>
            <input type="text" class="w-full px-3 py-2 text-sm border rounded-md bg-gray-50" placeholder="Pertanyaan anak"
                readonly disabled>
        </div>
    @break

    {{-- 7) Nested lagi di dalam nested → dibatasi (untuk cegah rekursi dalam) --}}
    @case(7)
        <p class="text-xs text-amber-600">
            (Preview) Nested di dalam nested dibatasi pada satu level untuk mencegah tampilan terlalu dalam.
        </p>
    @break

    {{-- 8) Upload/File --}}
    @case(8)
        <input type="file"
            class="block w-full text-sm text-gray-700 file:mr-4 file:py-2 file:px-3 file:rounded-md file:border file:bg-gray-100"
            accept="image/*,application/pdf" disabled>
    @break

    @default
        <p class="text-xs text-red-500">Jenis pertanyaan nested tidak dikenali.</p>
@endswitch
