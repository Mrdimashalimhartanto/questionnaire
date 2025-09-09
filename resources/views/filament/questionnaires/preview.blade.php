@php
    // Safety
    $questions = is_array($questions ?? null) ? $questions : [];
@endphp

<div class="p-6">
    <div class="mb-6">
        <h2 class="text-2xl font-bold">Preview Questionnaire</h2>
        <p class="text-sm text-gray-500">Periksa tampilan sebelum menyimpan template.</p>
    </div>

    <div class="bg-white dark:bg-gray-900 border rounded-xl">
        <div class="p-6 border-b">
            <h3 class="text-2xl font-semibold">{{ $questionnaire_name ?: 'Untitled Questionnaire' }}</h3>
            @if (!empty($questionnaire_description))
                <p class="text-sm text-gray-500">{{ $questionnaire_description }}</p>
            @endif
        </div>

        <div class="p-6 space-y-6">
            @forelse ($questions as $index => $question)
                <div class="space-y-3">
                    <p class="font-medium text-lg">{{ $index + 1 }}.
                        {{ $question['question_desc'] ?? ($question['question'] ?? '-') }}</p>

                    @php
                        $type = (int) ($question['question_type'] ?? 0);
                    @endphp

                    {{-- ====== RENDERER TYPE 1–8 (ringkas, sama seperti yg sudah kita pakai) ====== --}}
                    @switch($type)
                        @case(1)
                            {{-- Simple Text --}}
                            <input type="text" class="w-full px-3 py-2 text-sm border rounded-md bg-gray-50"
                                placeholder="Jawaban singkat...">
                        @break

                        @case(2)
                            {{-- Format Date --}}
                            <input type="date" class="w-full px-3 py-2 text-sm border rounded-md bg-gray-50">
                        @break

                        @case(3)
                            {{-- Single Choice --}}
                            <div class="flex flex-wrap gap-4">
                                @foreach ($question['single_choice_options'] ?? [] as $opt)
                                    <label class="inline-flex items-center text-sm text-gray-700">
                                        <input type="radio" class="form-radio text-primary" name="single_{{ $index }}">
                                        <span class="ml-2">{{ $opt['option_text'] ?? '-' }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @break

                        @case(4)
                            {{-- Multiple Choice --}}
                            <div class="flex flex-col gap-2">
                                @foreach ($question['multiple_choice_options'] ?? [] as $opt)
                                    <label class="inline-flex items-center text-sm text-gray-700">
                                        <input type="checkbox" class="form-checkbox text-primary mr-2">
                                        <span>{{ $opt['option_text'] ?? '-' }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @break

                        @case(5)
                            {{-- Yes/No with additional question (two branches) --}}
                            @php $qid = 'q_yn_'.$index; @endphp
                            <div x-data="{ a: null }" x-cloak class="space-y-3">
                                <div class="flex gap-6">
                                    <label class="inline-flex items-center text-sm">
                                        <input type="radio" name="{{ $qid }}" value="yes"
                                            class="form-radio text-primary" x-model="a">
                                        <span class="ml-2">Yes</span>
                                    </label>
                                    <label class="inline-flex items-center text-sm">
                                        <input type="radio" name="{{ $qid }}" value="no"
                                            class="form-radio text-primary" x-model="a">
                                        <span class="ml-2">No</span>
                                    </label>
                                </div>

                                @if (!empty($question['question_additional']))
                                    <div x-show="a === 'yes'" class="space-y-2">
                                        <label class="text-sm font-medium">{{ $question['question_additional'] }}</label>
                                        @if (($question['question_additional_type'] ?? '') === 'simple_text')
                                            <input type="text" class="w-full px-3 py-2 border rounded-md bg-gray-50 text-sm">
                                        @elseif (($question['question_additional_type'] ?? '') === 'format_date')
                                            <input type="date" class="w-full px-3 py-2 border rounded-md bg-gray-50 text-sm">
                                        @elseif (($question['question_additional_type'] ?? '') === 'yes_or_no')
                                            <div class="flex gap-6">
                                                <label class="inline-flex items-center text-sm"><input type="radio"
                                                        class="form-radio text-primary"><span class="ml-2">Yes</span></label>
                                                <label class="inline-flex items-center text-sm"><input type="radio"
                                                        class="form-radio text-primary"><span class="ml-2">No</span></label>
                                            </div>
                                        @endif
                                    </div>
                                @endif

                                @if (!empty($question['question_additional_no']))
                                    <div x-show="a === 'no'" class="space-y-2">
                                        <label class="text-sm font-medium">{{ $question['question_additional_no'] }}</label>
                                        @if (($question['question_additional_type_no'] ?? '') === 'simple_text')
                                            <input type="text" class="w-full px-3 py-2 border rounded-md bg-gray-50 text-sm">
                                        @elseif (($question['question_additional_type_no'] ?? '') === 'format_date')
                                            <input type="date" class="w-full px-3 py-2 border rounded-md bg-gray-50 text-sm">
                                        @elseif (($question['question_additional_type_no'] ?? '') === 'yes_or_no')
                                            <div class="flex gap-6">
                                                <label class="inline-flex items-center text-sm"><input type="radio"
                                                        class="form-radio text-primary"><span class="ml-2">Yes</span></label>
                                                <label class="inline-flex items-center text-sm"><input type="radio"
                                                        class="form-radio text-primary"><span class="ml-2">No</span></label>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @break

                        @case(6)
                            {{-- Question with child question --}}
                            <input type="text" class="w-full px-3 py-2 text-sm border rounded-md bg-gray-50"
                                placeholder="{{ $question['question_additional_type_with_child_question'] ?? 'Pertanyaan tambahan' }}">
                            @if (!empty($question['question_additional_type_with_child_question_options']))
                                @php $opt = $question['question_additional_type_with_child_question_options']; @endphp
                                @if ($opt === 'simple_text')
                                    <input type="text" class="w-full mt-3 px-3 py-2 text-sm border rounded-md bg-gray-50"
                                        placeholder="Jawaban tambahan">
                                @elseif ($opt === 'format_date')
                                    <input type="date" class="w-full mt-3 px-3 py-2 text-sm border rounded-md bg-gray-50">
                                @elseif ($opt === 'yes_or_no')
                                    <div class="flex gap-6 mt-3">
                                        <label class="inline-flex items-center text-sm"><input type="radio"
                                                class="form-radio text-primary"><span class="ml-2">Ya</span></label>
                                        <label class="inline-flex items-center text-sm"><input type="radio"
                                                class="form-radio text-primary"><span class="ml-2">Tidak</span></label>
                                    </div>
                                @endif
                            @endif
                        @break

                        @case(7)
                            {{-- Yes/No with nested questionnaire (pakai renderer nested yang sudah kita buat) --}}
                            @php $showOn = strtolower($question['show_on'] ?? 'yes'); @endphp
                            <div x-data="{ s: null, trigger: '{{ $showOn }}' }" x-cloak class="space-y-3">
                                <div class="flex gap-6">
                                    <label class="inline-flex items-center text-sm"><input type="radio"
                                            class="form-radio text-primary" name="nested_{{ $index }}" value="yes"
                                            x-model="s"><span class="ml-2">Ya</span></label>
                                    <label class="inline-flex items-center text-sm"><input type="radio"
                                            class="form-radio text-primary" name="nested_{{ $index }}" value="no"
                                            x-model="s"><span class="ml-2">Tidak</span></label>
                                </div>

                                @php
                                    $nestedId = $question['questionnaire_id'] ?? null;
                                    $nestedQuestions = [];
                                    if (!empty($nestedId)) {
                                        $nested = \App\Models\Questionnaire::query()
                                            ->when(
                                                preg_match('/^\d+$/', (string) $nestedId),
                                                fn($q) => $q->where('id', $nestedId),
                                                fn($q) => $q->where('questionnaire_id', $nestedId),
                                            )
                                            ->first();
                                        if ($nested) {
                                            $raw = $nested->questionnaire_json ?? null;
                                            $nestedQuestions = is_array($raw)
                                                ? $raw
                                                : (is_string($raw)
                                                    ? (json_decode($raw, true) ?:
                                                    [])
                                                    : []);
                                        }
                                    }
                                @endphp

                                @if (!empty($nestedId) && empty($nestedQuestions))
                                    <p class="text-xs text-red-500" x-show="s === trigger">Nested questionnaire (ID:
                                        {{ $nestedId }}) kosong / tidak ditemukan.</p>
                                @endif

                                @if (!empty($nestedQuestions))
                                    <div class="p-4 border rounded-md bg-gray-50" x-show="s === trigger">
                                        <h4 class="text-sm font-semibold mb-2">Pertanyaan Tambahan (Nested Questionnaire ID:
                                            {{ $nestedId }})</h4>

                                        {{-- Copy renderer nested type 1–8 yang sudah kamu pakai sebelumnya --}}
                                        @foreach ($nestedQuestions as $nestedIndex => $nestedQ)
                                            @php
                                                $nestedDesc = $nestedQ['question_desc'] ?? '-';
                                                $nestedType = (int) ($nestedQ['question_type'] ?? 0);
                                            @endphp

                                            <div class="mt-4 space-y-2">
                                                <p class="text-sm">{{ $nestedIndex + 1 }}. {{ $nestedDesc }}</p>

                                                {{-- Panggil partial kecil untuk nested --}}
                                                @include('filament.questionnaires.partials.nested-switch', [
                                                    'index' => $index,
                                                    'nestedIndex' => $nestedIndex,
                                                    'nestedQ' => $nestedQ,
                                                ])
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @break

                        @case(8)
                            {{-- KTP Upload / File Upload --}}
                            <input type="file"
                                class="block w-full text-sm text-gray-700 file:mr-4 file:py-2 file:px-3 file:rounded-md file:border file:bg-gray-100"
                                accept="image/*,application/pdf">
                            <p class="text-xs text-gray-500">Unggah foto/scan KTP (atau PDF).</p>
                        @break

                        @default
                            <p class="text-sm text-red-500">Jenis pertanyaan tidak dikenali.</p>
                    @endswitch
                </div>
                @empty
                    <p class="text-sm text-gray-500">Belum ada pertanyaan.</p>
                @endforelse
            </div>
        </div>
    </div>
