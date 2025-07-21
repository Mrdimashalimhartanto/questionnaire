<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <title>PDF Questionnaire</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;700&display=swap');

        body {
            font-family: 'Roboto', sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
            color: #333;
            font-size: 14px;
        }

        .header {
            background: linear-gradient(to right, #001f4c, #003366, #004080);
            /* Dark blue gradient */
            color: white;
            padding: 20px 0;
            text-align: center;
        }

        .header h1 {
            margin: 0;
            font-size: 32px;
            font-weight: 700;
        }

        .header p {
            margin: 5px 0 0;
            font-size: 16px;
            font-weight: 300;
        }

        .green-banner {
            background-color: #4CAF50;
            /* Green */
            color: white;
            padding: 10px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-left: 10%;
            padding-right: 10%;
            font-size: 16px;
            font-weight: 700;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
        }

        .logo {
            height: 30px;
            /* Adjust as needed */
            vertical-align: middle;
        }

        .container {
            width: 80%;
            margin: 20px auto;
            background-color: white;
            padding: 30px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
        }

        .section-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 15px;
            color: #004080;
            /* Dark blue */
        }

        .question {
            margin-bottom: 20px;
        }

        .question label {
            display: block;
            margin-bottom: 10px;
            font-weight: 400;
        }

        .radio-group label {
            display: inline-block;
            margin-right: 20px;
            font-weight: normal;
        }

        .radio-group input[type="radio"] {
            margin-right: 5px;
        }

        .disclaimer {
            background-color: #f9f9f9;
            border-left: 5px solid #004080;
            padding: 15px;
            margin-top: 30px;
            margin-bottom: 30px;
            font-size: 13px;
            line-height: 1.6;
        }

        .disclaimer input[type="checkbox"] {
            margin-right: 10px;
        }

        .process-section {
            margin-top: 30px;
        }

        .process-section ol {
            list-style-type: decimal;
            padding-left: 20px;
        }

        .process-section ol li {
            margin-bottom: 10px;
            line-height: 1.6;
            font-size: 13px;
        }

        .continue-button-container {
            text-align: right;
            margin-top: 30px;
        }

        .continue-button {
            background-color: #4CAF50;
            /* Green */
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 700;
            text-decoration: none;
            display: inline-block;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
        }

        .footer {
            background: linear-gradient(to right, #001f4c, #003366, #004080);
            /* Dark blue gradient */
            color: white;
            padding: 20px 0;
            text-align: center;
            font-size: 12px;
            margin-top: 40px;
        }

        .footer-content {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            width: 80%;
            margin: 0 auto;
            text-align: left;
        }

        .footer-left,
        .footer-right {
            flex: 1;
            padding: 0 10px;
        }

        .footer-right {
            text-align: right;
        }

        .footer-links {
            list-style: none;
            padding: 0;
            margin: 0 0 10px 0;
            display: flex;
            justify-content: flex-start;
            /* Align to left */
            gap: 15px;
        }

        .footer-links li a {
            color: white;
            text-decoration: none;
        }

        .contact-info p {
            margin: 5px 0;
        }

        .contact-info span {
            display: block;
        }

        .footer-copyright {
            margin-top: 15px;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
            padding-top: 10px;
            font-size: 11px;
            text-align: center;
            width: 80%;
            margin: 15px auto 0;
        }
    </style>
</head>

<body>
    <div class="page">
        <div class="hero-header">
            <h1>Questionnaire</h1>
            <p>Selamat datang di Questionnaire Asuransi Ciputra Life! Temukan solusi perlindungan terbaik dengan
                menjawab beberapa pertanyaan sederhana.</p>
        </div>

        <div class="form-header-banner">
            <p>
                Form Pengisian Questionnaire<br />Asuransi Ciputra Indonesia
            </p>
            <img src="{{ asset('images/logo.png') }}" alt="Ciputra Life Logo">
        </div>

        <div class="content-area content-area-with-button">
            <p class="primary-color mt-20 mb-10"><strong>Program yang Anda ambil membutuhkan tambahan kelengkapan
                    informasi berikut
                    ini untuk diproses lebih lanjut:</strong></p>
            <ul>
                <li>1. Konfirmasi Data Kesehatan</li>
                <li>2. Persetujuan terkait Pinjaman Premi Otomatis</li>
            </ul>

            <div class="section-divider"></div>

            <h2 class="primary-color mt-20 mb-10">Proses 1: Questionnaire Asuransi Ciputra Indonesia</h2>

            {{-- The foreach loop and switch statement for answers remain largely the same,
                as they are for rendering dynamic content based on data, not layout. --}}
            @foreach ($answers as $index => $item)
                <div class="question">
                    <p><strong>{{ $index + 1 }}.</strong> {{ $item['question'] ?? '-' }}</p>

                    @php
                        $type = $item['type'] ?? null;
                        $answer = $item['answer'] ?? '';
                        $lowerAnswer = strtolower(is_string($answer) ? $answer : '');
                    @endphp

                    @switch($type)
                        @case('1')
                        @case('3')
                            <div class="input-text">{{ $answer }}</div>
                        @break

                        @case('2')
                            <div class="input-text">{{ \Carbon\Carbon::parse($answer)->translatedFormat('d F Y') }}</div>
                        @break

                        @case('4')
                            @php $options = is_array($answer) ? $answer : json_decode($answer, true); @endphp
                            <div class="checkbox-group">
                                @foreach ($options as $opt)
                                    <label><input type="checkbox" {{ !empty($opt['selected']) ? 'checked' : '' }} disabled>
                                        {{ $opt['option_text'] ?? '-' }}</label>
                                @endforeach
                            </div>
                        @break

                        @case('5')
                            <div class="radio-group">
                                <label><input type="radio" {{ in_array($lowerAnswer, ['ya', 'yes']) ? 'checked' : '' }}
                                        disabled>
                                    Ya</label>
                                <label><input type="radio" {{ in_array($lowerAnswer, ['tidak', 'no']) ? 'checked' : '' }}
                                        disabled>
                                    Tidak</label>
                            </div>
                        @break

                        @case('6')
                            @if (is_array($answer))
                                <ul style="list-style-type: disc; padding-left: 30px;">
                                    @foreach ($answer as $key => $val)
                                        <li><strong>{{ $key }}</strong>:
                                            {{ is_array($val) ? implode(', ', $val) : $val }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <div class="input-text">{{ $answer }}</div>
                            @endif
                        @break

                        @case('7')
                            <div class="radio-group">
                                <label><input type="radio" {{ $lowerAnswer === 'yes' ? 'checked' : '' }} disabled> Ya</label>
                                <label><input type="radio" {{ $lowerAnswer === 'no' ? 'checked' : '' }} disabled>
                                    Tidak</label>
                            </div>
                            @if (isset($item['nested']))
                                <div style="margin-left: 20px; margin-top: 10px;">
                                    @foreach ($item['nested'] as $nestedItem)
                                        <p style="margin-bottom: 5px;"><strong>- {{ $nestedItem['question'] ?? '-' }}</strong>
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

            <p class="declaration-text">
                Dengan ini Saya <strong>MENYATAKAN</strong> bahwa Saya telah membaca, memahami informasi dan manfaat
                asuransi ini serta telah
                menjawab dengan lengkap, benar dan sejujur-jujurnya seluruh pertanyaan di atas, serta menyetujui
                Penanggung berhak untuk
                membatalkan perjanjian asuransi ini sejak awal apabila ada pernyataan atau keterangan yang tidak benar
                atau ada fakta-fakta
                yang disembunyikan, dan Saya setuju bahwa apabila ada pernyataan atau keterangan yang tidak benar atau
                ada fakta-fakta yang
                disembunyikan, Penanggung berhak untuk membatalkan perjanjian asuransi ini sejak awal.
            </p>
            <div class="checkbox-consent">
                <input type="checkbox" checked disabled style="vertical-align: middle;"> <span
                    style="vertical-align: middle;">Setuju</span>
            </div>

            <div class="section-divider"></div>

            <h2 class="primary-color mt-20 mb-10">Proses 2: Persetujuan terkait Ketentuan Pinjaman Premi Otomatis</h2>
            <p class="declaration-text">
                Dengan ini Saya <strong>MENYATAKAN</strong> bahwa Saya telah membaca, memahami informasi dan menyetujui
                ketentuan yang berlaku.
            </p>
            <ol>
                <li>Apabila pembayaran premi tidak diterima sampai dengan berakhirnya masa leluasa, dan:
                    <ol type="a">
                        <li>Polis sudah memiliki Nilai Tunai;</li>
                        <li>Maka Penanggung akan memberikan Pinjaman Premi Otomatis untuk membayar Premi yang jatuh
                            tempo sesuai dengan ketentuan sebagai berikut:
                            <ol type="i">
                                <li>Pinjaman Premi Otomatis akan diberikan sejumlah Premi yang belum dibayar ditambah
                                    bunga Pinjaman Premi Otomatis sampai dengan tanggal jatuh tempo berikutnya.</li>
                                <li>Selama berlakunya Pinjaman Premi Otomatis, total bunga yang terbentuk akan digunakan
                                    sebagai jaminan atas Pinjaman Premi Otomatis yang diberikan oleh Penanggung.</li>
                                <li>Pinjaman Premi Otomatis ini akan dikenakan bunga yang besarnya akan ditetapkan
                                    sesuai dengan ketentuan Penanggung dari waktu ke waktu.</li>
                                <li>Apabila Premi yang terutang tidak dibayar pada tanggal jatuh tempo, dan jumlah
                                    Pinjaman Premi Otomatis (termasuk bunga) mencapai jumlah Nilai Tunai Polis, maka
                                    Polis akan berakhir.</li>
                                <li>Apabila Pemegang Polis mempunyai hak menerima Manfaat Asuransi, maka Penanggung akan
                                    membayarkan Manfaat Asuransi setelah dikurangi seluruh premi yang belum dibayar dan
                                    Pinjaman Premi Otomatis yang terbentuk.</li>
                                <li>Apabila Pemegang Polis mengembalikan kepada Penanggung untuk melunasi sebagian atau
                                    seluruh Pinjaman Premi Otomatis, maka Pengembalian tersebut akan diperhitungkan
                                    dengan mengurangi Pinjaman Premi Otomatis yang terbentuk.</li>
                                <li>Informasi mengenai Pinjaman Premi Otomatis (termasuk bunga) akan dikirimkan kepada
                                    Pemegang Polis secara berkala.</li>
                                <li>Apabila ada perubahan ketentuan Pinjaman Premi Otomatis, Penanggung akan
                                    memberitahukan kepada Pemegang Polis melalui cara yang dianggap patut.</li>
                            </ol>
                        </li>
                    </ol>
                </li>
            </ol>
        </div>
    </div>

    <div class="footer">
        <div class="footer-content">
            <div class="footer-left">
                <p><strong>Powered by:</strong></p>
                <p><strong>PT. Asuransi Ciputra Indonesia</strong></p>
                <p>Gedung Ciputra Lantai 10<br>Jl. Prof. Dr. Satrio Kav 3-5, Jakarta Selatan, DKI Jakarta 12940</p>
                <p>PT. Asuransi Ciputra Indonesia berizin dan diawasi oleh Otoritas Jasa Keuangan</p>
            </div>
            <div class="footer-right">
                <ul class="footer-links">
                    <li><a href="#">BERANDA</a></li>
                    <li><a href="#">PELANGGAN</a></li>
                    <li><a href="#">TENTANG KAMI</a></li>
                    <li><a href="#">KEBIJAKAN</a></li>
                </ul>
                <p class="contact-info">
                    Kontak Ciputra Life: <span><img src="https://via.placeholder.com/15x15?text=Tel" alt="Phone Icon"
                            style="vertical-align: middle;"> 0800 123 9999</span>
                    <span><img src="https://via.placeholder.com/15x15?text=Mail" alt="Email Icon"
                            style="vertical-align: middle;"> contact@ciputralife.com</span>
                </p>
                <p>
                    <img src="https://via.placeholder.com/20x20?text=FB" alt="Facebook"
                        style="vertical-align: middle; margin-right: 5px;">
                    <img src="https://via.placeholder.com/20x20?text=IG" alt="Instagram"
                        style="vertical-align: middle; margin-right: 5px;">
                    <img src="https://via.placeholder.com/20x20?text=TW" alt="Twitter"
                        style="vertical-align: middle; margin-right: 5px;">
                    <img src="https://via.placeholder.com/20x20?text=YT" alt="YouTube" style="vertical-align: middle;">
                </p>
            </div>
        </div>
        <div class="footer-copyright">
            <p>&copy; 2020 Ciputra Life. All Rights Reserved.</p>
        </div>
    </div>

</body>

</html>
