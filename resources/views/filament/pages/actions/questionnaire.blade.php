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
                        {{-- Yes or No question with nested questionnaire --}}
                        <div class="flex flex-wrap gap-6">
                            <label class="inline-flex items-center text-sm">
                                <input type="radio" name="nested_{{ $index }}" class="form-radio text-primary">
                                <span class="ml-2">Ya</span>
                            </label>
                            <label class="inline-flex items-center text-sm">
                                <input type="radio" name="nested_{{ $index }}" class="form-radio text-primary">
                                <span class="ml-2">Tidak</span>
                            </label>
                        </div>

                        @if (!empty($question['questionnaire_id']))
                            @php
                                $nested = \App\Models\Questionnaire::find($question['questionnaire_id']);
                                $nestedQuestions = is_string($nested->questionnaire_json)
                                    ? json_decode($nested->questionnaire_json, true)
                                    : $nested->questionnaire_json;
                            @endphp

                            @if (!empty($nestedQuestions))
                                <div class="mt-6 p-4 border rounded-md bg-gray-50 dark:bg-gray-900">
                                    <h4 class="text-sm font-semibold text-gray-700 dark:text-white mb-2">
                                        Pertanyaan Tambahan (Nested Questionnaire ID: {{ $question['questionnaire_id'] }})
                                    </h4>

                                    @foreach ($nestedQuestions as $nestedIndex => $nestedQ)
                                        <div class="mt-4 space-y-2">
                                            <p class="text-sm text-black dark:text-white">
                                                {{ $nestedIndex + 1 }}. {{ $nestedQ['question_desc'] ?? '-' }}
                                            </p>

                                            @switch($nestedQ['question_type'])
                                                @case(1)
                                                    <input type="text"
                                                        class="w-full px-3 py-2 text-sm border rounded-md bg-gray-50">
                                                @break

                                                @case(2)
                                                    <input type="date"
                                                        class="w-full px-3 py-2 text-sm border rounded-md bg-gray-50">
                                                @break

                                                @case(3)
                                                    <div class="flex flex-wrap gap-4 mt-2">
                                                        @foreach ($nestedQ['single_choice_options'] ?? [] as $option)
                                                            <label
                                                                class="inline-flex items-center text-sm text-gray-700 leading-tight">
                                                                <input type="radio" class="form-radio text-primary"
                                                                    name="nested_single_{{ $nestedIndex }}">
                                                                <span class="ml-2">{{ $option['option_text'] ?? '-' }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                @break

                                                @case(4)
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

                                                @default
                                                    <p class="text-xs text-red-500">Jenis pertanyaan nested tidak dikenali.</p>
                                            @endswitch
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        @endif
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
