<div class="p-4 md:p-5 space-y-4 shadow-md rounded-lg">
    <!-- Menampilkan Nama Kuisioner -->
    <h1 class="text-lg font-semibold text-gray-900 dark:text-white italic">
        {{ $record->questionnaire_name ?? 'Tidak tersedia' }}
    </h1>

    <!-- Menampilkan Deskripsi Kuisioner -->
    <p class="text-base leading-relaxed text-gray-500 dark:text-gray-400 italic">
        {{ $record->questionnaire_description ?? 'Tidak tersedia' }}
    </p>

    <!-- Tampilkan Kuisioner -->
    @php
        $questions = is_string($record->questionnaire_json)
            ? json_decode($record->questionnaire_json, true)
            : $record->questionnaire_json;

        $questions = is_string($questions)
            ? json_decode($questions, true)
            : $questions;
    @endphp

    @if(is_array($questions))
        @foreach ($questions as $index => $question)
            <div class="mb-4 p-4 border rounded-md shadow-sm bg-gray-50">
                <!-- Pertanyaan -->
                <label class="block text-gray-700 font-semibold dark:text-white">
                    {{ $index + 1 }}. {{ $question['question_desc'] ?? 'Pertanyaan tidak tersedia' }}
                </label>

                <!-- Tipe pertanyaan -->
                @if (!empty($question['question_type']))
                    @if ($question['question_type'] == "1")
                        <!-- Teks Biasa -->
                        <div class="mt-2 text-sm italic text-gray-600">
                            [Jawaban teks akan ditampilkan di sini]
                        </div>

                    @elseif ($question['question_type'] == "2")
                        <!-- Format Tanggal -->
                        <div class="mt-2 text-sm italic text-gray-600">
                            [Tanggal akan ditampilkan di sini]
                        </div>

                    @elseif ($question['question_type'] == "3" && !empty($question['single_choice_options']))
                        <!-- Pilihan Tunggal -->
                        <div class="mt-2">
                            @foreach ($question['single_choice_options'] as $option)
                                <div class="flex items-center gap-2 mt-1">
                                    <input type="radio" disabled class="text-blue-500">
                                    <span>{{ $option['option_text'] ?? 'Pilihan' }}</span>
                                </div>
                            @endforeach
                        </div>

                    @elseif ($question['question_type'] == "4" && !empty($question['multiple_choice_options']))
                        <!-- Pilihan Ganda -->
                        <div class="mt-2">
                            @foreach ($question['multiple_choice_options'] as $option)
                                <div class="flex items-center gap-2 mt-1">
                                    <input type="checkbox" disabled class="text-blue-500">
                                    <span>{{ $option['option_text'] ?? 'Pilihan' }}</span>
                                </div>
                            @endforeach
                        </div>

                    @elseif ($question['question_type'] == "5")
                        <!-- Ya / Tidak -->
                        <div class="mt-2 flex gap-4">
                            <div class="flex items-center gap-2">
                                <input type="radio" disabled class="text-blue-500">
                                <span>Ya</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <input type="radio" disabled class="text-blue-500">
                                <span>Tidak</span>
                            </div>
                        </div>

                        <!-- Pertanyaan tambahan -->
                        @if (!empty($question['question_additional']))
                            <div class="mt-2 text-sm italic text-gray-600">
                                Tambahan (Ya): {{ $question['question_additional'] }}
                            </div>
                        @endif

                        @if (!empty($question['question_additional_no']))
                            <div class="mt-1 text-sm italic text-gray-600">
                                Tambahan (Tidak): {{ $question['question_additional_no'] }}
                            </div>
                        @endif
                    @endif
                @endif
            </div>
        @endforeach
    @else
        <p class="text-sm text-red-600">Data kuisioner tidak tersedia atau tidak valid.</p>
    @endif
</div>