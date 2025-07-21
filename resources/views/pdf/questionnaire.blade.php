<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <title>PDF Questionnaire</title>
    <style>
        @page {
            margin: 0;
            size: A4;
        }

        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 11px;
            color: #333;
            margin: 0;
            padding: 0;
            background: #fff;
            line-height: 1.5;
        }

        .page {
            box-sizing: border-box;
            position: relative;
            min-height: 297mm;
            page-break-after: always;
        }

        .hero-header {
            /* tambah image */
            /* Reverted to background image as per image_a96b15.jpg */
            background-image: url("{{ asset('images/meeting.jpg') }}");
            /* Assuming 'meeting.jpg' is your hero image */
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            color: white;
            padding: 40px 20mm;
            text-align: center;
            height: 200px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            box-sizing: border-box;
        }

        .hero-header h1 {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 10px;
            text-transform: uppercase;
        }

        .hero-header p {
            font-size: 14px;
            line-height: 1.5;
            max-width: 600px;
            margin: 0 auto;
        }

        .form-header-banner {
            background: #17576E;
            color: white;
            padding: 15px 20mm;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
        }

        .form-header-banner p {
            margin: 0;
            font-weight: bold;
            text-align: left;
        }

        .form-header-banner img {
            height: 35px;
            width: auto;
            /* Ensures the logo is visible and not distorted */
        }

        .content-area {
            padding: 0 20mm;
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
        }

        .question p {
            margin: 0 0 5px 0;
        }

        .checkbox-group,
        .radio-group {
            margin-left: 15px;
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
            display: block;
            min-height: 1.5em;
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
        .declaration-text ol {
            list-style-type: decimal;
            padding-left: 0;
            margin-top: 10px;
            margin-bottom: 10px;
        }

        .declaration-text ol li {
            margin-bottom: 5px;
            margin-left: 20px;
        }

        .declaration-text ol li ol {
            list-style-type: lower-alpha;
            padding-left: 20px;
            margin-top: 5px;
        }

        .declaration-text ol li ol li ol {
            list-style-type: lower-roman;
            padding-left: 20px;
            margin-top: 5px;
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
            background: linear-gradient(to right, #4CAF50, #2E8B57);
            /* Adjust colors to match your image closely */
            color: #fff;
            /* White text color for readability */
            padding: 40px 0;
            /* Vertical padding */
            font-size: 14px;
            box-shadow: 0 -2px 5px rgba(0, 0, 0, 0.1);
            /* Subtle shadow at the top */
        }

        .footer-content {
            display: flex;
            justify-content: space-between;
            /* Puts content on left and right */
            max-width: 1200px;
            /* Max width of your content */
            margin: 0 auto;
            /* Center the content */
            padding: 0 20px;
            /* Horizontal padding for responsiveness */
            flex-wrap: wrap;
            /* Allows content to wrap on smaller screens */
        }

        /* Left Section of Footer */
        .footer-left {
            flex: 1;
            /* Allows it to take available space */
            min-width: 300px;
            /* Minimum width before wrapping */
            padding-right: 20px;
            /* Space between left and right sections */
        }

        .footer-left .powered-by {
            font-size: 12px;
            margin-bottom: 5px;
            opacity: 0.8;
            /* Slightly less prominent */
        }

        .footer-left .company-name {
            font-size: 18px;
            font-weight: bold;
            margin-top: 0;
            margin-bottom: 10px;
        }

        .footer-left .address {
            margin-bottom: 5px;
            opacity: 0.9;
        }

        .footer-left .licensing {
            font-size: 12px;
            margin-top: 20px;
            opacity: 0.7;
        }

        /* Right Section of Footer */
        .footer-right {
            display: flex;
            flex-direction: column;
            /* Stack navigation, contact, and copyright */
            align-items: flex-end;
            /* Align items to the right */
            min-width: 350px;
            /* Minimum width before wrapping */
            text-align: right;
            /* Align text to the right */
        }

        /* Footer Navigation */
        .footer-nav ul {
            list-style: none;
            padding: 0;
            margin: 0 0 20px 0;
            /* Space below navigation */
            display: flex;
            /* Display links in a row */
            flex-wrap: wrap;
            /* Allow links to wrap */
            justify-content: flex-end;
            /* Align navigation links to the right */
        }

        .footer-nav ul li {
            margin-left: 25px;
            /* Space between navigation items */
            margin-bottom: 10px;
            /* For wrapped items */
        }

        .footer-nav ul li a {
            color: #fff;
            text-decoration: none;
            font-weight: bold;
            transition: color 0.3s ease;
            /* Smooth hover effect */
        }

        .footer-nav ul li a:hover {
            color: #d1d1d1;
            /* Lighter color on hover */
        }

        /* Contact Information */
        .contact-info {
            margin-bottom: 20px;
            /* Space below contact info */
        }

        .contact-info p {
            margin-bottom: 8px;
            display: flex;
            /* For aligning icon/number */
            align-items: center;
            /* Vertically center */
            justify-content: flex-end;
            /* Align content to the right */
            gap: 5px;
            /* Space between elements within the paragraph */
        }

        .contact-info p a {
            color: #fff;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .contact-info p a:hover {
            color: #d1d1d1;
        }

        .contact-info .business-support {
            font-size: 15px;
        }

        .contact-info .contact-ciputra-life {
            font-size: 15px;
        }

        .contact-info .email {
            font-size: 14px;
        }

        /* Copyright */
        .copyright {
            font-size: 12px;
            opacity: 0.7;
            margin-top: 10px;
            /* Space above copyright */
        }

        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .footer-content {
                flex-direction: column;
                /* Stack sections vertically on smaller screens */
                align-items: center;
                /* Center items when stacked */
                text-align: center;
                /* Center text for both sections */
            }

            .footer-left,
            .footer-right {
                padding-right: 0;
                /* Remove padding */
                min-width: unset;
                /* Remove min-width constraints */
                width: 100%;
                /* Take full width */
            }

            .footer-left {
                margin-bottom: 30px;
                /* Space between stacked sections */
            }

            .footer-right {
                align-items: center;
                /* Center items when stacked */
                text-align: center;
                /* Center text */
            }

            .footer-nav ul {
                justify-content: center;
                /* Center navigation links */
                margin-bottom: 20px;
            }

            .footer-nav ul li {
                margin: 0 10px;
                /* Adjust spacing for stacked nav */
                margin-bottom: 10px;
            }

            .contact-info p {
                justify-content: center;
                /* Center contact info */
            }
        }

        @media (max-width: 480px) {
            .footer {
                padding: 30px 0;
            }

            .footer-left .company-name {
                font-size: 16px;
            }

            .footer-nav ul li {
                margin: 0 8px;
            }
        }

        /* Re-included and adjusted positioning for the "Lanjutkan" button as per image_a96b15.jpg */
        .button-lanjutkan {
            background-color: #0C8160;
            color: white;
            padding: 8px 18px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            /* Position relative to the nearest positioned ancestor (in this case, the .page or a wrapper around content if preferred) */
            position: absolute;
            /* Changed to absolute to position it just above the footer */
            right: 20mm;
            /* Aligned with content-area padding */
            bottom: 60mm;
            /* Adjust this value to place it above the footer */
            transform: translateY(-50%);
            /* For vertical centering if needed, but 'bottom' might be more direct */
            font-size: 13px;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
            white-space: nowrap;
        }

        /* Adjusted margin-bottom for last content area to make space for the button */
        .content-area-with-button {
            padding-bottom: 70px;
            /* Make space for the button */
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

    <footer class="footer">
        <div class="footer-content">
            <div class="footer-left">
                <p class="powered-by">Powered By:</p>
                <h3 class="company-name">PT. Asuransi Ciputra Indonesia</h3>
                <p class="address">DBS Bank Tower Lt. 14, Ciputra World 1</p>
                <p class="address">Jl. Prof. Dr. Satrio Kav 3-5, Jakarta Selatan, DKI, Jakarta 12940</p>
                <p class="licensing">PT. Asuransi Ciputra Indonesia berizin dan diawasi oleh Otoritas Jasa Keuangan</p>
            </div>
            <div class="footer-right">
                <nav class="footer-nav">
                    <ul>
                        <li><a href="#">BERANDA</a></li>
                        <li><a href="#">PELUANG</a></li>
                        <li><a href="#">PROGRAM</a></li>
                        <li><a href="#">TENTANG KAMI</a></li>
                        <li><a href="#">PRIVASI & KEBIJAKAN</a></li>
                    </ul>
                </nav>
                <div class="contact-info">
                    <p class="business-support">Business Support 📞 <a href="tel:081911600234">0819 1160 0234</a></p>
                    <p class="contact-ciputra-life">Kontak Ciputra Life 📞 <a href="tel:1500239">1500 239</a> | Whatsapp
                        📱 <a href="https://wa.me/628170299990" target="_blank">0817 0299 990</a> 🇮🇩</p>
                    <p class="email"><a href="mailto:nossoloch@ciputralife.com">nossoloch@ciputralife.com</a></p>
                </div>
                <p class="copyright">© 2025 Ciputra Life. All Rights Reserved</p>
            </div>
        </div>
    </footer>
</body>

</html>
