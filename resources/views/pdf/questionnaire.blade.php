<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>PDF Questionnaire</title>
    <style>
        @page {
            margin: 0;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #333;
            margin: 0;
            padding: 0;
            position: relative;
        }

        img.full-width {
            width: 100%;
            height: auto;
            display: block;
            margin: 0;
            padding: 0;
        }

        .banner-wrapper {
            padding: 20px 60px 0 60px;
        }

        .info-section {
            padding: 20px 60px 0 60px;
        }

        .info-title {
            color: #0C8160;
            font-weight: bold;
            margin-bottom: 8px;
            font-size: 12px;
        }

        .info-list {
            margin: 0;
            padding-left: 20px;
            font-size: 12px;
            color: #000;
        }

        .section {
            padding: 20px 60px 120px;
            /* kasih padding bawah agar tidak tabrakan dengan footer */
        }

        .section h2 {
            color: #0C8160;
            font-size: 12px;
            font-weight: bold;
            border-bottom: 1px solid #0C8160;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }

        .box {
            border: 1px solid #ccc;
            padding: 8px;
            border-radius: 4px;
            margin-top: 5px;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            margin: 4px 0;
        }

        .checkbox-label span {
            font-family: DejaVu Sans, sans-serif;
            margin-right: 8px;
        }

        .declaration {
            margin-top: 30px;
            text-align: justify;
        }

        ol.custom-ordered {
            list-style-position: outside;
            margin: 0 0 12px 24px;
            /* tambah indentasi kiri */
            padding: 0;
            font-size: 12px;
            line-height: 1.6;
            text-align: justify;
        }

        ol.custom-ordered>li {
            margin-bottom: 6px;
            padding-left: 4px;
        }

        ol.lower-alpha {
            list-style-type: lower-alpha;
            margin-top: 8px;
            padding-left: 20px;
        }

        ol.lower-alpha>li {
            margin-bottom: 6px;
            text-align: justify;
        }

        .page-break {
            page-break-after: always;
        }

        .footer-container {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            width: 100%;
            height: 100px;
            /* kamu bisa sesuaikan */
        }

        .footer-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .footer-space {
            height: 100px;
        }

        .no-page-break {
            page-break-inside: avoid;
            break-inside: avoid;
        }
    </style>
</head>

<body>

    <!-- Hero Image -->
    <img class="full-width" src="{{ public_path('assets/images/banner_questionnaire.png') }}" alt="Hero Banner">

    <!-- Title Banner -->
    <div class="banner-wrapper">
        <img class="full-width" src="{{ public_path('assets/images/banner_title_questionnaire.png') }}" alt="Title Banner">
    </div>

    <!-- Main Content -->
    <div class="section">

        <!-- Penjelasan awal -->
        <p style="color: #0C8160; font-weight: bold; margin: 0 0 4px 0; line-height: 1.4;">
            Program yang Anda ambil membutuhkan tambahan kelengkapan informasi berikut ini untuk dapat diproses lebih
            lanjut:
        </p>
        <ol style="margin: 0; padding-left: 20px; line-height: 1.5;">
            <li>Konfirmasi Data Kesehatan</li>
            <li>Persetujuan terkait Pinjaman Premi Otomatis</li>
        </ol>

        <!-- Judul proses 1 -->
        <div style="margin-top: 24px; margin-bottom: 8px; border-top: 2px solid #0C8160;"></div>
        <p style="color: #0C8160; font-weight: bold; font-size: 13px;">
            Proses 1 : Questionnaire Asuransi Ciputra Indonesia
        </p>

        <!-- Loop semua jawaban -->
        @foreach ($answers as $index => $item)
            <div style="margin-bottom: 20px;">
                <p><strong>{{ $index + 1 }}.</strong> {{ $item['question'] ?? '-' }}</p>

                @php
                    $type = $item['type'] ?? null;
                    $answer = $item['answer'] ?? '';
                    $lowerAnswer = strtolower(is_string($answer) ? $answer : '');
                @endphp

                @switch($type)
                    @case('1')
                        {{-- Text --}}
                        <div class="box">{{ $answer }}</div>
                    @break

                    @case('2')
                        {{-- Date --}}
                        @php
                            $formattedDate = '';
                            try {
                                $formattedDate = \Carbon\Carbon::parse($answer)->format('d-m-Y');
                            } catch (\Exception $e) {
                                $formattedDate = $answer;
                            }
                        @endphp
                        <div class="box">{{ $formattedDate }}</div>
                    @break

                    @case('3')
                        {{-- Radio --}}
                        <div class="box">✔ {{ $answer }}</div>
                    @break

                    @case('4')
                        {{-- Checkbox --}}
                        @php
                            $options = [];
                            if (is_array($answer)) {
                                $options = $answer;
                            } elseif (is_string($answer)) {
                                $decoded = json_decode($answer, true);
                                if (is_array($decoded)) {
                                    $options = $decoded;
                                } else {
                                    $values = explode(',', $answer);
                                    $options = array_map(
                                        fn($v) => ['option_text' => trim($v), 'selected' => true],
                                        $values,
                                    );
                                }
                            }
                        @endphp

                        @foreach ($options as $opt)
                            <div class="checkbox-label">
                                <span>{{ !empty($opt['selected']) ? '☑' : '☐' }}</span>
                                {{ $opt['option_text'] ?? '-' }}
                            </div>
                        @endforeach
                    @break

                    @case('5')
                        {{-- Yes/No + Additional --}}
                        <div class="checkbox-label">
                            <span>{{ $lowerAnswer === 'yes' ? '☑' : '☐' }}</span> Ya
                            <span style="margin-left: 20px;">{{ $lowerAnswer === 'no' ? '☑' : '☐' }}</span> Tidak
                        </div>
                        <p><strong>Pertanyaan Tambahan:</strong> {{ $item['question_additional'] ?? '-' }}</p>
                        <p><strong>Jawaban:</strong> {{ $item['answer_additional'] ?? '-' }}</p>
                    @break

                    @default
                        <div class="box">{{ is_array($answer) ? json_encode($answer) : $answer }}</div>
                @endswitch
            </div>
        @endforeach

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
                <div class="checkbox-label">
                    <span>☑</span> Setuju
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

            <div class="checkbox-label" style="margin-top: 10px;">
                <span>☑</span> Setuju
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="footer-container">
        <img src="{{ public_path('assets/images/footer_questionnaire.png') }}" alt="Footer">
    </div>

</body>

</html>
