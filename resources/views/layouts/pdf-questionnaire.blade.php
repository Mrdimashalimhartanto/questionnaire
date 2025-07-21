<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'PDF Questionnaire')</title>

    {{-- Import CSS khusus PDF --}}
    @stack('before-style')
    @include('includes.style')
    @stack('after-style')

</head>

<body>
    <div class="page">

        @include('pdf.questionnaire')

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
