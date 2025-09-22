{{-- resources/views/pdf/partials/title-banner.blade.php --}}
{{-- Header diagonal Ciputra Life (DOMPDF-safe, versi "dipotong putih") --}}
<style>
  /* ===== Konstanta gampang di-tune ===== */
  /* Lebar blok hijau & panjang diagonal */
  /* Sesuaikan  --green-w  dan --diag-w  sampai identik dengan contoh */
  :root{
    --header-h: 68pt;   /* tinggi bar utama */
    --green-w: 78%;     /* lebar blok hijau */
    --diag-w : 135pt;   /* panjang diagonal (lebar segitiga putih pemotong) */
  }

  .pdf-header{
    position: fixed;
    left: 0; right: 0; top: 0;
    height: 80pt;               /* total tinggi header */
    z-index: 5;
  }

  /* Bar dasar putih penuh */
  .pdf-header .bar{
    position:absolute; inset: 0 auto auto 0;
    right:0; top:0; height: var(--header-h);
    background:#ffffff;
  }

  /* Blok hijau kiri */
  .pdf-header .bar-left{
    position:absolute; left:0; top:0;
    width: var(--green-w); height: var(--header-h);
    background:#0C8160;
    z-index: 1;
  }

  /* SEGITIGA PUTIH pemotong (membuat diagonal turun) */
  .pdf-header .cut{
    position:absolute; top:0;
    /* letakkan tepat di tepi kanan blok hijau */
    left: calc(var(--green-w));
    width:0; height:0;
    /* segitiga mengarah ke kanan-bawah: sisi miring turun dari atas kiri ke tengah bawah */
    border-left: var(--diag-w) solid #ffffff;  /* warna pemotong = putih */
    border-top:  var(--header-h) solid transparent;
    z-index: 2; /* di atas hijau */
  }

  /* Logo kanan */
  .pdf-header .logo{
    position:absolute; right:28pt; top:16pt;
    height:26pt; width:auto; z-index: 3;
  }

  /* Judul di area hijau */
  .pdf-header .title-wrap{
    position:absolute; left:28pt; top:14pt; right:35%;
    color:#fff; font-family: DejaVu Sans, Arial, sans-serif; z-index: 3;
  }
  .pdf-header .title{ margin:0 0 2pt 0; font-weight:700; font-size:11pt; letter-spacing:.2pt; }
  .pdf-header .subtitle{ margin:0; font-weight:600; font-size:9.5pt; opacity:.95; }

  /* Garis bawah header */
  .pdf-header .underline{
    position:absolute; left:0; right:0; top: var(--header-h);
    height:1px; background:#e5e7eb;
    z-index: 0;
  }

  /* Spacer supaya konten tidak ketimpa header (match @page margin-top) */
  .pdf-header-spacer{ height:96pt; }
</style>

<div class="pdf-header">
  <div class="bar"></div>
  <div class="bar-left"></div>

  {{-- segitiga putih pemotong --}}
  <div class="cut"></div>

  <div class="title-wrap">
    <p class="title">{{ $title ?? 'Form Pengisian Questionnaire' }}</p>
    <p class="subtitle">{{ $subtitle ?? 'Asuransi Ciputra Indonesia' }}</p>
  </div>

  <img class="logo" src="{{ $logoPath ?? public_path('assets/images/logo.png') }}" alt="Ciputra Life">

  <div class="underline"></div>
</div>
