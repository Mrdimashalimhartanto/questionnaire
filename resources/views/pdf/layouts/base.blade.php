<!DOCTYPE html>
<link rel="stylesheet" href="{{ public_path('css/questionnaire-pdf-2.css') }}">
<style>
  /* Minimal safe CSS for DOMPDF */
  html,
  body {
    margin: 0;
    padding: 0;
    font-family: DejaVu Sans, Arial, sans-serif;
    font-size: 11pt;
  }

  .page {
    page-break-after: always;
    position: relative;
    padding: 24pt 28pt 56pt 28pt;
  }

  .page:last-child {
    page-break-after: auto;
  }


  /* Hero + title banner wrappers */
  .page-full img.full-width {
    width: 100%;
    height: auto;
    display: block;
  }

  .banner-wrapper {
    max-width: 90%;
    margin: 0 auto;
    padding-top: 12pt;
  }

  .banner-wrapper .full-width {
    width: 100% !important;
    height: auto !important;
    display: block;
  }


  .container {
    width: 100%;
  }

  .divider {
    margin: 10pt 0;
    border-top: 2px solid #0C8160;
  }

  .question-title {
    color: #0C8160;
    font-weight: bold;
    font-size: 13pt;
    margin: 8pt 0;
  }

  .box {
    border: 1px solid #ddd;
    padding: 8pt;
    border-radius: 4pt;
    margin: 4pt 0;
  }


  .q-answers {
    display: flex;
    flex-wrap: wrap;
    gap: 10pt;
    margin: 4pt 0;
  }

  .radio-label {
    display: inline-flex;
    align-items: center;
    gap: 6pt;
  }

  .radio {
    width: 12pt;
    height: 12pt;
    border: 1pt solid #555;
    border-radius: 50%;
    display: inline-block;
  }

  .radio.is-checked {
    background: #0C8160;
  }

  .radio-text {
    font-size: 10.5pt;
  }


  .checkbox-label {
    font-size: 10.5pt;
  }


  .image-and-text {
    display: inline-flex;
    align-items: center;
    gap: 6pt;
    margin-top: 6pt;
  }

  .approve-icon {
    width: 20pt;
    height: auto;
  }


  .declaration {
    margin-top: 10pt;
  }

  .declaration-text {
    text-align: justify;
  }

  .agree-text {
    margin: 0;
  }


  /* Footer background per page using absolutely positioned <img> (more reliable than @page named pages in dompdf) */
  .footer-bg {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    width: 100%;
    height: auto;
    z-index: 0;
  }

  .content-foreground {
    position: relative;
    z-index: 10;
  }


  /* Ordered list styles */
  ol.custom-ordered {
    margin: 6pt 0 6pt 18pt;
  }

  ol.lower-alpha {
    list-style-type: lower-alpha;
    margin: 6pt 0 6pt 22pt;
  }


  /* Avoid breaking specific blocks */
  .no-page-break {
    page-break-inside: avoid;
  }

  table {
    width: 100%;
    border-collapse: collapse;
  }

  td {
    vertical-align: top;
    padding: 2pt 0;
  }
</style>
@stack('styles')
</head>

<body>
  @yield('body')
</body>

</html>