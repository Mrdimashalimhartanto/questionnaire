<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Jawaban Questionnaire</title>
    {{-- <link rel="stylesheet" href="{{ public_path('css/questionnaire-answers.css') }}"> --}}

    <style>
        /* ====== RESET & BASE ====== */
        @page {
            margin: 24pt 28pt 36pt 28pt;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 11pt;
            line-height: 1.4;
            color: #222;
        }

        h1,
        h2,
        h3 {
            margin: 0;
        }

        /* ====== HEADER: HERO ====== */
        .hero {
            width: 100%;
            border-radius: 8pt;
            overflow: hidden;
            margin-bottom: 14pt;
            page-break-inside: avoid;
            border: 1pt solid #e5e7eb;
        }

        .hero-wrap {
            position: relative;
            width: 100%;
            height: 160pt;
            background: #111827;
        }

        .hero-img {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .hero-overlay {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, .35);
        }

        .hero-content {
            position: absolute;
            left: 24pt;
            right: 24pt;
            bottom: 22pt;
            color: #fff;
        }

        .hero-title {
            font-size: 22pt;
            font-weight: 800;
            margin: 0 0 6pt 0;
            letter-spacing: .3pt;
        }

        .hero-desc {
            font-size: 10.5pt;
            color: #f3f4f6;
            margin: 0;
            max-width: 520pt;
        }

        /* ====== HEADER: TITLE BANNER ====== */
        .title-banner {
            width: 100%;
            border: 1pt solid #e5e7eb;
            border-radius: 8pt;
            overflow: hidden;
            margin-bottom: 14pt;
            page-break-inside: avoid;
        }

        .title-table {
            width: 100%;
            border-collapse: collapse;
        }

        .title-cell-left {
            background: #0f9b6b;
            color: #fff;
            padding: 14pt 16pt;
            vertical-align: middle;
            position: relative;
        }

        .title-main {
            font-size: 12.5pt;
            font-weight: 700;
            margin: 0 0 4pt 0;
        }

        .title-sub {
            font-size: 10pt;
            margin: 0;
            opacity: .95;
        }

        .title-cell-right {
            background: #fff;
            padding: 10pt 14pt;
            text-align: right;
            vertical-align: middle;
            white-space: nowrap;
            position: relative;
        }

        .title-tri {
            position: absolute;
            left: -22pt;
            top: 0;
            width: 0;
            height: 0;
            border-top: 22pt solid transparent;
            border-bottom: 22pt solid transparent;
            border-left: 22pt solid #0f9b6b;
        }

        .brand-logo {
            height: 22pt;
        }

        /* ====== INTRO BOX (opsional) ====== */
        .intro {
            border: 1pt solid #e5e7eb;
            background: #f9fafb;
            border-radius: 8pt;
            padding: 12pt 14pt;
            page-break-inside: avoid;
            margin-bottom: 12pt;
            color: #374151;
            font-size: 10.5pt;
        }

        /* ====== LAYOUT KONTEN ====== */
        .doc-title {
            font-size: 14pt;
            font-weight: 700;
            letter-spacing: .2pt;
            margin-bottom: 10pt;
        }

        .doc-subtitle {
            font-size: 10pt;
            color: #666;
            margin-bottom: 16pt;
        }

        .q-list {
            display: block;
            width: 100%;
        }

        .q-item {
            padding: 10pt 12pt;
            border: 1pt solid #E5E7EB;
            border-radius: 6pt;
            margin-bottom: 10pt;
            page-break-inside: avoid;
            background: #fff;
        }

        .q-head {
            display: flex;
            gap: 8pt;
            align-items: flex-start;
            margin-bottom: 8pt;
        }

        .q-index {
            min-width: 18pt;
            height: 18pt;
            border-radius: 4pt;
            background: #111827;
            color: #fff;
            font-weight: 700;
            font-size: 10pt;
            text-align: center;
            line-height: 18pt;
        }

        .q-title {
            font-weight: 600;
            color: #111827;
            flex: 1 1 auto;
        }

        /* BOX JAWABAN */
        .box {
            padding: 8pt 10pt;
            background: #F9FAFB;
            border: 1pt solid #E5E7EB;
            border-radius: 5pt;
            word-break: break-word;
        }

        /* RADIO / CHECKBOX */
        .q-answers {
            display: flex;
            flex-wrap: wrap;
            gap: 8pt 14pt;
        }

        .radio-label,
        .checkbox-label {
            display: inline-flex;
            align-items: center;
            gap: 6pt;
            font-size: 10.5pt;
            color: #111827;
        }

        .radio {
            width: 11pt;
            height: 11pt;
            border: 1pt solid #9CA3AF;
            border-radius: 50%;
            display: inline-block;
            background: #fff;
        }

        .radio.is-checked {
            background: #111827;
            border-color: #111827;
        }

        .radio-text {
            display: inline-block;
        }

        .checkbox-label input[type="checkbox"] {
            width: 11pt;
            height: 11pt;
            margin: 0;
            transform: scale(1.1);
        }

        /* TABEL KTP */
        .box table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5pt;
        }

        .box table td {
            padding: 3pt 2pt;
            vertical-align: top;
        }

        .box table tr+tr td {
            border-top: 0.5pt solid #E5E7EB;
        }

        .box table td:first-child {
            width: 38%;
            color: #374151;
        }

        /* UTIL */
        .muted {
            color: #6B7280;
        }

        .mt-6 {
            margin-top: 6pt;
        }

        .mb-6 {
            margin-bottom: 6pt;
        }

        .ml-16 {
            margin-left: 16pt;
        }

        .avoid-break {
            page-break-inside: avoid;
        }

        .break-before {
            page-break-before: always;
        }

        /* FOOTER */
        .footer {
            margin-top: 14pt;
            font-size: 9pt;
            color: #6B7280;
            border-top: 1pt solid #E5E7EB;
            padding-top: 6pt;
        }
    </style>
</head>

<body>

    {{-- ===== HEADER: HERO ===== --}}
    <div class="hero">
        <div class="hero-wrap">
            <img class="hero-img" src="{{ public_path('assets/images/hero-questionnaire.jpg') }}" alt="Hero">
            <div class="hero-overlay"></div>
            <div class="hero-content">
                <h1 class="hero-title">Questionnaire</h1>
                <p class="hero-desc">
                    Selamat datang di Questionnaire Asuransi Ciputra Life! Temukan solusi perlindungan terbaik dengan
                    menjawab beberapa pertanyaan sederhana.
                </p>
            </div>
        </div>
    </div>

    {{-- ===== HEADER: TITLE BANNER ===== --}}
    <div class="title-banner">
        <table class="title-table">
            <tr>
                <td class="title-cell-left" style="width:70%;">
                    <div class="title-main">Form Pengisian Questionnaire</div>
                    <div class="title-sub">Asuransi Ciputra Indonesia</div>
                </td>
                <td class="title-cell-right" style="width:30%; position:relative;">
                    <div class="title-tri" aria-hidden="true"></div>
                    <img class="brand-logo" src="{{ public_path('assets/images/logo-ciputra-life.png') }}"
                        alt="Ciputra Life">
                </td>
            </tr>
        </table>
    </div>

    {{-- (Opsional) Intro box --}}
    <div class="intro">
        Program yang Anda ambil membutuhkan tambahan kelengkapan informasi berikut ini untuk dapat diproses lebih
        lanjut.
    </div>

    {{-- ===== KONTEN ASLI ANDA (judul + list jawaban) ===== --}}
    <h1 class="doc-title">Ringkasan Jawaban Questionnaire</h1>
    <div class="doc-subtitle">Asuransi Ciputra Indonesia</div>

    <div class="q-list">
        @foreach ($answers as $index => $item)
            @php
                $type = $item['type'] ?? null;
                $answer = $item['answer'] ?? '';
                $lowerAnswer = strtolower(is_string($answer) ? $answer : '');
            @endphp

            <div class="q-item">
                <div class="q-head">
                    <div class="q-index">{{ $index + 1 }}</div>
                    <div class="q-title">{{ $item['question'] ?? '-' }}</div>
                </div>

                @switch($type)
                    @case('1')
                        <div class="box">{{ $answer ?: '-' }}</div>
                    @break

                    @case('2')
                        @php
                            try {
                                $formatted = \Carbon\Carbon::parse($answer)->format('d/m/Y');
                            } catch (\Exception $e) {
                                $formatted = $answer ?: '-';
                            }
                        @endphp
                        <div class="box">{{ $formatted }}</div>
                    @break

                    @case('3')
                        @php
                            $options = isset($item['options'])
                                ? (is_array($item['options'])
                                    ? $item['options']
                                    : explode(',', $item['options']))
                                : [];
                            $current = strtolower(trim((string) $answer));
                        @endphp
                        <div class="q-answers">
                            @if (count($options))
                                @foreach ($options as $opt)
                                    @php
                                        $optText = is_array($opt)
                                            ? strtolower(trim($opt['option_text'] ?? ''))
                                            : strtolower(trim((string) $opt));
                                        $label = is_array($opt) ? $opt['option_text'] ?? '-' : $opt;
                                        $checked = $optText === $current;
                                    @endphp
                                    <span class="radio-label">
                                        <span class="radio {{ $checked ? 'is-checked' : '' }}" aria-hidden="true"></span>
                                        <span class="radio-text">{{ $label }}</span>
                                    </span>
                                @endforeach
                            @else
                                @php
                                    $checkedYa = $current === 'ya' || $current === 'yes';
                                    $checkedTidak = $current === 'tidak' || $current === 'no';
                                @endphp
                                <span class="radio-label">
                                    <span class="radio {{ $checkedYa ? 'is-checked' : '' }}"></span>
                                    <span class="radio-text">Ya</span>
                                </span>
                                <span class="radio-label">
                                    <span class="radio {{ $checkedTidak ? 'is-checked' : '' }}"></span>
                                    <span class="radio-text">Tidak</span>
                                </span>
                            @endif
                        </div>
                    @break

                    @case('4')
                        @php
                            $opts = [];
                            if (is_array($answer)) {
                                $opts = $answer;
                            } elseif (is_string($answer)) {
                                $decoded = json_decode($answer, true);
                                if (is_array($decoded) && isset($decoded[0]['option_text'])) {
                                    $opts = $decoded;
                                } else {
                                    $opts = array_map(
                                        fn($val) => ['option_text' => trim($val), 'selected' => true],
                                        explode(',', $answer),
                                    );
                                }
                            }
                        @endphp
                        <div class="q-answers">
                            @foreach ($opts as $opt)
                                <label class="checkbox-label">
                                    <input type="checkbox" {{ !empty($opt['selected']) ? 'checked' : '' }} disabled>
                                    <span>{{ $opt['option_text'] ?? '-' }}</span>
                                </label>
                            @endforeach
                        </div>
                    @break

                    @case('5')
                        <div class="q-answers">
                            <label class="radio-label">
                                <span class="radio {{ $lowerAnswer === 'yes' ? 'is-checked' : '' }}"></span>
                                <span class="radio-text">Ya</span>
                            </label>
                            <label class="radio-label">
                                <span class="radio {{ $lowerAnswer === 'no' ? 'is-checked' : '' }}"></span>
                                <span class="radio-text">Tidak</span>
                            </label>
                        </div>

                        @if ($lowerAnswer === 'yes')
                            <div class="mt-6">
                                <div class="muted mb-6"><strong>Pertanyaan Tambahan:</strong></div>
                                <div class="box avoid-break">{{ $item['question_additional'] ?? '-' }}</div>
                            </div>
                            <div class="mt-6">
                                <div class="muted mb-6"><strong>Jawaban:</strong></div>
                                <div class="box avoid-break">{{ $item['answer_additional'] ?? '-' }}</div>
                            </div>
                        @else
                            <div class="mt-6">
                                <div class="muted mb-6"><strong>Pertanyaan Tambahan (Tidak):</strong></div>
                                <div class="box avoid-break">{{ $item['question_additional_no'] ?? '-' }}</div>
                            </div>
                            <div class="mt-6">
                                <div class="muted mb-6"><strong>Jawaban:</strong></div>
                                <div class="box avoid-break">{{ $item['answer_additional_no'] ?? '-' }}</div>
                            </div>
                        @endif
                    @break

                    @case('6')
                        @if (is_array($answer))
                            <div class="box">
                                <table>
                                    @foreach ($answer as $k => $v)
                                        <tr>
                                            <td style="width:38%"><strong>{{ $k }}</strong></td>
                                            <td>: {{ is_array($v) ? implode(', ', $v) : $v }}</td>
                                        </tr>
                                    @endforeach
                                </table>
                            </div>
                        @else
                            <div class="box">{{ $answer ?: '-' }}</div>
                        @endif
                    @break

                    @case('7')
                        <div class="q-answers">
                            <label class="radio-label">
                                <span class="radio {{ $lowerAnswer === 'yes' ? 'is-checked' : '' }}"></span>
                                <span class="radio-text">Ya</span>
                            </label>
                            <label class="radio-label">
                                <span class="radio {{ $lowerAnswer === 'no' ? 'is-checked' : '' }}"></span>
                                <span class="radio-text">Tidak</span>
                            </label>
                        </div>

                        @if (!empty($item['nested']) && is_array($item['nested']))
                            <div class="ml-16 mt-6 avoid-break">
                                @foreach ($item['nested'] as $nested)
                                    <div class="muted mb-6"><strong>- {{ $nested['question'] ?? '-' }}</strong></div>
                                    <div class="box">{{ $nested['answer'] ?? '-' }}</div>
                                @endforeach
                            </div>
                        @endif
                    @break

                    @case('8')
                        @php
                            $ans = $answer;
                            if (is_string($ans)) {
                                $decoded = json_decode($ans, true);
                                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                    $ans = $decoded;
                                }
                            }
                            $ans = is_array($ans) ? $ans : [];
                            $nik = $ans['nik'] ?? '-';
                            $nama = $ans['nama'] ?? '-';
                            $tempat_lahir = $ans['tempat_lahir'] ?? ($ans['tempat'] ?? '-');
                            $tanggal_lahir = $ans['tanggal_lahir'] ?? ($ans['tgl_lahir'] ?? '-');
                            $jk = $ans['jenis_kelamin'] ?? ($ans['gender'] ?? '-');
                            $gol_darah = $ans['golongan_darah'] ?? ($ans['gol_darah'] ?? '-');
                            $alamat = $ans['alamat'] ?? '-';
                            $rt = $ans['rt'] ?? '-';
                            $rw = $ans['rw'] ?? '-';
                            $kelurahan_desa = $ans['kelurahan_desa'] ?? ($ans['kelurahan'] ?? ($ans['desa'] ?? '-'));
                            $kecamatan = $ans['kecamatan'] ?? '-';
                            $agama = $ans['agama'] ?? '-';
                            $status_kawin = $ans['status_perkawinan'] ?? ($ans['status'] ?? '-');
                            $pekerjaan = $ans['pekerjaan'] ?? '-';
                            $kewarganegaraan = $ans['kewarganegaraan'] ?? ($ans['kwn'] ?? '-');
                            $berlaku_hingga = $ans['berlaku_hingga'] ?? ($ans['berlaku'] ?? '-');
                        @endphp

                        <div class="box avoid-break">
                            <table>
                                <tr>
                                    <td>NIK</td>
                                    <td>: {{ $nik }}</td>
                                </tr>
                                <tr>
                                    <td>Nama</td>
                                    <td>: {{ $nama }}</td>
                                </tr>
                                <tr>
                                    <td>Tempat / Tanggal Lahir</td>
                                    <td>: {{ $tempat_lahir }}{{ $tanggal_lahir ? ', ' . $tanggal_lahir : '' }}</td>
                                </tr>
                                <tr>
                                    <td>Jenis Kelamin</td>
                                    <td>: {{ $jk }}</td>
                                </tr>
                                <tr>
                                    <td>Golongan Darah</td>
                                    <td>: {{ $gol_darah }}</td>
                                </tr>
                                <tr>
                                    <td>Alamat</td>
                                    <td>: {{ $alamat }}</td>
                                </tr>
                                <tr>
                                    <td>RT / RW</td>
                                    <td>: {{ $rt }}/{{ $rw }}</td>
                                </tr>
                                <tr>
                                    <td>Kelurahan / Desa</td>
                                    <td>: {{ $kelurahan_desa }}</td>
                                </tr>
                                <tr>
                                    <td>Kecamatan</td>
                                    <td>: {{ $kecamatan }}</td>
                                </tr>
                                <tr>
                                    <td>Agama</td>
                                    <td>: {{ $agama }}</td>
                                </tr>
                                <tr>
                                    <td>Status Perkawinan</td>
                                    <td>: {{ $status_kawin }}</td>
                                </tr>
                                <tr>
                                    <td>Pekerjaan</td>
                                    <td>: {{ $pekerjaan }}</td>
                                </tr>
                                <tr>
                                    <td>Kewarganegaraan</td>
                                    <td>: {{ $kewarganegaraan }}</td>
                                </tr>
                                <tr>
                                    <td>Berlaku Hingga</td>
                                    <td>: {{ $berlaku_hingga }}</td>
                                </tr>
                            </table>
                        </div>
                    @break

                    @default
                        <div class="box">{{ $answer ?: '-' }}</div>
                @endswitch
            </div>
        @endforeach
    </div>

    {{-- Footer opsional --}}
    {{-- <div class="footer">Dokumen ini dihasilkan secara otomatis.</div> --}}

</body>

</html>
