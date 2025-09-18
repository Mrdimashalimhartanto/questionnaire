<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>@yield('title','PDF')</title>

  <link rel="stylesheet" href="{{ public_path('css/questionnaire-pdf-2.css') }}">

  <style>
    /* A4 tanpa margin printer */
    @page { size: A4; margin: 0; }

    /* Reset */
    html, body { height: 100%; }
    body {
      margin: 0; /* penting: jangan ada margin body */
      font-family: DejaVu Sans, Arial, sans-serif;
      font-size: 10.5pt; line-height: 1.45;
    }

    /* SATU halaman fix height (padding sudah dihitung karena border-box) */
    .page {
      position: relative;
      width: 210mm;
      height: 297mm;           /* <- ganti dari min-height ke height */
      box-sizing: border-box;
      padding: 12mm 12mm calc(12mm + var(--footer-h, 0mm));
      display: block;
      overflow: hidden;        /* cegah spill bikin page baru */
    }

    /* Page break antar .page saja */
    .page + .page { page-break-before: always; }

    /* Footer absolut (tinggi DIKONTROL) */
    .footer-abs, .footer-abs-2 {
      position: absolute; left: 0; right: 0; bottom: 0;
      padding: 0 12mm 6mm;
      text-align: center;
    }

    /* Utilitas */
    .container { max-width: 180mm; margin: 0 auto; } /* 210-2*15 kira-kira */
    .full-width { width: 100%; display: block; }

    /* Batasi tinggi gambar agar tidak mendorong konten */
    img.full-width { max-height: 260mm; object-fit: contain; }
    .footer-abs img, .footer-abs-2 img { max-height: 18mm; width: 100%; object-fit: contain; }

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
