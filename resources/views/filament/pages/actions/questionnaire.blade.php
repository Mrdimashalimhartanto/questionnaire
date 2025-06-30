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
                        <input type="text"
                            class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-gray-50 focus:outline-none"
                            placeholder="Jawaban singkat...">
                    @break

                    @case(2)
                        {{-- Format Date --}}
                        <input type="date"
                            class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-gray-50 focus:outline-none">
                    @break

                    @case(3)
                        {{-- Single Choice --}}
                        <div class="flex flex-wrap gap-4 mt-2">
                            @foreach ($question['single_choice_options'] ?? [] as $option)
                                <label class="inline-flex items-center text-sm text-gray-700 leading-tight">
                                    <input type="radio" class="form-radio text-primary"
                                        name="single_choice_{{ $index }}">
                                    <span class="ml-1.5">{{ $option['option_text'] ?? '-' }}</span>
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
                        <div class="flex flex-wrap gap-6">
                            <label class="inline-flex items-center text-sm">
                                <input type="radio" class="form-radio text-primary">
                                <span class="ml-2">Ya</span>
                            </label>
                            <label class="inline-flex items-center text-sm">
                                <input type="radio" class="form-radio text-primary">
                                <span class="ml-2">Tidak</span>
                            </label>
                        </div>

                        @if (isset($question['question_additional']))
                            <input type="text"
                                class="w-full mt-3 px-3 py-2 text-sm border border-gray-300 rounded-md bg-gray-50"
                                value="{{ $question['question_additional'] }}">
                        @endif
                    @break

                    @case(6)
                        {{-- Question with child --}}
                        <input type="text" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-gray-50"
                            placeholder="Pertanyaan tambahan...">

                        @if (isset($question['question_additional_type_with_child_question_options']))
                            <select class="w-full mt-3 px-3 py-2 text-sm border border-gray-300 rounded-md bg-gray-50">
                                <option>{{ $question['question_additional_type_with_child_question_options'] }}</option>
                            </select>
                        @endif
                    @break

                    @case(7)
                        {{-- Yes or No with nested --}}
                        <div class="flex flex-wrap gap-6">
                            <label class="inline-flex items-center text-sm">
                                <input type="radio" class="form-radio text-primary">
                                <span class="ml-2">Ya</span>
                            </label>
                            <label class="inline-flex items-center text-sm">
                                <input type="radio" class="form-radio text-primary">
                                <span class="ml-2">Tidak</span>
                            </label>
                        </div>

                        @if (!empty($question['questionnaire_id']))
                            <p class="text-sm text-gray-500 italic mt-2">
                                Menampilkan nested questionnaire dengan ID:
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
