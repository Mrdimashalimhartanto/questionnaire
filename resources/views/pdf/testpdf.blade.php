<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PDF Questionnaire</title>
    <link href="https://fonts.googleapis.com/css2?family=Arial:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Arial', sans-serif;
            font-size: 14px;
            color: #1F2937;
            background-color: white;
            margin: 0;
            padding: 0;
        }

        .hero {
            height: 13rem;
            background-size: cover;
            background-position: center;
            position: relative;
        }

        .hero-overlay {
            position: absolute;
            inset: 0;
            background-color: rgba(0, 0, 0, 0.4);
            display: flex;
            align-items: center;
            padding: 0 2.5rem;
            color: white;
        }

        .container {
            padding: 2rem 2.5rem 10rem 2.5rem;
        }

        .banner {
            position: relative;
            background-color: white;
            border-radius: 0.375rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .banner svg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
        }

        .banner-content {
            position: relative;
            z-index: 10;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            padding: 1.5rem;
            gap: 1rem;
            text-align: center;
        }

        .banner-content img {
            height: 2.25rem;
        }

        .divider {
            border: 2px solid #17576E;
            border-radius: 0.375rem;
            margin: 1rem 0;
        }

        .section-title {
            color: #0C8160;
            font-weight: bold;
            margin-bottom: 1rem;
        }

        .border-box {
            border: 1px solid #D1D5DB;
            border-radius: 0.375rem;
            padding: 0.5rem;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .checkbox-label input[type="checkbox"] {
            appearance: none;
            width: 1rem;
            height: 1rem;
            border: 1px solid #D1D5DB;
            border-radius: 0.25rem;
            position: relative;
            background-color: white;
        }

        .checkbox-label input[type="checkbox"]:checked::before {
            content: "\2713";
            position: absolute;
            top: -2px;
            left: 2px;
            font-size: 12px;
            color: white;
            background-color: #0C8160;
            padding: 0;
            width: 1rem;
            height: 1rem;
            text-align: center;
        }

        .radio-group {
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .nested {
            margin-left: 1.5rem;
            margin-top: 0.75rem;
        }

        footer {
            background: linear-gradient(to right, #17576E, #7CBDAD);
            color: white;
            font-size: 12px;
            font-family: 'Arial', sans-serif;
            padding: 2rem 2.5rem;
        }

        .footer-section {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 1.5rem;
        }

        .footer-links {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            font-weight: 500;
        }

        .footer-links li:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <div class="hero" style="background-image: url('{{ url('assets/images/meeting.jpg') }}')">
        <div class="hero-overlay">
            <div>
                <h1 style="font-size: 1.875rem; font-weight: bold;">Questionnaire</h1>
                <p style="margin-top: 0.5rem; max-width: 40rem;">
                    Selamat datang di Questionnaire Asuransi Ciputra Life! Temukan solusi perlindungan terbaik dengan
                    menjawab beberapa pertanyaan sederhana.
                </p>
            </div>
        </div>
    </div>
    <div class="container">
        @foreach ($answers as $index => $item)
            <div style="margin-bottom: 20px;">
                <div class="mb-5">
                    <p class="mb-2">
                        <strong>{{ $index + 1 }}.</strong> {{ $item['question'] ?? '-' }}
                    </p>

                    @php
                        $type = $item['type'] ?? null;
                        $answer = $item['answer'] ?? '';
                        $lowerAnswer = strtolower(is_string($answer) ? $answer : '');
                        $options = isset($item['options'])
                            ? (is_array($item['options'])
                                ? $item['options']
                                : explode(',', $item['options']))
                            : [];
                    @endphp

                    @switch($type)
                        @case('1')
                            <div class="w-full border border-gray-300 rounded-md p-2">
                                {{ $answer }}
                            </div>
                        @break

                        @case('2')
                            @php
                                try {
                                    $parsedDate = \Carbon\Carbon::parse($answer)->translatedFormat('d/m/Y');
                                } catch (\Exception $e) {
                                    $parsedDate = $answer;
                                }
                            @endphp
                            <div class="w-full border border-gray-300 rounded-md p-2">
                                {{ $parsedDate }}
                            </div>
                        @break

                        @case('3')
                            <div class="w-full border border-gray-300 rounded-md p-2">
                                {{ $answer }}
                            </div>
                        @break

                        @case('4')
                            @php
                                $options = [];

                                if (is_array($answer)) {
                                    $options = $answer;
                                } elseif (is_string($answer)) {
                                    $decoded = json_decode($answer, true);
                                    if (is_array($decoded) && isset($decoded[0]['option_text'])) {
                                        $options = $decoded;
                                    } else {
                                        $values = explode(',', $answer);
                                        $options = array_map(
                                            fn($val) => ['option_text' => trim($val), 'selected' => true],
                                            $values,
                                        );
                                    }
                                }
                            @endphp
                            <div class="space-y-1">
                                @forelse ($options as $opt)
                                    <label class="relative flex items-center gap-2">
                                        <input type="checkbox"
                                            class="custom-checkbox h-4 w-4 appearance-none border border-gray-300 rounded-sm checked:bg-[#0C8160] checked:border-[#0C8160] focus:ring-0 focus:outline-none disabled:opacity-100 disabled:cursor-default"
                                            {{ !empty($opt['selected']) ? 'checked' : '' }} disabled>
                                        <span class="text-gray-800">{{ $opt['option_text'] ?? '-' }}</span>
                                    </label>
                                @empty
                                    <p class="text-red-500">Tidak ada jawaban.</p>
                                @endforelse
                            </div>
                        @break

                        @case('5')
                            @php $lowerAnswer = strtolower($answer); @endphp
                            <div class="flex items-center gap-6">
                                <label><input type="radio" disabled {{ $lowerAnswer === 'yes' ? 'checked' : '' }}> Ya</label>
                                <label><input type="radio" disabled {{ $lowerAnswer === 'no' ? 'checked' : '' }}>
                                    Tidak</label>
                            </div>

                            @if ($lowerAnswer === 'yes')
                                <p class="mt-2"><strong>Pertanyaan Tambahan:</strong>
                                    {{ $item['question_additional'] ?? '-' }}</p>
                                <p><strong>Jawaban:</strong> {{ $item['answer_additional'] ?? '-' }}</p>
                            @else
                                <p class="mt-2"><strong>Pertanyaan Tambahan (No):</strong>
                                    {{ $item['question_additional_no'] ?? '-' }}</p>
                                <p><strong>Jawaban:</strong> {{ $item['answer_additional_no'] ?? '-' }}</p>
                            @endif
                        @break

                        @case('6')
                            @if (is_array($answer))
                                <ul class="ml-4 list-disc">
                                    @foreach ($answer as $key => $value)
                                        <li><strong>{{ $key }}</strong>:
                                            {{ is_array($value) ? implode(', ', $value) : $value }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <div class="w-full border border-gray-300 rounded-md p-2">{{ $answer }}</div>
                            @endif
                        @break

                        @case('7')
                            @php $lowerAnswer = strtolower($answer); @endphp
                            <div class="flex items-center gap-6">
                                <label><input type="radio" disabled {{ $lowerAnswer === 'yes' ? 'checked' : '' }}> Ya</label>
                                <label><input type="radio" disabled {{ $lowerAnswer === 'no' ? 'checked' : '' }}>
                                    Tidak</label>
                            </div>

                            @if (!empty($item['nested']) && is_array($item['nested']))
                                <div class="ml-6 mt-3 space-y-2">
                                    @foreach ($item['nested'] as $nestedItem)
                                        <div>
                                            <p class="font-semibold">- {{ $nestedItem['question'] ?? '-' }}</p>
                                            <div class="w-full border border-gray-300 rounded-md p-2">
                                                {{ $nestedItem['answer'] ?? '-' }}
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        @break

                        @default
                            <div class="w-full border border-gray-300 rounded-md p-2">{{ $answer }}</div>
                    @endswitch
                </div>
            </div>
        @endforeach
    </div>
</body>

</html>
