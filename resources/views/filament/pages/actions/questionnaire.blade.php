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
                        {{-- Yes or No with other question --}}
                        @php
                            $questionId = 'question_' . $index;
                        @endphp

                        <div class="flex flex-wrap gap-6">
                            <label class="inline-flex items-center text-sm">
                                <input type="radio" name="{{ $questionId }}_yn" value="yes"
                                    class="form-radio text-primary"
                                    onchange="toggleAdditionalFields('{{ $questionId }}', 'yes')">
                                <span class="ml-2">Ya</span>
                            </label>
                            <label class="inline-flex items-center text-sm">
                                <input type="radio" name="{{ $questionId }}_yn" value="no"
                                    class="form-radio text-primary"
                                    onchange="toggleAdditionalFields('{{ $questionId }}', 'no')">
                                <span class="ml-2">Tidak</span>
                            </label>
                        </div>

                        {{-- Field tambahan jika jawab Ya --}}
                        @if (!empty($question['question_additional']))
                            <div id="{{ $questionId }}_yes_field" class="mt-3 hidden">
                                <label class="text-sm text-gray-700 font-medium">
                                    {{ $question['question_additional'] }}
                                </label>
                                @if ($question['question_additional_type'] === 'simple_text')
                                    <input type="text" class="w-full mt-1 px-3 py-2 text-sm border rounded-md bg-gray-50">
                                @elseif ($question['question_additional_type'] === 'format_date')
                                    <input type="date" class="w-full mt-1 px-3 py-2 text-sm border rounded-md bg-gray-50">
                                @endif
                            </div>
                        @endif

                        {{-- Field tambahan jika jawab Tidak --}}
                        @if (!empty($question['question_additional_no']))
                            <div id="{{ $questionId }}_no_field" class="mt-3 hidden">
                                <label class="text-sm text-gray-700 font-medium">
                                    {{ $question['question_additional_no'] }}
                                </label>
                                @if ($question['question_additional_type_no'] === 'simple_text')
                                    <input type="text" class="w-full mt-1 px-3 py-2 text-sm border rounded-md bg-gray-50">
                                @elseif ($question['question_additional_type_no'] === 'format_date')
                                    <input type="date" class="w-full mt-1 px-3 py-2 text-sm border rounded-md bg-gray-50">
                                @endif
                            </div>
                        @endif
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
                            <p class="text-sm text-gray-500 italic mt-2">
                                Akan memunculkan nested questionnaire dengan ID:
                                <strong>{{ $question['questionnaire_id'] }}</strong>
                            </p>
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
