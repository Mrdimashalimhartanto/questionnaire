<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'PDF Questionnaire')</title>

    {{-- Import CSS khusus PDF --}}
    <link rel="stylesheet" href="{{ asset('css/pdf-questionnaire.css') }}" />

    {{-- Jika pakai DOMPDF, gunakan style inline atau @stack --}}
    <style>
        @page {
            margin: 0;
            size: A4;
        }

        body {
            font-family: "Poppins", Arial, sans-serif;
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
            background-image: url("https://images.unsplash.com/photo-1515378791036-0648a3ef77b2?q=80&w=1170");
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
            background: linear-gradient(to right, #17576e, #7cbdad);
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
        }

        .content-area {
            padding: 0 20mm;
        }

        .primary-color {
            color: #0c8160;
        }

        .section-divider {
            border-top: 2px solid #17576e;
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
            margin: 5px 0 10px;
        }

        ul li {
            margin-bottom: 3px;
        }

        ol {
            padding-left: 20px;
            margin: 5px 0 10px;
        }

        ol li {
            margin-bottom: 5px;
        }

        .declaration-text {
            text-align: justify;
            margin-top: 30px;
            margin-bottom: 15px;
        }

        .declaration-text ol {
            list-style-type: decimal;
            margin-left: 20px;
        }

        .declaration-text ol li ol {
            list-style-type: lower-alpha;
            margin-left: 20px;
        }

        .declaration-text ol li ol li ol {
            list-style-type: lower-roman;
            margin-left: 20px;
        }

        .checkbox-consent {
            margin-top: 10px;
            margin-bottom: 20px;
        }

        .footer {
            background: linear-gradient(to right, #17576e, #7cbdad);
            color: white;
            padding: 20px 20mm;
            font-size: 10px;
            position: relative;
            width: 100%;
            box-sizing: border-box;
            page-break-before: avoid;
        }

        .footer-columns {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
        }

        .footer-left,
        .footer-right {
            width: 49%;
        }

        .footer-left p,
        .footer-right p {
            margin: 0 0 3px;
        }

        .footer-menu {
            list-style: none;
            padding: 0;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-bottom: 8px;
            flex-wrap: wrap;
        }

        .footer-menu li {
            text-decoration: underline;
        }

        .content-area-with-button {
            padding-bottom: 70px;
        }

        .button-lanjutkan {
            background-color: #0c8160;
            color: white;
            padding: 8px 18px;
            border: none;
            border-radius: 4px;
            font-size: 13px;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
            position: absolute;
            right: 20mm;
            bottom: 60mm;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
            white-space: nowrap;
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

    @stack('styles')
</head>

<body>
    <div class="page">
        @yield('content')
    </div>

    <div class="footer">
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
