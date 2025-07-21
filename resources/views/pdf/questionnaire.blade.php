<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <title>PDF Questionnaire</title>
    <style>
        @page {
            margin: 20mm;
        }

        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 12px;
            color: #333;
            margin: 0;
            padding: 0;
            background: #fff;
        }

        .container {
            padding: 30px 40px;
        }

        .banner {
            background: #17576E;
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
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

        .footer {
            background: #17576E;
            color: white;
            padding: 30px 40px;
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

        .hero {
            position: relative;
            width: 100%;
            height: 360px;
            overflow: hidden;
        }

        .hero img {
            position: absolute top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: 0;
        }

        .hero-overlay {
            position: relative;
            z-index: 1;
            background: rgba(0, 0, 0, 0.5);
            /* layer gelap di atas gambar */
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

        .hero-alt {
            width: 100%;
            height: 360px;
            background-image: url('{{ public_path('assets/images/meeting.jpg') }}'); /* sesuaikan path jika pakai Laravel public_path */
            /* sesuaikan path jika pakai Laravel public_path */
            background-size: cover;
            background-position: center;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .hero-alt::before {
            content: "";
            position: absolute;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
        }

        .hero-overlay {
            position: relative;
            z-index: 2;
            text-align: center;
            padding: 1.5rem;
            max-width: 700px;
        }
    </style>
</head>

<body>

    <!-- Hero Section -->
    <div class="hero-alt">
        <div class="hero-overlay">
            <h1>Questionnaire</h1>
            <p>Selamat datang di Questionnaire Asuransi Ciputra Life! Temukan solusi perlindungan terbaik dengan
                menjawab beberapa pertanyaan sederhana.</p>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <!-- Header Box -->
        <div class="banner">
            <p style="font-size: 14px; font-weight: bold; margin: 0;">
                Form Pengisian Questionnaire<br />Asuransi Ciputra Indonesia
            </p>
            <img src="{{ public_path('assets/images/logo.png') }}" alt="Logo" style="height: 40px;">
        </div>

        <p class="primary mt-6 mb-2"><strong>Program yang Anda ambil membutuhkan tambahan kelengkapan informasi berikut
                ini:</strong></p>
        <ul class="mb-4">
            <li>1. Konfirmasi Data Kesehatan</li>
            <li>2. Persetujuan terkait Pinjaman Premi Otomatis</li>
        </ul>

        <div class="border-line"></div>

        <h2 class="primary mt-6 mb-3">Proses 1: Questionnaire Asuransi Ciputra Indonesia</h2>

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
                                <label><input type="checkbox" {{ !empty($opt['selected']) ? 'checked' : '' }}>
                                    {{ $opt['option_text'] ?? '-' }}</label>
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
    <div class="footer">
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
