<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <title>PDF Questionnaire</title>
    <style>
        @page {
            margin: 0;
            size: A4;
            /* Set paper size to A4 */
        }

        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 11px;
            /* Slightly smaller font for more content on page */
            color: #333;
            margin: 0;
            padding: 0;
            background: #fff;
            line-height: 1.5;
        }

        .page {
            box-sizing: border-box;
            padding: 20mm;
            /* Consistent padding for the content area */
            position: relative;
            min-height: 297mm;
            /* A4 height */
            page-break-after: always;
            /* Ensure new page for each "page" div if multiple */
        }

        .hero-header {
            background-color: #555555;
            /* Dark gray background */
            color: white;
            padding: 40px 20mm;
            /* Padding for the header content, matching page padding */
            text-align: center;
            height: 200px;
            /* Fixed height for the header section */
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            box-sizing: border-box;
        }

        .hero-header h1 {
            font-size: 28px;
            /* Adjusted font size for "Questionnaire" */
            font-weight: bold;
            margin-bottom: 10px;
            text-transform: uppercase;
        }

        .hero-header p {
            font-size: 14px;
            /* Adjusted font size for description */
            line-height: 1.5;
            max-width: 600px;
            margin: 0 auto;
        }

        .form-header-banner {
            background: #17576E;
            color: white;
            padding: 15px 20mm;
            /* Padding matching page margin */
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
        }

        .form-header-banner p {
            margin: 0;
            font-weight: bold;
        }

        .form-header-banner img {
            height: 35px;
            /* Adjust logo size */
            width: auto;
        }

        .content-area {
            padding: 0 20mm;
            /* Padding for the main content to align with header */
        }

        .primary-color {
            color: #0C8160;
        }

        .section-divider {
            border-top: 2px solid #17576E;
            margin: 20px 0;
        }

        .question {
            margin-bottom: 15px;
            /* Smaller margin for questions */
        }

        .question p {
            margin: 0 0 5px 0;
        }

        .checkbox-group,
        .radio-group {
            margin-left: 15px;
            /* Indent options */
            margin-top: 5px;
        }

        .checkbox-group label,
        .radio-group label {
            display: block;
            margin-bottom: 2px;
        }

        .input-text {
            padding: 2px 0;
            border-bottom: 1px dashed #ccc;
            margin-left: 15px;
            /* Indent input text */
            display: block;
            min-height: 1.5em;
            /* Ensure some height even if empty */
        }

        ul {
            list-style-type: none;
            padding-left: 0;
            margin-top: 5px;
            margin-bottom: 10px;
        }

        ul li {
            margin-bottom: 3px;
        }

        ol {
            padding-left: 20px;
            margin-top: 5px;
            margin-bottom: 10px;
        }

        ol li {
            margin-bottom: 5px;
        }

        /* Styles for nested lists in point 2 */
        ol li ol {
            list-style-type: lower-alpha;
            padding-left: 20px;
        }

        ol li ol li ol {
            list-style-type: lower-roman;
            padding-left: 20px;
        }


        .declaration-text {
            text-align: justify;
            margin-top: 30px;
            margin-bottom: 15px;
        }

        .checkbox-consent {
            margin-top: 10px;
            margin-bottom: 20px;
        }

        .footer {
            background: #17576E;
            color: white;
            padding: 20px 20mm;
            /* Padding matching page margin */
            font-size: 10px;
            position: relative;
            /* Needed for button positioning */
            width: 100%;
            box-sizing: border-box;
            page-break-before: avoid;
            /* Avoid breaking page right before footer */
        }

        .footer-columns {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
        }

        .footer-left,
        .footer-right {
            width: 49%;
            /* Adjust width to make them side by side */
            vertical-align: top;
        }

        .footer-left p,
        .footer-right p {
            margin: 0 0 3px 0;
            /* Tighten up spacing in footer */
        }

        .footer-menu {
            list-style: none;
            padding: 0;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            /* Smaller gap */
            margin-bottom: 8px;
            flex-wrap: wrap;
            /* Allow wrapping if items are too many */
        }

        .footer-menu li {
            text-decoration: underline;
        }

        .button-lanjutkan {
            background-color: #0C8160;
            color: white;
            padding: 8px 18px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            position: absolute;
            right: 20mm;
            /* Align with page right margin */
            top: -20px;
            /* Position above the footer, adjust as needed */
            transform: translateY(-50%);
            /* Center vertically on the edge */
            font-size: 13px;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
            /* Add a subtle shadow */
            white-space: nowrap;
            /* Prevent text wrapping */
        }

        /* Margin utilities */
        .mt-10 {
            margin-top: 10px;
        }

        .mt-15 {
            margin-top: 15px;
        }

        .mt-20 {
            margin-top: 20px;
        }

        .mt-30 {
            margin-top: 30px;
        }

        .mb-5 {
            margin-bottom: 5px;
        }

        .mb-10 {
            margin-bottom: 10px;
        }

        .mb-15 {
            margin-bottom: 15px;
        }

        .mb-20 {
            margin-bottom: 20px;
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
            <img src="http://googleusercontent.com/file_content/1" alt="Ciputra Life Logo">
        </div>

        <div class="content-area">
            <p class="primary-color mt-20 mb-10"><strong>Program yang Anda ambil membutuhkan tambahan kelengkapan
                    informasi berikut
                    ini untuk diproses lebih lanjut:</strong></p>
            <ul>
                <li>1. Konfirmasi Data Kesehatan</li>
                <li>2. Persetujuan terkait Pinjaman Premi Otomatis</li>
            </ul>

            <div class="section-divider"></div>

            <h2 class="primary-color mt-20 mb-10">Proses 1: Questionnaire Asuransi Ciputra Indonesia</h2>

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
                menjawab dengan lengkap, benar dan sejujur-jujurnya seluruh pertanyaan di atas, serta menyetujui berhak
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
        <a href="#" class="button-lanjutkan">Lanjutkan</a>
        <div class="footer-columns">
            <div class="footer-left">
                <p><strong>Powered By:</strong></p>
                <p><strong>PT. Asuransi Ciputra Indonesia</strong></p>
                <p>DBS Bank Tower Lt. 14, Ciputra World I<br>
                    Jl. Prof. Dr. Satrio kav 3-5, Jakarta Selatan</p>
                <p class="mt-10">Berizin & diawasi oleh OJK</p>
            </div>
            <div class="footer-right">
                <ul class="footer-menu">
                    <li>BERANDA</li>
                    <li>PELUANG</li>
                    <li>PROGRAM</li>
                    <li>TENTANG KAMI</li>
                    <li>PRIVASI & KEBIJAKAN</li>
                </ul>
                <p style="text-align: right;"><strong>Business Support:</strong> 📞 0819 1150 0234</p>
                <p class="mt-5" style="text-align: right;">Kontak: 📞 1500 239 | WhatsApp 📱 0817 0239 990 | ✉️
                    nasabah@ciputralife.com</p>
                <p class="mt-10" style="text-align: right;">© 2025 Ciputra Life. All Rights Reserved</p>
            </div>
        </div>
    </div>
</body>

</html>
