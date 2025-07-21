<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>PDF Questionnaire</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            color: #333;
            background: #fff;
            margin: 0;
            padding: 0;
        }

        .hero {
            background-image: url('assets/images/meeting.jpg');
            background-size: cover;
            background-position: center;
            height: 200px;
            position: relative;
            color: white;
        }

        .hero-overlay {
            background: rgba(0, 0, 0, 0.4);
            height: 100%;
            width: 100%;
            padding: 20px 40px;
            box-sizing: border-box;
            display: flex;
            align-items: center;
        }

        .container {
            padding: 40px;
        }

        .banner {
            position: relative;
            overflow: hidden;
            background: white;
            border: 1px solid #ccc;
        }

        .banner-bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
        }

        .banner-content {
            position: relative;
            z-index: 1;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
        }

        .banner-content img {
            height: 40px;
        }

        .primary {
            color: #0C8160;
        }

        .border-line {
            border: 2px solid #17576E;
            border-radius: 4px;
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
        }

        footer {
            background: #17576E;
            color: white;
            padding: 40px;
            font-size: 11px;
        }

        .footer-columns {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
        }

        .footer-left,
        .footer-right {
            width: 48%;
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
            cursor: pointer;
        }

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
    </style>
</head>

<body>

    <!-- Hero Section -->
    <div class="hero">
        <div class="hero-overlay">
            <div>
                <h1 style="font-size: 24px; font-weight: bold;">Questionnaire</h1>
                <p style="margin-top: 10px; max-width: 500px;">
                    Selamat datang di Questionnaire Asuransi Ciputra Life! Temukan solusi perlindungan terbaik dengan
                    menjawab beberapa pertanyaan sederhana.
                </p>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <!-- Header Box -->
        <div class="banner">
            <div class="banner-content">
                <p style="color: white; font-size: 14px; font-weight: bold;">
                    Form Pengisian Questionnaire<br />
                    Asuransi Ciputra Indonesia
                </p>
                <img src="assets/images/logo.png" alt="Logo">
            </div>
        </div>

        <!-- Informational Text -->
        <p class="primary mt-6 mb-2"><strong>Program yang Anda ambil membutuhkan tambahan kelengkapan informasi berikut
                ini:</strong></p>
        <ul class="mb-4">
            <li>1. Konfirmasi Data Kesehatan</li>
            <li>2. Persetujuan terkait Pinjaman Premi Otomatis</li>
        </ul>

        <div class="border-line"></div>

        <h2 class="primary mt-6 mb-3">Proses 1: Questionnaire Asuransi Ciputra Indonesia</h2>

        <!-- Dynamic Question Loop -->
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
                        <div class="input-text">{{ $answer }}</div>
                    @break

                    @case('2')
                        <div class="input-text">{{ \Carbon\Carbon::parse($answer)->translatedFormat('d F Y') }}</div>
                    @break

                    @case('3')
                        <div class="input-text">{{ $answer }}</div>
                    @break

                    @case('4')
                        @php
                            $options = is_array($answer) ? $answer : json_decode($answer, true);
                        @endphp
                        <div class="checkbox-group">
                            @foreach ($options as $opt)
                                <label>
                                    <input type="checkbox" {{ !empty($opt['selected']) ? 'checked' : '' }}>
                                    {{ $opt['option_text'] ?? '-' }}
                                </label>
                            @endforeach
                        </div>
                    @break

                    @case('5')
                        <div class="radio-group">
                            <label><input type="radio" {{ in_array($lowerAnswer, ['ya', 'yes']) ? 'checked' : '' }}>
                                Ya</label>
                            <label><input type="radio" {{ in_array($lowerAnswer, ['tidak', 'no']) ? 'checked' : '' }}>
                                Tidak</label>
                        </div>
                    @break

                    @case('6')
                        @if (is_array($answer))
                            <ul>
                                @foreach ($answer as $key => $val)
                                    <li><strong>{{ $key }}</strong>: {{ is_array($val) ? implode(', ', $val) : $val }}
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <div class="input-text">{{ $answer }}</div>
                        @endif
                    @break

                    @case('7')
                        <div class="radio-group">
                            <label><input type="radio" {{ $lowerAnswer === 'yes' ? 'checked' : '' }}> Ya</label>
                            <label><input type="radio" {{ $lowerAnswer === 'no' ? 'checked' : '' }}> Tidak</label>
                        </div>
                        @if (isset($item['nested']))
                            <div style="margin-left: 20px;">
                                @foreach ($item['nested'] as $nestedItem)
                                    <p><strong>- {{ $nestedItem['question'] ?? '-' }}</strong></p>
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
        <p class="mt-8">
            Dengan ini Saya <strong>MENYATAKAN</strong> bahwa Saya telah membaca dan memahami informasi serta telah
            menjawab seluruh pertanyaan dengan lengkap dan jujur. Penanggung berhak membatalkan polis jika jawaban tidak
            sesuai kondisi yang sebenarnya.
        </p>
        <div class="mt-2">
            <input type="checkbox" checked> Setuju
        </div>

        <div class="border-line"></div>

        <h2 class="primary mt-6 mb-2">Proses 2: Persetujuan terkait Ketentuan Pinjaman Premi Otomatis</h2>
        <p>
            Dengan ini Saya <strong>MENYATAKAN</strong> bahwa Saya telah membaca, memahami informasi dan menyetujui
            ketentuan yang berlaku.
        </p>
    </div>

    <!-- Footer -->
    <footer>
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
    </footer>

</body>

</html>
