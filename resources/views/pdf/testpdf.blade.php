<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>PDF Questionnaire</title>
    <link rel="stylesheet" href="{{ public_path('css/questionnaire-pdf.css') }}">
</head>

<body>

    <!-- Hero Image -->
    <img class="full-width" src="{{ public_path('assets/images/banner_questionnaire.png') }}" alt="Hero Banner">

    <!-- Title Banner -->
    <div class="banner-wrapper">
        <img class="full-width" src="{{ public_path('assets/images/banner_title_questionnaire.png') }}"
            alt="Title Banner">
    </div>

    <!-- Main Content -->
    <div class="section">

        <!-- Penjelasan awal -->
        <p class="section-intro">
            Program yang Anda ambil membutuhkan tambahan kelengkapan informasi berikut ini untuk dapat diproses lebih
            lanjut:
        </p>

        <ol class="section-list">
            <li>Konfirmasi Data Kesehatan</li>
            <li>Persetujuan terkait Pinjaman Premi Otomatis</li>
        </ol>

        <!-- Judul proses 1 -->
        <div class="section-divider"></div>

        <p class="section-heading">
            Proses 1 : Questionnaire Asuransi Ciputra Indonesia
        </p>

        <!-- Loop semua jawaban -->
        @if (isset($answers) && is_array($answers))
            @foreach ($answers as $index => $item)
                @php
                    $type = (int) ($item['type'] ?? 0);
                    $question = $item['question'] ?? '-';
                    $answer = $item['answer'] ?? null;
                @endphp

                <div class="question-block type-{{ $type }}">
                    <div class="question-title">{{ $index + 1 }}. {{ $question }}</div>

                    @switch($type)
                        {{-- Question Type 1 - Simple Text --}}
                        @case(1)
                            <div class="box input-text">{{ $answer }}</div>
                        @break

                        {{-- Question Type 2 - Format Date --}}
                        @case(2)
                            <div class="box input-date">
                                {{ !empty($answer) ? \Carbon\Carbon::parse($answer)->translatedFormat('d F Y') : '-' }}
                            </div>
                        @break

                        {{-- Question Type 3 - Single Choice --}}
                        @case(3)
                            <div class="radio-group horizontal">
                                <div class="radio-option-custom">
                                    <div class="radio-outer">
                                        <div class="radio-inner"></div>
                                    </div>
                                    <span class="radio-label">{{ $answer }}</span>
                                </div>
                            </div>
                        @break

                        {{-- Question Type 4 - Multiple Choice --}}
                        @case(4)
                            @if (is_array($answer))
                                <ul class="choice-list">
                                    @foreach ($answer as $opt)
                                        @if (!empty($opt['selected']))
                                            <li>{{ $opt['option_text'] ?? '-' }}</li>
                                        @endif
                                    @endforeach
                                </ul>
                            @endif
                        @break

                        {{-- Question Type 5 - Yes/No with Additional --}}
                        @case(5)
                            <div class="radio-group">
                                <div class="radio-option">
                                    <div class="radio-circle">
                                        <div class="radio-dot"></div>
                                    </div>
                                    <div>{{ $answer['yes_no'] ?? '-' }}</div>
                                </div>
                            </div>
                            @if (!empty($answer['other_question']))
                                <div class="additional-info">
                                    <p><strong>Penjelasan Tambahan:</strong></p>
                                    @if (!empty($answer['other_question']['text']))
                                        <div class="box input-text">{{ $answer['other_question']['text'] }}</div>
                                    @endif
                                    @if (!empty($answer['other_question']['date']))
                                        <div class="box input-date">
                                            {{ \Carbon\Carbon::parse($answer['other_question']['date'])->translatedFormat('d F Y') }}
                                        </div>
                                    @endif
                                    @if (!empty($answer['other_question']['yes_or_no']))
                                        <div class="radio-group">
                                            <div class="radio-option">
                                                <div class="radio-circle">
                                                    <div class="radio-dot"></div>
                                                </div>
                                                <div>{{ $answer['other_question']['yes_or_no'] }}</div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        @break

                        {{-- Question Type 6 - Child Question --}}
                        @case(6)
                            <div class="box">Jawaban Utama: <strong>{{ $answer['main'] ?? '-' }}</strong></div>
                            @if (!empty($answer['child']))
                                <div class="additional-info">
                                    <p><strong>Pertanyaan Tambahan:</strong></p>
                                    @if (!empty($answer['child']['text']))
                                        <div class="box input-text">{{ $answer['child']['text'] }}</div>
                                    @endif
                                    @if (!empty($answer['child']['date']))
                                        <div class="box input-date">
                                            {{ \Carbon\Carbon::parse($answer['child']['date'])->translatedFormat('d F Y') }}
                                        </div>
                                    @endif
                                    @if (!empty($answer['child']['yes_or_no']))
                                        <div class="radio-group">
                                            <div class="radio-option">
                                                <div class="radio-circle">
                                                    <div class="radio-dot"></div>
                                                </div>
                                                <div>{{ $answer['child']['yes_or_no'] }}</div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        @break

                        {{-- Question Type 7 - Nested Questionnaire --}}
                        @case(7)
                            <div class="radio-group">
                                <div class="radio-option">
                                    <div class="radio-circle">
                                        <div class="radio-dot"></div>
                                    </div>
                                    <div>{{ $answer['yes_no'] ?? '-' }}</div>
                                </div>
                            </div>
                            @if (!empty($answer['nested']))
                                <div class="additional-info">
                                    @foreach ($answer['nested'] as $nested)
                                        <p><strong>{{ $nested['question'] ?? '-' }}</strong></p>
                                        <div class="box">
                                            {{ is_array($nested['answer']) ? implode(', ', $nested['answer']) : $nested['answer'] }}
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        @break

                        {{-- Question Type 8 - KTP Upload --}}
                        @case(8)
                            <div class="box">
                                <p>Dokumen KTP:</p>
                                <div class="ktp-image">
                                    <img src="{{ public_path('storage/ktp_uploads/' . $answer) }}" alt="KTP">
                                </div>
                            </div>
                        @break

                        {{-- Default --}}

                        @default
                            <div class="box">Tidak ada jawaban.</div>
                    @endswitch
                </div>
            @endforeach
        @endif

        {{-- TNC Ciputralife --}}
        <div class="footer-container">
            <img src="{{ public_path('assets/images/footer-image-page-1.png') }}" alt="Footer image" width="50%">
        </div>

        <!-- Blok pernyataan dan Proses 2 (Gabung, dan hindari page break) -->
        <div class="no-page-break">
            <!-- Pernyataan -->
            <div class="declaration">
                <p>
                    Dengan ini Saya <strong>MENYATAKAN</strong> bahwa Saya telah membaca, memahami informasi dan manfaat
                    asuransi ini serta telah menjawab dengan lengkap, benar dan sejujur-jujurnya seluruh pertanyaan di
                    atas,
                    serta menyetujui bahwa Penanggung berhak untuk membatalkan perjanjian asuransi ini sejak awal dan
                    tidak
                    wajib membayar klaim manfaat asuransi dan ganti rugi apapun, apabila pernyataan dan jawaban yang
                    saya
                    sampaikan tidak benar dan tidak sesuai dengan kondisi yang sebenarnya.
                </p>
                <div class="image-and-text">
                    <img src="{{ public_path('assets/images/check-approve.png') }}" alt="logo approve" width="20px">
                    <p><b>Setuju</b></p>
                </div>
            </div>

            <!-- Proses 2 -->
            <div style="margin-top: 24px; margin-bottom: 8px; border-top: 2px solid #0C8160;"></div>
            <p style="color: #0C8160; font-weight: bold; font-size: 13px;">
                Proses 2 : Persetujuan terkait Ketentuan Pinjaman Premi Otomatis
            </p>

            <ol class="custom-ordered">
                <li>Apabila pembayaran Premi tidak diterima sampai dengan berakhirnya Masa Leluasa, dan</li>
                <li>Polis sudah memiliki Nilai Tunai,</li>
            </ol>

            <p style="margin-top: 10px;">
                Maka Penanggung akan memberlakukan Pinjaman Premi Otomatis untuk menjaga Polis tetap aktif dengan
                ketentuan sebagai berikut:
            </p>

            <ol class="lower-alpha">
                <li>Hanya berlaku dengan jumlah tunggakan premi lebih kecil atau sama dengan 80% dari Nilai Tunai
                    setelah dikurangi kewajiban lain;</li>
                <li>Selama berlakunya Pinjaman Premi Otomatis, Nilai Tunai yang terbentuk akan digunakan sebagai jaminan
                    atas Pinjaman Premi Otomatis yang diberikan oleh Penanggung;</li>
                <li>Pinjaman Premi Otomatis ini akan dikenakan bunga yang besarnya akan ditetapkan sesuai dengan
                    ketentuan Penanggung dari waktu ke waktu;</li>
                <li>Apabila selama berlakunya Pinjaman Premi Otomatis tersebut Nilai Tunai yang menjadi jaminan
                    jumlahnya lebih kecil dari Premi tertunggak beserta beban bunga dan kewajiban lain (bila ada), maka
                    Polis otomatis berakhir atau lapse sejak Tanggal Jatuh Tempo Premi terakhir yang tidak dibayar.
                    Pemegang Polis dapat melakukan Pemulihan Polis dengan melunasi seluruh Premi yang tertunggak beserta
                    beban bunga dan kewajiban lain (bila ada);</li>
                <li>Apabila Pemegang Polis mempunyai hak menerima Manfaat Asuransi, maka Penanggung akan membayarkan
                    Manfaat Asuransi setelah dipotong dengan seluruh premi yang tertunggak beserta beban bunga dan
                    kewajiban lain (bila ada);</li>
                <li>Apabila Pemegang Polis mengembalikan kepada Penanggung untuk memanfaatkan fasilitas Pinjaman Premi
                    Otomatis, Pemegang Polis diwajibkan melunasi setiap dan seluruh premi yang tertunggak yang muncul
                    dalam periode Pinjaman Premi Otomatis beserta beban bunga dan kewajiban lain (bila ada);</li>
                <li>Informasi saldo Nilai Tunai yang terbentuk dan data Pinjaman Premi Otomatis beserta beban bunga dan
                    kewajiban lain (bila ada) dapat diakses melalui Dashboard yang disediakan Penanggung;</li>
                <li>Bapak/Ibu dapat membaca dan mempelajari lebih lanjut ketentuan Pinjaman Premi Otomatis ini di
                    Ketentuan Polis dan juga di Ringkasan Informasi Produk dan Layanan yang kami kirimkan setelah Polis
                    aktif.</li>
            </ol>

            <div class="image-and-text">
                <img src="{{ public_path('assets/images/check-approve.png') }}" alt="logo approve" width="20px">
                <p><b>Setuju</b></p>
            </div>
        </div>
    </div>


    <!-- Footer -->
    <div class="footer-wrapper">
        <img src="{{ public_path('assets/images/footer-image-page-2.png') }}" alt="Footer Page 2"
            class="footer-image-page2">
        <img src="{{ public_path('assets/images/footer_questionnaire.png') }}" alt="Footer Questionnaire"
            class="footer-image-main">
    </div>


</body>

</html>
