<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PDF Questionnaire</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Arial:wght@400;600&display=swap" rel="stylesheet">

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#0C8160',
                        secondary: '#2A8071'
                    },
                    fontFamily: {
                        sans: ['Arial', 'sans-serif']
                    }
                }
            }
        }
    </script>

    <style>
        body {
            font-family: 'Arial', sans-serif;
        }

        input[type="checkbox"].custom-checkbox:checked::before {
            content: '✔';
            position: absolute;
            top: -1px;
            left: 2px;
            font-size: 12px;
            color: white;
        }
    </style>
</head>

<body class="text-sm text-gray-800 bg-white">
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
    <div class="px-10 pt-8 pb-40">
        <!-- Header Box -->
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
                            {{-- Simple Text --}}
                            <div class="w-full border border-gray-300 rounded-md p-2">
                                {{ $answer }}
                            </div>
                        @break

                        @case('2')
                            {{-- Format Date --}}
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
                            {{-- Single Choice --}}
                            <div class="w-full border border-gray-300 rounded-md p-2">
                                {{ $answer }}
                            </div>
                        @break

                        @case('4')
                            {{-- Multiple Choice --}}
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
                            {{-- Yes/No with Additional Question --}}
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
                            {{-- Question with Child --}}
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
                            {{-- Yes/No with Nested Questionnaire --}}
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
                                                {{ $nestedItem['answer'] ?? '-' }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        @break

                        @default
                            <div class="w-full border border-gray-300 rounded-md p-2">{{ $answer }}</div>
                    @endswitch


                </div>
        @endforeach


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
        </p>
        <div class="mt-8 mb-6">
            <input type="checkbox" checked class="mr-2"> Setuju
        </div>

        {{-- Divider --}}
        <div class="relative mb-8">
            <div class="w-full border-solid border-2 rounded-md border-[#17576E]"></div>
        </div>
        <br>

        <!-- Additional Section -->
        <section class="mt-4">
            <h2 class="text-primary font-bold mb-3">
                Proses 2 : Persetujuan terkait Ketentuan Pinjaman Premi Otomatis
            </h2>

            <div class="text-justify space-y-2 text-sm leading-relaxed">
                <p>1. Apabila pembayaran Premi tidak diterima sampai dengan berakhirnya Masa Leluasa, dan</p>
                <p>2. Polis sudah memiliki Nilai Tunai,</p>
                <p>
                    Maka Penanggung akan memberlakukan Pinjaman Premi Otomatis untuk menjaga Polis tetap aktif dengan
                    ketentuan sebagai berikut:
                </p>
                <ul class="list-disc pl-6 space-y-1">
                    <li>Hanya berlaku dengan jumlah tunggakan premi lebih kecil atau sama dengan 80% dari Nilai Tunai
                        setelah dikurangi kewajiban lain;</li>
                    <li>Selama berlakunya Pinjaman Premi Otomatis, Nilai Tunai yang terbentuk akan digunakan sebagai
                        jaminan atas Pinjaman Premi Otomatis yang diberikan oleh Penanggung;</li>
                    <li>Pinjaman Premi Otomatis ini akan dikenakan bunga yang besarnya akan ditetapkan sesuai dengan
                        ketentuan Penanggung dari waktu ke waktu;</li>
                    <li>Apabila selama berlakunya Pinjaman Premi Otomatis tersebut Nilai Tunai yang menjadi jaminan
                        jumlahnya lebih kecil dari Premi tertunggak beserta beban bunga dan kewajiban lain (bila ada),
                        maka Polis berakhir atau lapse sejak Tanggal Jatuh Tempo Premi terakhir yang tidak dibayar.
                        Pemegang Polis dapat melakukan Pelunasan seluruh Premi yang tertunggak beserta beban bunga dan
                        kewajiban lain (bila ada);</li>
                    <li>Apabila Pemegang Polis mempunyai hak menerima Manfaat Asuransi, maka Penanggung akan membayarkan
                        Manfaat Asuransi setelah dipotong dengan seluruh premi yang tertunggak beserta beban bunga dan
                        kewajiban lain (bila ada);</li>
                    <li>Apabila Pemegang Polis mengembalikan kepada Penanggung untuk memanfaatkan fasilitas Pinjaman
                        Premi Otomatis, Pemegang Polis diwajibkan melunasi setiap dan seluruh premi yang tertunggak dan
                        muncul dalam periode Pinjaman Premi Otomatis beserta beban bunga dan kewajiban lain (bila ada);
                    </li>
                    <li>Informasi saldo Nilai Tunai yang terbentuk dan data Pinjaman Premi Otomatis beserta beban bunga
                        dan kewajiban lain (bila ada) dapat diakses melalui Dashboard yang disediakan Penanggung;</li>
                    <li>Bapak/Ibu dapat membaca dan mempelajari lebih lanjut ketentuan Pinjaman Premi Otomatis ini di
                        Ketentuan Polis dan juga di Ringkasan Informasi Produk dan Layanan yang kami kirimkan setelah
                        Polis aktif.</li>
                </ul>

                <p class="mt-4">
                    Saya dengan ini menyatakan sudah <strong>MEMBACA, MEMAHAMI dan MENYETUJUI</strong> ketentuan
                    Pinjaman Premi Otomatis tersebut di atas.
                </p>

                <label class="flex items-center mt-2">
                    <input type="checkbox" class="form-checkbox rounded border-gray-400" checked />
                    <span class="ml-2">Setuju</span>
                </label>
            </div>
        </section>

    </div>

    <!-- Footer -->
    <footer class="bg-gradient-to-r from-[#17576E] to-[#7CBDAD] text-white text-[12px] font-sans py-8 px-10">
        <div class="w-full flex flex-wrap justify-between gap-y-6">

            <!-- Left -->
            <div class="w-full md:w-1/2 space-y-2">
                <p class="text-[12px] font-light m-0">Powered By :</p>
                <p class="text-[16px] font-semibold leading-snug">PT. Asuransi Ciputra Indonesia</p>
                <p class="leading-relaxed">
                    DBS Bank Tower Lt. 14, Ciputra World I<br />
                    Jl. Prof. Dr. Satrio kav 3-5, Jakarta Selatan, DKI Jakarta 12940
                </p>
                <p class="pt-2">
                    PT. Asuransi Ciputra Indonesia berizin dan diawasi oleh Otoritas Jasa Keuangan
                </p>
            </div>

            <!-- Right -->
            <div class="w-full md:w-1/2 text-left md:text-right space-y-3">
                <ul class="flex flex-wrap justify-start md:justify-end gap-3 font-medium">
                    <li class="hover:underline">BERANDA</li>
                    <li class="hover:underline">PELUANG</li>
                    <li class="hover:underline">PROGRAM</li>
                    <li class="hover:underline">TENTANG KAMI</li>
                    <li class="hover:underline">PRIVASI & KEBIJAKAN</li>
                </ul>
                <div class="space-y-1 leading-relaxed text-[12px]">
                    <p><span class="font-light">Business Support :</span> 📞 0819 1150 0234</p>
                    <p>
                        Kontak Ciputra Life 📞 1500 239 | WhatsApp 📱 0817 0239 990 | ✉️ nasabah@ciputralife.com
                    </p>
                    <p class="pt-2 text-[11px]">© 2025 Ciputra Life. All Rights Reserved</p>
                </div>
            </div>
        </div>
    </footer>
</body>

</html>
