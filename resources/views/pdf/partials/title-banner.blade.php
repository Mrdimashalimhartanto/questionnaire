{{-- resources/views/pdf/partials/title-banner.blade.php --}}
{{-- Header diagonal Ciputra Life (DOMPDF-safe) --}}
<style>
    /* ===== Header khusus (aman untuk DOMPDF) ===== */
    .pdf-header {
        position: fixed;
        left: 0;
        right: 0;
        top: 0;
        height: 80pt;
        /* tinggi header */
        z-index: 5;
    }

    .pdf-header .bar {
        position: absolute;
        left: 0;
        top: 0;
        right: 0;
        height: 68pt;
        background: #ffffff;
    }

    .pdf-header .bar-left {
        position: absolute;
        left: 0;
        top: 0;
        width: 78%;
        height: 68pt;
        background: #0C8160;
    }

    .pdf-header .diag {
        position: absolute;
        top: 0;
        right: 22%;
        /* 100% - 78% = 22% */
        width: 0;
        height: 0;
        border-top: 68pt solid transparent;
        border-left: 115pt solid #0C8160;
        /* panjang diagonal */
        border-bottom: 0 solid transparent;
    }

    .pdf-header .logo {
        position: absolute;
        right: 28pt;
        top: 16pt;
        height: 26pt;
        width: auto;
    }

    .pdf-header .title-wrap {
        position: absolute;
        left: 28pt;
        top: 14pt;
        right: 35%;
        color: #fff;
        font-family: DejaVu Sans, Arial, sans-serif;
    }

    .pdf-header .title {
        margin: 0 0 2pt 0;
        font-weight: 700;
        font-size: 11pt;
        letter-spacing: .2pt;
    }

    .pdf-header .subtitle {
        margin: 0;
        font-weight: 600;
        font-size: 9.5pt;
        opacity: .95;
    }

    .pdf-header .underline {
        position: absolute;
        left: 0;
        right: 0;
        top: 68pt;
        height: 1px;
        background: #e5e7eb;
    }

    /* ===== Konten spacer agar tidak ketutup header =====
     Pakai di layout utama tepat setelah include() partial ini */
    .pdf-header-spacer {
        height: 96pt;
    }

    /* selaras dengan @page margin-top di layout */
</style>

<div class="pdf-header">
    <div class="bar"></div>
    <div class="bar-left"></div>
    <div class="diag"></div>

    <div class="title-wrap">
        <p class="title">{{ $title ?? 'Form Pengisian Questionnaire' }}</p>
        <p class="subtitle">{{ $subtitle ?? 'Asuransi Ciputra Indonesia' }}</p>
    </div>

    <img class="logo" src="{{ $logoPath ?? public_path('assets/images/ciputra-life.png') }}" alt="Ciputra Life" />

    <div class="underline"></div>
</div>
