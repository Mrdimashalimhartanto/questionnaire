{{-- resources/views/pdf/layouts/base.blade.php --}}
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>{{ $title ?? 'PDF Questionnaire' }}</title>

    {{-- CSS utama --}}
    <style>
        html,
        body {
            margin: 0;
            padding: 0;
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 11pt
        }

        .page {
            page-break-after: always;
            position: relative;
            /* ruang untuk footer bar */
            padding: 24pt 28pt 110pt 28pt;
        }

        .page:last-child {
            page-break-after: auto
        }

        .page-full img.full-width {
            width: 100%;
            height: auto;
            display: block
        }

        .banner-wrapper {
            max-width: 90%;
            margin: 0 auto;
            padding-top: 12pt
        }

        .banner-wrapper .full-width {
            width: 100% !important;
            height: auto !important;
            display: block
        }

        .container {
            width: 100%
        }

        .divider {
            margin: 10pt 0;
            border-top: 2px solid #0C8160
        }

        .question-title {
            color: #0C8160;
            font-weight: 700;
            font-size: 13pt;
            margin: 8pt 0
        }

        .box {
            border: 1px solid #ddd;
            padding: 8pt;
            border-radius: 4pt;
            margin: 4pt 0
        }

        .q-answers {
            display: flex;
            flex-wrap: wrap;
            gap: 10pt;
            margin: 4pt 0
        }

        .radio-label {
            display: inline-flex;
            align-items: center;
            gap: 6pt
        }

        .radio {
            width: 12pt;
            height: 12pt;
            border: 1pt solid #555;
            border-radius: 50%;
            display: inline-block
        }

        .radio.is-checked {
            background: #0C8160
        }

        .radio-text,
        .checkbox-label {
            font-size: 10.5pt
        }

        .image-and-text {
            display: inline-flex;
            align-items: center;
            gap: 6pt;
            margin-top: 6pt
        }

        .approve-icon {
            width: 20pt;
            height: auto
        }

        .declaration {
            margin-top: 10pt
        }

        .declaration-text {
            text-align: justify
        }

        .agree-text {
            margin: 0
        }

        /* ===== FOOTER BAR DINAMIS (tanpa <img>) ===== */
        .page-footerbar {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 85pt;
        }

        .page-footerbar .brand {
            position: absolute;
            left: 28pt;
            bottom: 26pt;
            right: 170pt;
            font-size: 10pt;
            color: #1a1a1a;
        }

        /* badge hijau kanan */
        .page-footerbar .count {
            position: absolute;
            right: 0;
            bottom: 0;
            width: 160pt;
            height: 85pt;
            background: #0C8160;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 16pt;
        }

        .page-footerbar .count:before {
            content: "";
            position: absolute;
            left: -36pt;
            bottom: 0;
            width: 0;
            height: 0;
            border-top: 85pt solid transparent;
            border-right: 36pt solid #0C8160;
        }

        /* === Kustom per halaman (ubah warna/tinggi kalau perlu) === */
        .page.page-1 .page-footerbar .count {
            background: #0C8160;
        }

        .page.page-1 .page-footerbar .count:before {
            border-right-color: #0C8160;
        }

        .page.page-2 .page-footerbar .count {
            background: #0C8160;
        }

        /* ganti kalau mau beda */
        .page.page-2 .page-footerbar .count:before {
            border-right-color: #0C8160;
        }

        .content-foreground {
            position: relative;
            z-index: 10
        }

        ol.custom-ordered {
            margin: 6pt 0 6pt 18pt
        }

        ol.lower-alpha {
            list-style-type: lower-alpha;
            margin: 6pt 0 6pt 22pt
        }

        .no-page-break {
            page-break-inside: avoid
        }

        table {
            width: 100%;
            border-collapse: collapse
        }

        td {
            vertical-align: top;
            padding: 2pt 0
        }
    </style>
</head>

<body>
    @yield('body')

    {{-- Nomor halaman di badge (DOMPDF) --}}
    <script type="text/php">
  if (isset($pdf)) {
      $font = $fontMetrics->get_font("DejaVu Sans", "bold");
      $size = 16;
      $badgeWidth = 160; $badgeHeight = 85;
      $x = $pdf->get_width() - ($badgeWidth / 2) - 10;
      $y = $pdf->get_height() - ($badgeHeight / 2) - 6;
      $color = [1,1,1];
      $pdf->page_text($x, $y, "{PAGE_NUM}", $font, $size, $color);
  }
  </script>
</body>

</html>
