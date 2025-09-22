{{-- resources/views/pdf/layouts/base.blade.php --}}
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>{{ $title ?? 'PDF Questionnaire' }}</title>

    {{-- CSS utama --}}
    <link rel="stylesheet" href="{{ public_path('css/pdf.css') }}">
    <link rel="stylesheet" href="{{ public_path('css/pdf2.css') }}">

    <style>
        /* Named pages untuk footer berbeda per halaman */
        .page.page-1 {
            page: p1;
        }

        .page.page-2 {
            page: p2;
        }

        @page p1 {
            background-image: url('{{ public_path('assets/images/footer-image-page-1.png') }}');
            background-repeat: no-repeat;
            background-position: left bottom;
            background-size: 100% auto;
            margin: 24pt 28pt 110pt 28pt;
            /* padding space utk footer */
        }

        @page p2 {
            background-image: url('{{ public_path('assets/images/footer-image-page-2.png') }}');
            background-repeat: no-repeat;
            background-position: left bottom;
            background-size: 100% auto;
            margin: 24pt 28pt 110pt 28pt;
        }

        /* Badge nomor halaman (posisi tetap) */
        .page-footerbar .count {
            width: 160pt;
            height: 85pt;
            position: absolute;
            right: 0;
            bottom: 0;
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
