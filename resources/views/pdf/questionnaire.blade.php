<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PDF Questionnaire</title>

    <!-- Tailwind CDN -->
    {{-- <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script> --}}
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Google Font -->
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#0C8160',
                        secondary: '#2A8071'
                    },
                    fontFamily: {
                        sans: ['Poppins', 'sans-serif']
                    }
                }
            }
        }
    </script>

    <style>
        body {
            font-family: 'Poppins', sans-serif;
        }
    </style>
</head>

<body class="text-sm text-gray-800 bg-white">
    <!-- Hero Section -->
    @php
        $bgHero = url('assets/images/meeting.jpg');
    @endphp

    {{-- Hero Section --}}
    @php $bgHero = url('assets/images/meeting.jpg'); @endphp
    <div class="h-52 bg-cover bg-center relative" style="background-image: url('{{ $bgHero }}')">
        <div class="absolute inset-0 bg-black bg-opacity-40 flex items-center px-10">
            <div class="text-white">
                <h1 class="text-3xl font-bold">Questionnaire</h1>
                <p class="mt-2 max-w-xl">
                    Selamat datang di Questionnaire Asuransi Ciputra Life! Temukan solusi perlindungan terbaik dengan
                    menjawab beberapa pertanyaan sederhana.
                </p>
            </div>
        </div>
    </div>


    <!-- Main Content -->
    {{-- Main Content --}}
    <div class="px-10 pt-8 pb-40">
        <!-- Header Box -->
        {{-- Header Box --}}
        <div class="relative w-full rounded-md shadow-md overflow-hidden bg-white">
            <div class="absolute inset-0 z-0">
                <svg class="w-full h-full" viewBox="0 0 100 100" preserveAspectRatio="none">
                    <polygon fill="#0C8160" points="0,0 85,0 65,100 0,100" />
                </svg>
            </div>

            {{-- Banner content --}}
            <div
                class="relative z-10 flex flex-col md:flex-row items-center justify-between h-auto md:h-28 px-4 sm:px-6 py-6 gap-4 md:gap-0 text-center md:text-left">
                <p class="text-white text-lg font-semibold leading-tight">
                    Form Pengisian Questionnaire<br />
                    Asuransi Ciputra Indonesia
                </p>
                <img src="{{ asset('assets/images/logo.png') }}" class="h-9" alt="Logo Ciputra Life">
            </div>
        </div>
        <br>

        <!-- Informational Text -->
        <p class="text-primary font-semibold mb-2">Program yang Anda ambil membutuhkan tambahan kelengkapan informasi
            berikut ini untuk dapat diproses lebih lanjut:</p>
        <br>

        {{-- Informational Text --}}
        <p class="text-primary font-semibold mb-2">
            Program yang Anda ambil membutuhkan tambahan kelengkapan informasi berikut ini untuk dapat diproses lebih
            lanjut:
        </p>
        <ul class="list-decimal list-inside mb-4">
            <li>Konfirmasi Data Kesehatan</li>
            <li>Persetujuan terkait Pinjaman Premi Otomatis</li>
        </ul>

        {{-- Divider --}}
        <div class="relative mt-6 mb-4">
            <div class="w-full border-solid border-2 rounded-md border-[#17576E]" />
            <div class="w-full border-solid border-2 rounded-md border-[#17576E]"></div>
        </div>
        <br>

        <!-- Questions Section -->
        {{-- Questions --}}
        <h2 class="text-primary font-bold mb-3">Proses 1 : Questionnaire Asuransi Ciputra Indonesia</h2>

        <!-- Dynamic Questions Loop -->
        @foreach ($answers as $index => $item)
            <div style="margin-bottom: 20px;">
                <p style="margin-bottom: 5px;">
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
                            {{-- Text --}}
                            <div class="input-text">{{ $answer }}</div>
                        @break

                        @case('2')
                            {{-- Format Date --}}
                            {{-- Date --}}
                            @php
                                try {
                                    $parsedDate = \Carbon\Carbon::parse($answer)->translatedFormat('d F Y');
                                } catch (\Exception $e) {
                                    $parsedDate = $answer;
                                }
                            @endphp
                            <div class="input-text">{{ $parsedDate }}</div>
                        @break

                        @case('3')
                            {{-- Single Choice --}}
                            {{-- Single choice --}}
                            <div class="input-text">{{ $answer }}</div>
                        @break

                        @case('4')
                            {{-- Checkbox --}}
                            @php
                                $options = [];

                                if (is_array($answer)) {
                                    // Format sudah array of { option_text, selected }
                                    $options = $answer;
                                } elseif (is_string($answer)) {
                                    $decoded = json_decode($answer, true);
                                    if (is_array($decoded) && isset($decoded[0]['option_text'])) {
                                        $options = $decoded;
                                    } else {
                                        // Fallback ke string comma-separated
                                        $values = explode(',', $answer);
                                        $options = array_map(
                                            fn($val) => [
                                                'option_text' => trim($val),
                                                'selected' => true,
                                            ],
                                            fn($val) => ['option_text' => trim($val), 'selected' => true],
                                            $values,
                                        );
                                    }
                                }
                            @endphp

                            <div class="checkbox-group">
                                @forelse ($options as $opt)
                                    <label class="flex items-center gap-2 mb-2">
                                        <input type="checkbox" {{ !empty($opt['selected']) ? 'checked' : '' }}>
                                        <input type="checkbox" disabled {{ !empty($opt['selected']) ? 'checked' : '' }}>
                                        {{ $opt['option_text'] ?? '-' }}
                                    </label>
                                @empty
                                    <p class="text-red-500">Tidak ada jawaban.</p>
                                @endforelse
                            </div>
                        @break

                        @case('5')
                            {{-- Yes / No --}}
                            <div class="radio-group" style="display: flex; align-items: center; gap: 20px;">
                                <label><input type="radio" {{ in_array($lowerAnswer, ['ya', 'yes']) ? 'checked' : '' }}
                                        style="margin-right: 6px;"> Ya</label>
                                <label><input type="radio" {{ in_array($lowerAnswer, ['tidak', 'no']) ? 'checked' : '' }}
                                        style="margin-right: 6px;"> Tidak</label>
                                <div class="radio-group flex items-center gap-6">
                                    <label><input type="radio" disabled
                                            {{ in_array($lowerAnswer, ['ya', 'yes']) ? 'checked' : '' }}>
                                        Ya</label>
                                    <label><input type="radio" disabled
                                            {{ in_array($lowerAnswer, ['tidak', 'no']) ? 'checked' : '' }}> Tidak</label>
                                </div>
                            @break

                            @case('6')
                                {{-- Question with Child --}}
                                {{-- Question with child --}}
                                @if (is_array($answer))
                                    <ul style="margin-left: 15px;">
                                        <ul class="ml-4">
                                            @foreach ($answer as $key => $value)
                                                <li>
                                                    <strong>{{ $key }}</strong>:
                                                    {{ is_array($value) ? implode(', ', $value) : $value }}
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <div class="input-text">{{ $answer }}</div>
                                @endif
                            @break

                            @case('7')
                                {{-- Yes/No + Nested Questionnaire --}}
                                <div class="radio-group" style="display: flex; align-items: center; gap: 20px;">
                                    <label><input type="radio" {{ $lowerAnswer === 'yes' ? 'checked' : '' }}
                                            style="margin-right: 6px;"> Ya</label>
                                    <label><input type="radio" {{ $lowerAnswer === 'no' ? 'checked' : '' }}
                                            style="margin-right: 6px;"> Tidak</label>
                                    {{-- Yes/No with nested --}}
                                    <div class="radio-group flex items-center gap-6">
                                        <label><input type="radio" disabled {{ $lowerAnswer === 'yes' ? 'checked' : '' }}>
                                            Ya</label>
                                        <label><input type="radio" disabled {{ $lowerAnswer === 'no' ? 'checked' : '' }}>
                                            Tidak</label>
                                    </div>

                                    @if (isset($item['nested']) && is_array($item['nested']))
                                        <div style="margin-left: 20px; margin-top: 10px;">
                                            <div class="ml-6 mt-3">
                                                @foreach ($item['nested'] as $nestedItem)
                                                    <p style="margin: 8px 0 4px;">
                                                        <strong>- {{ $nestedItem['question'] ?? '-' }}</strong>
                                                    </p>
                                                    <p class="mb-1"><strong>- {{ $nestedItem['question'] ?? '-' }}</strong>
                                                    </p>
                                                    <div class="input-text">{{ $nestedItem['answer'] ?? '-' }}</div>
                                                @endforeach
                                            </div>
                                    @endif
                                @break

                                @default
                                    <div class="input-text">{{ $answer }}</div>
                            @endswitch
                        </div>
        @endforeach


        <!-- Declaration -->
        {{-- Declaration --}}
        <p class="mt-8 text-justify">
            Dengan ini Saya <strong>MENYATAKAN</strong> bahwa Saya telah membaca, memahami
            informasi dan manfaat asuransi ini serta telah menjawab dengan
            lengkap, benar dan sejujur-jujurnya seluruh pertanyaan di
            atas, serta menyetujui bahwa Penanggung berhak untuk
            membatalkan perjanjian asuransi ini sejak awal dan tidak wajib
            membayar klaim manfaat asuransi dan ganti rugi apapun, apabila
            pernyataan dan jawaban yang saya sampaikan tidak benar dan
            tidak sesuai dengan kondisi yang sebenarnya.
            Dengan ini Saya <strong>MENYATAKAN</strong> bahwa Saya telah membaca, memahami informasi dan manfaat
            asuransi ini serta telah menjawab dengan lengkap, benar dan sejujur-jujurnya seluruh pertanyaan di atas...
        </p>
        <div class="mt-2">
            <input type="checkbox" checked class="mr-2"> Setuju
            <input type="checkbox" checked disabled class="mr-2"> Setuju
        </div>

        {{-- Divider --}}
        <div class="relative mt-6 mb-4">
            <div class="w-full border-solid border-2 rounded-md border-[#17576E]" />
            <div class="w-full border-solid border-2 rounded-md border-[#17576E]"></div>
        </div>

        <!-- Additional Section -->
        {{-- Section 2 --}}
        <h2 class="text-primary font-bold mt-6 mb-2">Proses 2 : Persetujuan terkait Ketentuan Pinjaman Premi Otomatis
        </h2>
        <p class="text-justify">
            Dengan ini Saya <strong>MENYATAKAN</strong> bahwa Saya telah membaca, memahami
            informasi dan manfaat asuransi ini serta telah menjawab dengan
            lengkap, benar dan sejujur-jujurnya seluruh pertanyaan di
            atas, serta menyetujui bahwa Penanggung berhak untuk
            membatalkan perjanjian asuransi ini sejak awal dan tidak wajib
            membayar klaim manfaat asuransi dan ganti rugi apapun, apabila
            pernyataan dan jawaban yang saya sampaikan tidak benar dan
            tidak sesuai dengan kondisi yang sebenarnya.
            Dengan ini Saya <strong>MENYATAKAN</strong> bahwa Saya telah membaca, memahami...
        </p>
    </div>

    <!-- Footer -->
    {{-- Footer --}}
    {{-- <footer class="bg-gradient-to-r from-[#17576E] to-[#7CBDAD] text-white py-10 px-10 text-sm">
        <div class="flex flex-col lg:flex-row justify-between items-start gap-10">
            <!-- Left Section -->
            <div class="w-full lg:w-1/2">
                <h3 class="text-base font-light mb-2">Powered By :</h3>
                <p class="text-xl font-semibold">PT. Asuransi Ciputra Indonesia</p>
                <p class="text-sm mt-2 leading-relaxed">
                    DBS Bank Tower Lt. 14, Ciputra World I<br />
                    Jl. Prof. Dr. Satrio kav 3-5, Jakarta Selatan, DKI Jakarta 12940
                </p>
                <p class="text-sm mt-4 leading-relaxed">
                    PT. Asuransi Ciputra Indonesia berizin dan diawasi oleh Otoritas Jasa Keuangan
                </p>
            </div>

            <!-- Right Section -->
            <div class="w-full lg:w-1/2 text-right">
                <ul class="flex justify-end space-x-4 text-sm font-medium mb-4">
                    <li class="hover:underline">BERANDA</li>
                    <li class="hover:underline">PELUANG</li>
                    <li class="hover:underline">PROGRAM</li>
                    <li class="hover:underline">TENTANG KAMI</li>
                    <li class="hover:underline">PRIVASI & KEBIJAKAN</li>
                </ul>
                <div class="text-sm leading-relaxed">
                    <p><span class="font-light">Business Support :</span> 📞 0819 1150 0234</p>
                    <p class="mt-2">
                        Kontak Ciputra Life 📞 1500 239 | WhatsApp 📱 0817 0239 990 | ✉️ nasabah@ciputralife.com
                    </p>
                    <p class="mt-4">© 2025 Ciputra Life. All Rights Reserved</p>
                </div>
            </div>
        </div>
    </footer> --}}

</body>

</html>
