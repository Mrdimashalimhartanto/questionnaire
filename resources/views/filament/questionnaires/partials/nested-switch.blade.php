@php
    $nestedType = (int) ($nestedQ['question_type'] ?? 0);
@endphp

@switch($nestedType)
    @case(1)
        <input type="text" class="w-full px-3 py-2 text-sm border rounded-md bg-white" placeholder="Teks jawaban">
    @break

    @case(2)
        <input type="date" class="w-full px-3 py-2 text-sm border rounded-md bg-white">
    @break

    @case(3)
        <div class="flex flex-wrap gap-4">
            @foreach ($nestedQ['single_choice_options'] ?? [] as $option)
                <label class="inline-flex items-center text-sm">
                    <input type="radio" class="form-radio text-primary" name="n_single_{{ $index }}_{{ $nestedIndex }}">
                    <span class="ml-2">{{ $option['option_text'] ?? '-' }}</span>
                </label>
            @endforeach
        </div>
    @break

    @case(4)
        <div class="flex flex-col gap-2">
            @foreach ($nestedQ['multiple_choice_options'] ?? [] as $option)
                <label class="inline-flex items-center text-sm">
                    <input type="checkbox" class="form-checkbox text-primary mr-2">
                    <span>{{ $option['option_text'] ?? '-' }}</span>
                </label>
            @endforeach
        </div>
    @break

    @case(5)
        {{-- … (blok cabang YES/NO seperti sebelumnya) --}}
        {{-- kamu bisa tempel type 5 nested yg sudah jadi kemarin --}}
    @break

    @case(6)
        {{-- … type 6 child --}}
    @break

    @case(7)
        {{-- … type 7 nested level-2 (boleh simple 1–4 untuk ringkas) --}}
    @break

    @case(8)
        <input type="file"
            class="block w-full text-sm text-gray-700 file:mr-4 file:py-2 file:px-3 file:rounded-md file:border file:bg-gray-100">
    @break

    @default
        <p class="text-xs text-red-500">Jenis pertanyaan nested tidak dikenali.</p>
@endswitch
