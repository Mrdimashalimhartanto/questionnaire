{{-- resources/views/pdf/layouts/base.blade.php --}}
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>{{ $title ?? 'PDF Questionnaire' }}</title>

    {{-- CSS utama --}}
    <link rel="stylesheet" href="{{ public_path('css/pdf.css') }}">
</head>

<body class="content">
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
