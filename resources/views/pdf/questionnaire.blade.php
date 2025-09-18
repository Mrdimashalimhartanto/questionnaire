<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>PDF Questionnaire</title>
    <link rel="stylesheet" href="{{ public_path('css/questionnaire-pdf-2.css') }}">
    <style>
        @page {
            size: A4;
            margin: 0;
        }

        :root {
            --pad-x: 28pt;
            --pad-top: 24pt;
            --footer1-h: 72pt;
            /* tinggi footer page 1 */
            --footer2-h: 72pt;
            /* tinggi footer page 2 */
        }

        .page {
            position: relative;
            min-height: 842pt;
            /* A4 portrait */
            padding: var(--pad-top) var(--pad-x) calc(var(--footer-h, 0pt) + 16pt) var(--pad-x);
            page-break-after: always;
            box-sizing: border-box;
        }

        .page:last-of-type {
            page-break-after: auto;
        }

        .p1 {
            --footer-h: var(--footer1-h);
        }

        .p2 {
            --footer-h: var(--footer2-h);
        }

        .container {
            max-width: 540pt;
            margin: 0 auto;
        }

        .full-width {
            width: 100%;
            display: block;
        }

        .banner-wrapper {
            padding: var(--pad-top) var(--pad-x);
        }

        .footer-abs {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            padding: 0 var(--pad-x);
        }

        .footer-abs img {
            width: 100%;
            height: auto;
            display: block;
        }

        /* util */
        .divider {
            height: 2px;
            background: #0C8160;
            margin: 12pt 0;
        }

        .question-title {
            color: #0C8160;
            font-weight: 700;
            font-size: 12pt;
            margin: 8pt 0;
        }

        .box {
            border: 1px solid #ccc;
            padding: 8pt;
            border-radius: 4pt;
        }

        .q-answers {
            display: flex;
            flex-wrap: wrap;
            gap: 12pt;
            padding: 6pt 0;
        }

        .radio-label {
            display: inline-flex;
            align-items: center;
            gap: 6pt;
        }

        .radio {
            width: 11pt;
            height: 11pt;
            border: 1pt solid #333;
            border-radius: 50%;
            display: inline-block;
        }

        .radio.is-checked {
            background: #000;
        }

        .image-and-text {
            display: flex;
            align-items: center;
            gap: 8pt;
        }

        .approve-icon {
            width: 18pt;
            height: auto;
        }

        .no-page-break {
            page-break-inside: avoid;
        }
    </style>
</head>

<body>

    {{-- COVER (opsional). Hapus blok ini jika tak dipakai --}}
    <div class="page" style="padding:0; --footer-h:0;">
        <img class="full-width" src="{{ public_path('assets/images/banner-questionnaire.png') }}" alt="Hero Banner">
    </div>

    {{-- Halaman 1 --}}
    @include('pdf.page-1', ['answers' => $answers])

    {{-- Halaman 2 --}}
    @include('pdf.page-2')

    {{-- Halaman 3 (TnC/Declaration) --}}
    @include('pdf.tnc')

</body>

</html>
