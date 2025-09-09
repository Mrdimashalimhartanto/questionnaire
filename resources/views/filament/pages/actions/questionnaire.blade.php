<div class="p-6 space-y-6 dark:bg-gray-800 rounded-xl shadow-lg">
    <!-- Judul Kuisioner -->
    <div>
        <h2 class="text-xl font-bold text-gray-900 dark:text-white">
            {{ $record->questionnaire_name ?? 'Tidak tersedia' }}
        </h2>
        <p class="text-gray-500 dark:text-gray-400 italic">
            {{ $record->questionnaire_description ?? 'Tidak tersedia' }}
        </p>
    </div>

    @php
        $questions = is_string($record->questionnaire_json)
            ? json_decode($record->questionnaire_json, true)
            : $record->questionnaire_json;

        $questions = is_string($questions) ? json_decode($questions, true) : $questions;
    @endphp

    @if (is_array($questions))
        @foreach ($questions as $index => $question)
            <div class="space-y-6">
                {{-- Nomor & Pertanyaan --}}
                <p class="text-base text-black leading-relaxed">
                    {{ $index + 1 }}. {{ $question['question_desc'] ?? 'Pertanyaan tidak tersedia' }}
                </p>

                {{-- Tampilan berdasarkan tipe pertanyaan --}}
                @switch($question['question_type'])
                    @case(1)
                        {{-- Simple Text --}}
                        <input type="text" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-gray-50"
                            placeholder="Jawaban singkat...">
                    @break

                    @case(2)
                        {{-- Format Date --}}
                        <input type="date" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-gray-50">
                    @break

                    @case(3)
                        {{-- Single Choice --}}
                        <div class="flex flex-wrap gap-4 mt-2">
                            @foreach ($question['single_choice_options'] ?? [] as $option)
                                <label class="inline-flex items-center text-sm text-gray-700 leading-tight">
                                    <input type="radio" class="form-radio text-primary"
                                        name="single_choice_{{ $index }}">
                                    <span class="ml-2">{{ $option['option_text'] ?? '-' }}</span>
                                </label>
                            @endforeach
                        </div>
                    @break

                    @case(4)
                        {{-- Multiple Choice --}}
                        <div class="flex flex-col gap-2 mt-2">
                            @foreach ($question['multiple_choice_options'] ?? [] as $option)
                                <label class="inline-flex items-center text-sm text-gray-700 leading-tight">
                                    <input type="checkbox" class="form-checkbox text-primary mr-2">
                                    <span>{{ $option['option_text'] ?? '-' }}</span>
                                </label>
                            @endforeach
                        </div>
                    @break

                    @case(5)
                        @php
                            $questionId = 'question_' . $index;
                            $answer = $question['answer'] ?? null;
                        @endphp

                        <div x-data="{ answer: '{{ $answer }}' }" class="space-y-4">
                            {{-- Pilihan Yes / No --}}
                            <div class="flex flex-wrap gap-6 mt-2">
                                <label class="inline-flex items-center text-sm">
                                    <input type="radio" name="{{ $questionId }}_yn" value="yes"
                                        class="form-radio text-primary" x-model="answer">
                                    <span class="ml-2">Yes</span>
                                </label>
                                <label class="inline-flex items-center text-sm">
                                    <input type="radio" name="{{ $questionId }}_yn" value="no"
                                        class="form-radio text-primary" x-model="answer">
                                    <span class="ml-2">No</span>
                                </label>
                            </div>

                            {{-- Field tambahan jika jawab Yes --}}
                            @if (!empty($question['question_additional']))
                                <div x-show="answer === 'yes'" class="mt-3 space-y-2">
                                    <label class="text-sm text-gray-700 font-medium">
                                        {{ $question['question_additional'] }}
                                    </label>

                                    @if ($question['question_additional_type'] === 'simple_text')
                                        <input type="text"
                                            class="w-full mt-1 px-3 py-2 border rounded-md bg-gray-50 text-sm">
                                    @elseif ($question['question_additional_type'] === 'format_date')
                                        <input type="date"
                                            class="w-full mt-1 px-3 py-2 border rounded-md bg-gray-50 text-sm">
                                    @elseif ($question['question_additional_type'] === 'yes_or_no')
                                        <div class="flex flex-wrap gap-6 mt-2">
                                            <label class="inline-flex items-center text-sm">
                                                <input type="radio" name="{{ $questionId }}_yn_nested" value="yes"
                                                    class="form-radio text-primary">
                                                <span class="ml-2">Yes</span>
                                            </label>
                                            <label class="inline-flex items-center text-sm">
                                                <input type="radio" name="{{ $questionId }}_yn_nested" value="no"
                                                    class="form-radio text-primary">
                                                <span class="ml-2">No</span>
                                            </label>
                                        </div>
                                    @endif
                                </div>
                            @endif

                            {{-- Field tambahan jika jawab No --}}
                            @if (!empty($question['question_additional_no']))
                                <div x-show="answer === 'no'" class="mt-3 space-y-2">
                                    <label class="text-sm text-gray-700 font-medium">
                                        {{ $question['question_additional_no'] }}
                                    </label>

                                    @if ($question['question_additional_type_no'] === 'simple_text')
                                        <input type="text"
                                            class="w-full mt-1 px-3 py-2 border rounded-md bg-gray-50 text-sm">
                                    @elseif ($question['question_additional_type_no'] === 'format_date')
                                        <input type="date"
                                            class="w-full mt-1 px-3 py-2 border rounded-md bg-gray-50 text-sm">
                                    @elseif ($question['question_additional_type_no'] === 'yes_or_no')
                                        <div class="flex flex-wrap gap-6 mt-2">
                                            <label class="inline-flex items-center text-sm">
                                                <input type="radio" name="{{ $questionId }}_no_yn_nested" value="yes"
                                                    class="form-radio text-primary">
                                                <span class="ml-2">Yes</span>
                                            </label>
                                            <label class="inline-flex items-center text-sm">
                                                <input type="radio" name="{{ $questionId }}_no_yn_nested" value="no"
                                                    class="form-radio text-primary">
                                                <span class="ml-2">No</span>
                                            </label>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @break

                    @case(6)
                        {{-- Question type with child question --}}
                        <input type="text" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-gray-50"
                            placeholder="{{ $question['question_additional_type_with_child_question'] ?? 'Pertanyaan tambahan' }}">

                        @if (!empty($question['question_additional_type_with_child_question_options']))
                            @if ($question['question_additional_type_with_child_question_options'] === 'simple_text')
                                <input type="text" class="w-full mt-3 px-3 py-2 text-sm border rounded-md bg-gray-50"
                                    placeholder="Jawaban tambahan">
                            @elseif ($question['question_additional_type_with_child_question_options'] === 'format_date')
                                <input type="date" class="w-full mt-3 px-3 py-2 text-sm border rounded-md bg-gray-50">
                            @elseif ($question['question_additional_type_with_child_question_options'] === 'yes_or_no')
                                <div class="flex gap-6 mt-3">
                                    <label class="inline-flex items-center text-sm">
                                        <input type="radio" class="form-radio text-primary">
                                        <span class="ml-2">Ya</span>
                                    </label>
                                    <label class="inline-flex items-center text-sm">
                                        <input type="radio" class="form-radio text-primary">
                                        <span class="ml-2">Tidak</span>
                                    </label>
                                </div>
                            @endif
                        @endif
                    @break

                    @case(7)
                        @php
                            // opsi pemicu tampilnya nested: 'yes' atau 'no' (default: 'yes')
                            $showOn = strtolower($question['show_on'] ?? 'yes');
                        @endphp

                        {{-- Wrapper Alpine untuk interaksi tanpa preselect --}}
                        <div x-data="{ showNested: null, trigger: '{{ $showOn }}' }" x-cloak>
                            {{-- Yes / No --}}
                            <div class="flex flex-wrap gap-6">
                                <label class="inline-flex items-center text-sm">
                                    <input type="radio" class="form-radio text-primary" name="nested_{{ $index }}"
                                        value="yes" x-model="showNested">
                                    <span class="ml-2">Ya</span>
                                </label>

                                <label class="inline-flex items-center text-sm">
                                    <input type="radio" class="form-radio text-primary" name="nested_{{ $index }}"
                                        value="no" x-model="showNested">
                                    <span class="ml-2">Tidak</span>
                                </label>
                            </div>

                            @php
                                // ————————————————————————————————————————
                                // Ambil nested questionnaire dengan aman (kode QTC-xxxxx ATAU pk id)
                                // ————————————————————————————————————————
                                $nestedQuestions = [];
                                $nestedId = $question['questionnaire_id'] ?? null;

                                if (!empty($nestedId)) {
                                    /** @var \App\Models\Questionnaire|null $nested */
                                    $nested = \App\Models\Questionnaire::query()
                                        ->when(
                                            preg_match('/^\d+$/', (string) $nestedId),
                                            fn($q) => $q->where('id', $nestedId),
                                            fn($q) => $q->where('questionnaire_id', $nestedId),
                                        )
                                        ->first();

                                    if ($nested) {
                                        $raw = $nested->questionnaire_json ?? null;

                                        if (is_array($raw)) {
                                            $nestedQuestions = $raw;
                                        } elseif (is_string($raw)) {
                                            $decoded = json_decode($raw, true);
                                            $nestedQuestions = is_array($decoded) ? $decoded : [];
                                        }
                                    }
                                }
                            @endphp

                            {{-- Info "nested kosong" hanya muncul ketika pilihan yang memicu dipilih --}}
                            @if (!empty($nestedId) && empty($nestedQuestions))
                                <div class="mt-4 text-xs text-red-500" x-show="showNested === trigger">
                                    Nested questionnaire (ID: {{ $nestedId }}) tidak ditemukan atau belum memiliki
                                    pertanyaan.
                                </div>
                            @endif

                            {{-- Nested questions hanya muncul jika user memilih opsi pemicu --}}
                            @if (!empty($nestedQuestions))
                                <div class="mt-6 p-4 border rounded-md bg-gray-50 dark:bg-gray-900"
                                    x-show="showNested === trigger">
                                    <h4 class="text-sm font-semibold text-gray-700 dark:text-white mb-2">
                                        Pertanyaan Tambahan (Nested Questionnaire ID: {{ $nestedId }})
                                    </h4>

                                    @foreach ($nestedQuestions as $nestedIndex => $nestedQ)
                                        @php
                                            $nestedDesc = $nestedQ['question_desc'] ?? '-';
                                            $nestedType = (int) ($nestedQ['question_type'] ?? 0);
                                        @endphp

                                        <div class="mt-4 space-y-2">
                                            <p class="text-sm text-black dark:text-white">
                                                {{ $nestedIndex + 1 }}. {{ $nestedDesc }}
                                            </p>

                                            @switch($nestedType)
                                                @case(1)
                                                    {{-- 1. Simple Text --}}
                                                    <input type="text"
                                                        class="w-full px-3 py-2 text-sm border rounded-md bg-gray-50"
                                                        placeholder="Teks jawaban">
                                                @break

                                                @case(2)
                                                    {{-- 2. Format Date --}}
                                                    <input type="date"
                                                        class="w-full px-3 py-2 text-sm border rounded-md bg-gray-50">
                                                @break

                                                @case(3)
                                                    {{-- 3. Single Choice --}}
                                                    <div class="flex flex-wrap gap-4 mt-2">
                                                        @foreach ($nestedQ['single_choice_options'] ?? [] as $option)
                                                            <label
                                                                class="inline-flex items-center text-sm text-gray-700 leading-tight">
                                                                <input type="radio" class="form-radio text-primary"
                                                                    name="nested_single_{{ $index }}_{{ $nestedIndex }}">
                                                                <span class="ml-2">{{ $option['option_text'] ?? '-' }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                @break

                                                @case(4)
                                                    {{-- 4. Multiple Choice --}}
                                                    <div class="flex flex-col gap-2 mt-2">
                                                        @foreach ($nestedQ['multiple_choice_options'] ?? [] as $option)
                                                            <label
                                                                class="inline-flex items-center text-sm text-gray-700 leading-tight">
                                                                <input type="checkbox" class="form-checkbox text-primary mr-2">
                                                                <span>{{ $option['option_text'] ?? '-' }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                @break

                                                @case(5)
                                                    {{-- 5. Yes/No with additional question (punya cabang YA/NO) --}}
                                                    @php
                                                        $qid = 'nq_' . $index . '_' . $nestedIndex;
                                                        $ans = $nestedQ['answer'] ?? null;
                                                    @endphp

                                                    <div x-data="{ a: '{{ $ans }}' }" class="space-y-3">
                                                        <div class="flex flex-wrap gap-6 mt-1">
                                                            <label class="inline-flex items-center text-sm">
                                                                <input type="radio" name="{{ $qid }}_yn" value="yes"
                                                                    class="form-radio text-primary" x-model="a">
                                                                <span class="ml-2">Yes</span>
                                                            </label>
                                                            <label class="inline-flex items-center text-sm">
                                                                <input type="radio" name="{{ $qid }}_yn" value="no"
                                                                    class="form-radio text-primary" x-model="a">
                                                                <span class="ml-2">No</span>
                                                            </label>
                                                        </div>

                                                        {{-- Cabang YES --}}
                                                        @if (!empty($nestedQ['question_additional']))
                                                            <div x-show="a === 'yes'" class="space-y-2">
                                                                <label class="text-sm text-gray-700 font-medium">
                                                                    {{ $nestedQ['question_additional'] }}
                                                                </label>

                                                                @if (($nestedQ['question_additional_type'] ?? '') === 'simple_text')
                                                                    <input type="text"
                                                                        class="w-full px-3 py-2 border rounded-md bg-gray-50 text-sm">
                                                                @elseif (($nestedQ['question_additional_type'] ?? '') === 'format_date')
                                                                    <input type="date"
                                                                        class="w-full px-3 py-2 border rounded-md bg-gray-50 text-sm">
                                                                @elseif (($nestedQ['question_additional_type'] ?? '') === 'yes_or_no')
                                                                    <div class="flex flex-wrap gap-6">
                                                                        <label class="inline-flex items-center text-sm">
                                                                            <input type="radio" name="{{ $qid }}_yn_sub"
                                                                                value="yes" class="form-radio text-primary">
                                                                            <span class="ml-2">Yes</span>
                                                                        </label>
                                                                        <label class="inline-flex items-center text-sm">
                                                                            <input type="radio" name="{{ $qid }}_yn_sub"
                                                                                value="no" class="form-radio text-primary">
                                                                            <span class="ml-2">No</span>
                                                                        </label>
                                                                    </div>
                                                                @endif
                                                            </div>
                                                        @endif

                                                        {{-- Cabang NO --}}
                                                        @if (!empty($nestedQ['question_additional_no']))
                                                            <div x-show="a === 'no'" class="space-y-2">
                                                                <label class="text-sm text-gray-700 font-medium">
                                                                    {{ $nestedQ['question_additional_no'] }}
                                                                </label>

                                                                @if (($nestedQ['question_additional_type_no'] ?? '') === 'simple_text')
                                                                    <input type="text"
                                                                        class="w-full px-3 py-2 border rounded-md bg-gray-50 text-sm">
                                                                @elseif (($nestedQ['question_additional_type_no'] ?? '') === 'format_date')
                                                                    <input type="date"
                                                                        class="w-full px-3 py-2 border rounded-md bg-gray-50 text-sm">
                                                                @elseif (($nestedQ['question_additional_type_no'] ?? '') === 'yes_or_no')
                                                                    <div class="flex flex-wrap gap-6">
                                                                        <label class="inline-flex items-center text-sm">
                                                                            <input type="radio"
                                                                                name="{{ $qid }}_no_yn_sub" value="yes"
                                                                                class="form-radio text-primary">
                                                                            <span class="ml-2">Yes</span>
                                                                        </label>
                                                                        <label class="inline-flex items-center text-sm">
                                                                            <input type="radio"
                                                                                name="{{ $qid }}_no_yn_sub" value="no"
                                                                                class="form-radio text-primary">
                                                                            <span class="ml-2">No</span>
                                                                        </label>
                                                                    </div>
                                                                @endif
                                                            </div>
                                                        @endif
                                                    </div>
                                                @break

                                                @case(6)
                                                    {{-- 6. Question with child question --}}
                                                    <input type="text"
                                                        class="w-full px-3 py-2 text-sm border rounded-md bg-gray-50"
                                                        placeholder="{{ $nestedQ['question_additional_type_with_child_question'] ?? 'Pertanyaan tambahan' }}">

                                                    @if (!empty($nestedQ['question_additional_type_with_child_question_options']))
                                                        @php $opt = $nestedQ['question_additional_type_with_child_question_options']; @endphp
                                                        @if ($opt === 'simple_text')
                                                            <input type="text"
                                                                class="w-full mt-3 px-3 py-2 text-sm border rounded-md bg-gray-50"
                                                                placeholder="Jawaban tambahan">
                                                        @elseif ($opt === 'format_date')
                                                            <input type="date"
                                                                class="w-full mt-3 px-3 py-2 text-sm border rounded-md bg-gray-50">
                                                        @elseif ($opt === 'yes_or_no')
                                                            <div class="flex gap-6 mt-3">
                                                                <label class="inline-flex items-center text-sm">
                                                                    <input type="radio" class="form-radio text-primary">
                                                                    <span class="ml-2">Ya</span>
                                                                </label>
                                                                <label class="inline-flex items-center text-sm">
                                                                    <input type="radio" class="form-radio text-primary">
                                                                    <span class="ml-2">Tidak</span>
                                                                </label>
                                                            </div>
                                                        @endif
                                                    @endif
                                                @break

                                                @case(7)
                                                    {{-- 7. Yes/No with nested questionnaire (nested di dalam nested) --}}
                                                    @php
                                                        $showOn2 = strtolower($nestedQ['show_on'] ?? 'yes');
                                                        $nestedId2 = $nestedQ['questionnaire_id'] ?? null;
                                                        $nestedQuestions2 = [];

                                                        if (!empty($nestedId2)) {
                                                            $nested2 = \App\Models\Questionnaire::query()
                                                                ->when(
                                                                    preg_match('/^\d+$/', (string) $nestedId2),
                                                                    fn($q) => $q->where('id', $nestedId2),
                                                                    fn($q) => $q->where('questionnaire_id', $nestedId2),
                                                                )
                                                                ->first();

                                                            if ($nested2) {
                                                                $raw2 = $nested2->questionnaire_json ?? null;
                                                                $nestedQuestions2 = is_array($raw2)
                                                                    ? $raw2
                                                                    : (is_string($raw2)
                                                                        ? (json_decode($raw2, true) ?:
                                                                        [])
                                                                        : []);
                                                            }
                                                        }
                                                    @endphp

                                                    <div x-data="{ s: null, trigger: '{{ $showOn2 }}' }" x-cloak class="space-y-2">
                                                        <div class="flex flex-wrap gap-6">
                                                            <label class="inline-flex items-center text-sm">
                                                                <input type="radio" class="form-radio text-primary"
                                                                    name="nested2_{{ $index }}_{{ $nestedIndex }}"
                                                                    value="yes" x-model="s">
                                                                <span class="ml-2">Ya</span>
                                                            </label>
                                                            <label class="inline-flex items-center text-sm">
                                                                <input type="radio" class="form-radio text-primary"
                                                                    name="nested2_{{ $index }}_{{ $nestedIndex }}"
                                                                    value="no" x-model="s">
                                                                <span class="ml-2">Tidak</span>
                                                            </label>
                                                        </div>

                                                        @if (!empty($nestedId2) && empty($nestedQuestions2))
                                                            <p class="text-xs text-red-500" x-show="s === trigger">Nested
                                                                questionnaire (ID: {{ $nestedId2 }}) kosong/tidak ditemukan.</p>
                                                        @endif

                                                        @if (!empty($nestedQuestions2))
                                                            <div class="p-3 border rounded-md bg-gray-50" x-show="s === trigger">
                                                                <p class="text-xs font-semibold text-gray-700 mb-2">
                                                                    Nested level-2 (ID: {{ $nestedId2 }})
                                                                </p>

                                                                @foreach ($nestedQuestions2 as $n2i => $n2q)
                                                                    @php
                                                                        $n2desc = $n2q['question_desc'] ?? '-';
                                                                        $n2type = (int) ($n2q['question_type'] ?? 0);
                                                                    @endphp

                                                                    <div class="mt-3 space-y-2">
                                                                        <p class="text-sm">{{ $n2i + 1 }}. {{ $n2desc }}
                                                                        </p>

                                                                        {{-- Untuk ringkasnya, kita render tipe dasar 1–4 di level-2 --}}
                                                                        @if ($n2type === 1)
                                                                            <input type="text"
                                                                                class="w-full px-3 py-2 text-sm border rounded-md bg-white"
                                                                                placeholder="Teks jawaban">
                                                                        @elseif ($n2type === 2)
                                                                            <input type="date"
                                                                                class="w-full px-3 py-2 text-sm border rounded-md bg-white">
                                                                        @elseif ($n2type === 3)
                                                                            <div class="flex flex-wrap gap-4">
                                                                                @foreach ($n2q['single_choice_options'] ?? [] as $opt)
                                                                                    <label class="inline-flex items-center text-sm">
                                                                                        <input type="radio"
                                                                                            class="form-radio text-primary"
                                                                                            name="n2_single_{{ $index }}_{{ $nestedIndex }}_{{ $n2i }}">
                                                                                        <span
                                                                                            class="ml-2">{{ $opt['option_text'] ?? '-' }}</span>
                                                                                    </label>
                                                                                @endforeach
                                                                            </div>
                                                                        @elseif ($n2type === 4)
                                                                            <div class="flex flex-col gap-2">
                                                                                @foreach ($n2q['multiple_choice_options'] ?? [] as $opt)
                                                                                    <label class="inline-flex items-center text-sm">
                                                                                        <input type="checkbox"
                                                                                            class="form-checkbox text-primary mr-2">
                                                                                        <span>{{ $opt['option_text'] ?? '-' }}</span>
                                                                                    </label>
                                                                                @endforeach
                                                                            </div>
                                                                        @else
                                                                            <p class="text-xs text-orange-600">Tipe nested level-2
                                                                                belum didukung di preview.</p>
                                                                        @endif
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                    </div>
                                                @break

                                                @case(8)
                                                    {{-- 8. KTP Upload (atau upload file umum) --}}
                                                    <input type="file"
                                                        class="block w-full text-sm text-gray-700 file:mr-4 file:py-2 file:px-3 file:rounded-md file:border file:bg-gray-100"
                                                        accept="image/*,application/pdf">
                                                    <p class="text-xs text-gray-500">Unggah foto/scan KTP (atau PDF).</p>
                                                @break

                                                @default
                                                    <p class="text-xs text-red-500">Jenis pertanyaan nested tidak dikenali.</p>
                                            @endswitch

                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @break

                    @default
                        <p class="text-sm text-red-500">Jenis pertanyaan tidak dikenali.</p>
                @endswitch
            </div>
        @endforeach
    @else
        <p class="text-sm text-red-600">Data kuisioner tidak tersedia atau tidak valid.</p>
    @endif
</div>
