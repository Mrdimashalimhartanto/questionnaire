{{-- resources/views/pdf/layouts/base.blade.php --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>@yield('title', 'Questionnaire PDF')</title>
    <style>
        @page { size: A4; margin: 0; }
        :root{
            --fs-body:10.5pt; --fs-small:10pt; --fs-title:12pt; --lh-body:1.45;
            --pad-left:28pt; --pad-right:28pt; --content-max:540pt;
            --footer1-h:70pt; --footer2-h:70pt;
            --radio-size:11pt; --radio-icon-text-gap:6pt; --radio-choice-gap:24pt;
            --answers-pt:8pt; --answers-pb:16pt;
        }
        *{ box-sizing:border-box; }
        html,body{ height:100%; }
        body{
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: var(--fs-body);
            line-height: var(--lh-body);
            color:#111; margin:0; background:#fff;
        }
        .page{
            position: relative;
            min-height: calc(100vh - 0);
            padding-left: var(--pad-left);
            padding-right: var(--pad-right);
            padding-top: 24pt;
            padding-bottom: 24pt;
            width: 100%;
            max-width: 100%;
        }
        .container{ max-width: var(--content-max); margin: 0 auto; }
        .question{ margin-bottom: 14pt; page-break-inside: avoid; }
        .question p{ margin: 0 0 6pt 0; }
        .question-title{
            color:#0C8160; font-weight:bold; font-size: var(--fs-title);
            border-top:2px solid #0C8160; padding-top:8pt; margin:0 0 10pt 0;
        }
        .box{
            border:1px solid #ddd; padding:8pt 10pt; border-radius:6pt;
            background:#fafafa;
        }
        .q-answers{
            display:flex; flex-wrap:wrap; gap: var(--radio-choice-gap);
            padding-top: var(--answers-pt); padding-bottom: var(--answers-pb);
        }
        .radio-label{ display:inline-flex; align-items:center; gap: var(--radio-icon-text-gap); }
        .radio{
            width: var(--radio-size); height: var(--radio-size);
            border: 1pt solid #888; border-radius: 50%; display:inline-block;
        }
        .radio.is-checked{ background:#0C8160; border-color:#0C8160; }
        .checkbox-label{ display:inline-flex; align-items:center; gap:8pt; }
        .checkbox-label input{ width:11pt; height:11pt; }
        table{ width:100%; border-collapse: collapse; }
        td{ padding:2pt 0; vertical-align: top; }
        .no-page-break{ page-break-inside: avoid; }
        .page-break{ page-break-before: always; }
        /* Header/Footer opsional (gambar) */
        .header, .footer{ position: fixed; left:0; right:0; }
        .header{ top:0; }
        .footer{ bottom:0; }
        .footer img{ width:100%; height:auto; }
    </style>
    @stack('styles')
</head>
<body>
    {{-- contoh footer global (opsional):
    <div class="footer">
        <img src="{{ public_path('assets/images/footer.png') }}" alt="footer">
    </div>
    --}}

    <div class="page">
        <div class="container">
            @yield('content')
        </div>
    </div>
    @stack('scripts')
</body>
</html>
