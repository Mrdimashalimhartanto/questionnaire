<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>@yield('title', 'PDF')</title>

  {{-- Untuk DOMPDF, pakai public_path agar aman --}}
  <link rel="stylesheet" href="{{ public_path('css/questionnaire-pdf.css') }}">

  <style>
    /* Minimal essentials kalau belum punya file CSS-nya */
    @page { size: A4; margin: 0; }
    html, body { height: 100%; }
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10.5pt; line-height: 1.45; }

    /* Satu halaman */
    .page {
      position: relative;
      width: 100%;
      min-height: 297mm;       /* A4 height */
      padding: 28pt 28pt calc(28pt + var(--footer-h, 0));
      box-sizing: border-box;
      display: block;
    }

    /* page break per-halaman */
    .page + .page { page-break-before: always; }

    /* Contoh footer absolut opsional di tiap halaman */
    .footer-abs, .footer-abs-2 {
      position: absolute; left: 0; right: 0; bottom: 0;
      padding: 0 28pt 14pt;
      text-align: center;
    }

    /* Elemen utilitas */
    .container { max-width: 540pt; margin: 0 auto; }
    .full-width { width: 100%; display: block; }
    .question-title { font-weight: 700; margin: 0 0 10pt; }
    .no-page-break { page-break-inside: avoid; }
    .image-and-text { display: inline-flex; align-items: center; gap: 8pt; }
    .approve-icon { width: 16pt; height: 16pt; object-fit: contain; }
    .box { border: 1px solid #ddd; padding: 8pt; border-radius: 4pt; }
  </style>

  @stack('head')
</head>
<body>
  @yield('body')
</body>
</html>
