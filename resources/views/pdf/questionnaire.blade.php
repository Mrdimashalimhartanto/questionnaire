<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <title>PDF Questionnaire</title>
    <style>
        @page {
            margin: 0;
            /* Set margin to 0 for full page background */
        }

        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 12px;
            color: #333;
            margin: 0;
            padding: 0;
            background: #fff;
        }

        .container {
            padding: 30px 40px;
        }

        .header-banner {
            background: #17576E;
            color: white;
            padding: 20px 40px;
            /* Adjusted padding to match container width */
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .primary-color {
            color: #0C8160;
        }

        .border-line {
            border-top: 2px solid #17576E;
            margin: 20px 0;
        }

        .question {
            margin-bottom: 20px;
        }

        .checkbox-group,
        .radio-group {
            margin-left: 20px;
            margin-top: 5px;
        }

        .checkbox-group label,
        .radio-group label {
            display: block;
            margin-bottom: 4px;
        }

        .input-text {
            padding: 5px 0;
            border-bottom: 1px dashed #ccc;
            /* Added dashed line for input text */
            margin-left: 20px;
            /* Indent input text */
            display: block;
            /* Ensure it takes full width for the dashed line */
        }

        .footer {
            background: #17576E;
            color: white;
            padding: 30px 40px;
            font-size: 11px;
            position: relative;
            /* For the "Lanjutkan" button positioning */
            bottom: 0;
            width: 100%;
            box-sizing: border-box;
            /* Include padding in width */
        }

        .footer-columns {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
        }

        .footer-left,
        .footer-right {
            width: 48%;
            /* Adjust width as needed */
        }

        .footer-menu {
            list-style: none;
            padding: 0;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-bottom: 10px;
        }

        .footer-menu li {
            text-decoration: underline;
        }

        /* Utility classes for spacing */
        .mt-2 {
            margin-top: 8px;
        }

        .mt-4 {
            margin-top: 16px;
        }

        .mt-6 {
            margin-top: 24px;
        }

        .mt-8 {
            margin-top: 32px;
        }

        .mb-2 {
            margin-bottom: 8px;
        }

        .mb-3 {
            margin-bottom: 12px;
        }

        .mb-4 {
            margin-bottom: 16px;
        }

        .hero {
            position: relative;
            width: 100%;
            height: 360px;
            /* Adjusted height slightly */
            overflow: hidden;
        }

        .hero img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: 0;
        }

        .hero-overlay {
            position: absolute;
            /* Changed to absolute to overlay the image */
            top: 0;
            left: 0;
            z-index: 1;
            background: rgba(0, 0, 0, 0.5);
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            color: white;
            text-align: center;
            padding: 1.5rem;
        }

        .hero-overlay h1 {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 1rem;
        }

        .hero-overlay p {
            font-size: 1.1rem;
            line-height: 1.6;
            max-width: 700px;
        }

        .button-lanjutkan {
            background-color: #0C8160;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            position: absolute;
            right: 40px;
            /* Align with container padding */
            top: -25px;
            /* Position above the footer */
            transform: translateY(-50%);
            font-size: 14px;
            font-weight: bold;
            text-decoration: none;
            /* For anchor tag */
            display: inline-block;
            /* For anchor tag */
        }
    </style>
</head>

<body>

    <div class="hero">
        <img src="https://via.placeholder.com/1200x360/cccccc/ffffff?text=Background+Image" alt="Banner">
        <div class="hero-overlay">
            <h1>Questionnaire</h1>
            <p>Selamat datang di Questionnaire Asuransi Ciputra Life! Temukan solusi perlindungan terbaik dengan
                menjawab beberapa pertanyaan sederhana.</p>
        </div>
    </div>


    <div class="container">
        <div class="header-banner">
            <p style="font-size: 14px; font-weight: bold; margin: 0;">
                Form Pengisian Questionnaire<br />Asuransi Ciputra Indonesia
            </p>
            <img src="https://via.placeholder.com/150x40/17576E/ffffff?text=Ciputra+Life" alt="Logo"
                style="height: 40px;">
        </div>

        <p class="primary-color mt-6 mb-2"><strong>Program yang Anda ambil membutuhkan tambahan kelengkapan informasi
                berikut
                ini untuk diproses lebih lanjut:</strong></p>
        <ul class="mb-4" style="list-style-type: none; padding-left: 0;">
            <li>1. Konfirmasi Data Kesehatan</li>
            <li>2. Persetujuan terkait Pinjaman Premi Otomatis</li>
        </ul>

        <div class="border-line"></div>

        <h2 class="primary-color mt-6 mb-3">Proses 1: Questionnaire Asuransi Ciputra Indonesia</h2>

        @php
            $answers = [
                [
                    'question' => 'Apakah bapak/ibu pernah daftar kartu kredit sebelum nya?',
                    'type' => '5',
                    'answer' => 'Ya',
                ],
                [
                    'question' => 'Sebutkan pekerjaan bapak/ibu',
                    'type' => '4',
                    'answer' => [
                        ['option_text' => 'PNS', 'selected' => false],
                        ['option_text' => 'Swasta', 'selected' => true],
                        ['option_text' => 'Wiraswasta', 'selected' => false],
                    ],
                ],
                // Add more dummy data to test other types if needed
                [
                    'question' => 'Tanggal lahir Anda',
                    'type' => '2',
                    'answer' => '1990-05-15',
                ],
                [
                    'question' => 'Alamat lengkap Anda',
                    'type' => '1',
                    'answer' => 'Jl. Contoh No. 123, Kota Contoh, Provinsi Contoh',
                ],
                [
                    'question' => 'Pernahkah Anda didiagnosis menderita penyakit serius?',
                    'type' => '7',
                    'answer' => 'No',
                    'nested' => [
                        ['question' => 'Sebutkan penyakitnya', 'answer' => 'Tidak ada'],
                        ['question' => 'Kapan didiagnosis', 'answer' => 'Tidak ada'],
                    ],
                ],
                [
                    'question' => 'Riwayat kesehatan keluarga (misal: penyakit jantung, diabetes, kanker)',
                    'type' => '6',
                    'answer' => [
                        'Penyakit Jantung' => 'Tidak ada',
                        'Diabetes' => 'Riwayat keluarga',
                    ],
                ],
            ];
        @endphp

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
                            <label><input type="radio" {{ in_array($lowerAnswer, ['ya', 'yes']) ? 'checked' : '' }} disabled>
                                Ya</label>
                            <label><input type="radio" {{ in_array($lowerAnswer, ['tidak', 'no']) ? 'checked' : '' }}
                                    disabled>
                                Tidak</label>
                        </div>
                    @break

                    @case('6')
                        @if (is_array($answer))
                            <ul style="list-style-type: none; padding-left: 20px;">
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
                            <label><input type="radio" {{ $lowerAnswer === 'no' ? 'checked' : '' }} disabled> Tidak</label>
                        </div>
                        @if (isset($item['nested']))
                            <div style="margin-left: 20px;">
                                @foreach ($item['nested'] as $nestedItem)
                                    <p style="margin-bottom: 5px;"><strong>- {{ $nestedItem['question'] ?? '-' }}</strong></p>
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

        <p class="mt-8" style="text-align: justify;">
            Dengan ini Saya <strong>MENYATAKAN</strong> bahwa Saya telah membaca, memahami informasi dan manfaat
            asuransi ini serta telah menjawab dengan lengkap,
            benar dan sejujur-jujurnya seluruh pertanyaan di atas, serta menyetujui Penanggung berhak untuk membatalkan
            perjanjian asuransi ini sejak awal apabila
            ada pernyataan atau keterangan yang tidak benar atau ada fakta-fakta yang disembunyikan, dan Saya setuju
            bahwa apabila ada pernyataan atau keterangan
            yang tidak benar atau ada fakta-fakta yang disembunyikan, Penanggung berhak untuk membatalkan perjanjian
            asuransi ini sejak awal.
        </p>
        <div class="mt-2">
            <input type="checkbox" checked disabled> Setuju
        </div>

        <div class="border-line"></div>

        <h2 class="primary-color mt-6 mb-2">Proses 2: Persetujuan terkait Ketentuan Pinjaman Premi Otomatis</h2>
        <p style="text-align: justify;">
            Dengan ini Saya <strong>MENYATAKAN</strong> bahwa Saya telah membaca, memahami informasi dan menyetujui
            ketentuan yang berlaku.
        </p>
        <ol style="padding-left: 20px; text-align: justify;">
            <li>Apabila pembayaran premi tidak diterima sampai dengan berakhirnya masa leluasa, dan:</li>
            <li style="list-style-type: none; margin-left: -20px;">
                <ol style="list-style-type: lower-alpha;">
                    <li>Polis sudah memiliki Nilai Tunai;</li>
                    <li>Maka Penanggung akan memberikan Pinjaman Premi Otomatis untuk membayar Premi yang jatuh tempo
                        sesuai dengan ketentuan sebagai berikut:</li>
                    <li style="list-style-type: none; margin-left: -20px;">
                        <ol style="list-style-type: lower-roman;">
                            <li>Pinjaman Premi Otomatis akan diberikan sejumlah Premi yang belum dibayar ditambah bunga
                                Pinjaman Premi Otomatis sampai dengan tanggal jatuh tempo berikutnya.</li>
                            <li>Selama berlakunya Pinjaman Premi Otomatis, total bunga yang terbentuk akan digunakan
                                sebagai jaminan atas Pinjaman Premi Otomatis yang diberikan oleh Penanggung.</li>
                            <li>Pinjaman Premi Otomatis ini akan dikenakan bunga yang besarnya akan ditetapkan sesuai
                                dengan ketentuan Penanggung dari waktu ke waktu.</li>
                            <li>Apabila Premi yang terutang tidak dibayar pada tanggal jatuh tempo, dan jumlah Pinjaman
                                Premi Otomatis (termasuk bunga) mencapai jumlah Nilai Tunai Polis, maka Polis akan
                                berakhir.</li>
                            <li>Apabila Pemegang Polis mempunyai hak menerima Manfaat Asuransi, maka Penanggung akan
                                membayarkan Manfaat Asuransi setelah dikurangi seluruh premi yang belum dibayar dan
                                Pinjaman Premi Otomatis yang terbentuk.</li>
                            <li>Apabila Pemegang Polis mengembalikan kepada Penanggung untuk melunasi sebagian atau
                                seluruh Pinjaman Premi Otomatis, maka Pengembalian tersebut akan diperhitungkan dengan
                                mengurangi Pinjaman Premi Otomatis yang terbentuk.</li>
                            <li>Informasi mengenai Pinjaman Premi Otomatis (termasuk bunga) akan dikirimkan kepada
                                Pemegang Polis secara berkala.</li>
                            <li>Apabila ada perubahan ketentuan Pinjaman Premi Otomatis, Penanggung akan memberitahukan
                                kepada Pemegang Polis melalui cara yang dianggap patut.</li>
                        </ol>
                    </li>
                </ol>
            </li>
        </ol>

    </div>

    <div class="footer">
        <a href="#" class="button-lanjutkan">Lanjutkan</a>
        <div class="footer-columns">
            <div class="footer-left">
                <p><strong>Powered By:</strong></p>
                <p><strong>PT. Asuransi Ciputra Indonesia</strong></p>
                <p>DBS Bank Tower Lt. 14, Ciputra World I<br>
                    Jl. Prof. Dr. Satrio kav 3-5, Jakarta Selatan</p>
                <p class="mt-4">Berizin & diawasi oleh OJK</p>
            </div>
            <div class="footer-right">
                <ul class="footer-menu">
                    <li>BERANDA</li>
                    <li>PELUANG</li>
                    <li>PROGRAM</li>
                    <li>TENTANG KAMI</li>
                    <li>PRIVASI & KEBIJAKAN</li>
                </ul>
                <p><strong>Business Support:</strong> 📞 0819 1150 0234</p>
                <p class="mt-2">Kontak: 📞 1500 239 | WhatsApp 📱 0817 0239 990 | ✉️ nasabah@ciputralife.com</p>
                <p class="mt-4">© 2025 Ciputra Life. All Rights Reserved</p>
            </div>
        </div>
    </div>
</body>

</html>
