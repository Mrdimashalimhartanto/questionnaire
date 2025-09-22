{{-- resources/views/pdf/questionnaire.blade.php --}}
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>PDF Questionnaire</title>
    <style>
        html,
        body {
            margin: 0;
            padding: 0;
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 11pt
        }

        .page {
            page-break-after: always;
            position: relative;
            /* ruang untuk footer bar */
            padding: 24pt 28pt 110pt 28pt;
        }

        .page:last-child {
            page-break-after: auto
        }

        .page-full img.full-width {
            width: 100%;
            height: auto;
            display: block
        }

        .banner-wrapper {
            max-width: 90%;
            margin: 0 auto;
            padding-top: 12pt
        }

        .banner-wrapper .full-width {
            width: 100% !important;
            height: auto !important;
            display: block
        }

        .container {
            width: 100%
        }

        .divider {
            margin: 10pt 0;
            border-top: 2px solid #0C8160
        }

        .question-title {
            color: #0C8160;
            font-weight: 700;
            font-size: 13pt;
            margin: 8pt 0
        }

        .box {
            border: 1px solid #ddd;
            padding: 8pt;
            border-radius: 4pt;
            margin: 4pt 0
        }

        .q-answers {
            display: flex;
            flex-wrap: wrap;
            gap: 10pt;
            margin: 4pt 0
        }

        .radio-label {
            display: inline-flex;
            align-items: center;
            gap: 6pt
        }

        .radio {
            width: 12pt;
            height: 12pt;
            border: 1pt solid #555;
            border-radius: 50%;
            display: inline-block
        }

        .radio.is-checked {
            background: #0C8160
        }

        .radio-text,
        .checkbox-label {
            font-size: 10.5pt
        }

        .image-and-text {
            display: inline-flex;
            align-items: center;
            gap: 6pt;
            margin-top: 6pt
        }

        .approve-icon {
            width: 20pt;
            height: auto
        }

        .declaration {
            margin-top: 10pt
        }

        .declaration-text {
            text-align: justify
        }

        .agree-text {
            margin: 0
        }

        /* ===== FOOTER BAR DINAMIS (tanpa <img>) ===== */
        .page-footerbar {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 85pt;
        }

        .page-footerbar .brand {
            position: absolute;
            left: 28pt;
            bottom: 26pt;
            right: 170pt;
            font-size: 10pt;
            color: #1a1a1a;
        }

        /* badge hijau kanan */
        .page-footerbar .count {
            position: absolute;
            right: 0;
            bottom: 0;
            width: 160pt;
            height: 85pt;
            background: #0C8160;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 16pt;
        }

        .page-footerbar .count:before {
            content: "";
            position: absolute;
            left: -36pt;
            bottom: 0;
            width: 0;
            height: 0;
            border-top: 85pt solid transparent;
            border-right: 36pt solid #0C8160;
        }

        /* === Kustom per halaman (ubah warna/tinggi kalau perlu) === */
        .page.page-1 .page-footerbar .count {
            background: #0C8160;
        }

        .page.page-1 .page-footerbar .count:before {
            border-right-color: #0C8160;
        }

        .page.page-2 .page-footerbar .count {
            background: #0C8160;
        }

        /* ganti kalau mau beda */
        .page.page-2 .page-footerbar .count:before {
            border-right-color: #0C8160;
        }

        .content-foreground {
            position: relative;
            z-index: 10
        }

        ol.custom-ordered {
            margin: 6pt 0 6pt 18pt
        }

        ol.lower-alpha {
            list-style-type: lower-alpha;
            margin: 6pt 0 6pt 22pt
        }

        .no-page-break {
            page-break-inside: avoid
        }

        table {
            width: 100%;
            border-collapse: collapse
        }

        td {
            vertical-align: top;
            padding: 2pt 0
        }
    </style>
</head>

<body>

    {{-- Hero (full bleed) --}}
    <div class="page-full">
        <img class="full-width" src="{{ public_path('assets/images/banner-questionnaire.png') }}" alt="Hero Banner">
    </div>

    {{-- Title banner --}}
    <div class="banner-wrapper">
        <img class="full-width" src="{{ public_path('assets/images/banner_title_questionnaire.png') }}" alt="Title Banner">
    </div>

    {{-- ================= PAGE 1 ================= --}}
    <div class="page page-1">
        <div class="content-foreground">
            <div class="container">

                <p class="question-title">Program yang Anda ambil membutuhkan tambahan informasi berikut:</p>
                <ol>
                    <li>Konfirmasi Data Kesehatan</li>
                    <li>Persetujuan Pinjaman Premi Otomatis</li>
                </ol>

                <div class="divider"></div>
                <h2 class="question-title">Proses 1: Questionnaire Asuransi Ciputra Indonesia</h2>

                {{-- ===== Questions Loop (tetap) ===== --}}
                @php
                    if (
                        !isset($answers) ||
                        (!is_array($answers) && !($answers instanceof \Illuminate\Support\Collection))
                    ) {
                        $answers = [];
                    } elseif ($answers instanceof \Illuminate\Support\Collection) {
                        $answers = $answers->toArray();
                    }
                    $norm = fn($s) => strtolower(trim((string) $s));
                    $aliasYN = function ($s, $yes = 'yes', $no = 'no') {
                        $x = strtolower(trim((string) $s));
                        if (in_array($x, ['1', 'true', 'yes', 'y', 'iya', 'ya', 'setuju'], true)) {
                            return $yes;
                        }
                        if (in_array($x, ['0', 'false', 'no', 'n', 'tidak', 'gak', 'enggak'], true)) {
                            return $no;
                        }
                        return $x;
                    };
                    $toArray = function ($maybe) {
                        if ($maybe instanceof \Illuminate\Support\Collection) {
                            return $maybe->toArray();
                        }
                        if (is_string($maybe)) {
                            $t = trim($maybe);
                            if ($t !== '' && in_array($t[0], ['[', '{'])) {
                                $dec = json_decode($t, true);
                                if (json_last_error() === JSON_ERROR_NONE) {
                                    return (array) $dec;
                                }
                            }
                            return array_map('trim', explode(',', $maybe));
                        }
                        return is_array($maybe) ? $maybe : [];
                    };
                @endphp

                @foreach ($answers as $index => $item)
                    @php
                        $type = $item['type'] ?? null;
                        $answer = $item['answer'] ?? '';
                        $lowerAnswer = strtolower(is_string($answer) ? $answer : '');
                    @endphp
                    <div style="margin-bottom:16pt;">
                        <p><strong>{{ $index + 1 }}.</strong> {{ $item['question'] ?? '-' }}</p>

                        @switch($type)
                            @case('1')
                                <div class="box">{{ $answer }}</div>
                            @break

                            @case('2')
                                @php
                                    try {
                                        $formatted = \Carbon\Carbon::parse($answer)->format('d/m/Y');
                                    } catch (\Exception $e) {
                                        $formatted = $answer;
                                    }
                                @endphp
                                <div class="box">{{ $formatted }}</div>
                            @break

                            @case('3')
                                @php
                                    $rawOptions = $toArray($item['single_choice_options'] ?? ($item['options'] ?? []));
                                    $options = [];
                                    $valueToLabel = [];
                                    foreach ($rawOptions as $row) {
                                        if (is_array($row)) {
                                            $label =
                                                $row['option_text'] ??
                                                ($row['label'] ??
                                                    ($row['text'] ?? ($row['name'] ?? ($row['value'] ?? ''))));
                                            $value = $row['value'] ?? null;
                                            $label = (string) $label;
                                            if ($label !== '') {
                                                $options[] = $label;
                                            }
                                            if ($value !== null) {
                                                $valueToLabel[(string) $value] = $label;
                                            }
                                        } else {
                                            $label = (string) $row;
                                            if ($label !== '') {
                                                $options[] = $label;
                                            }
                                        }
                                    }
                                    $options = array_values(array_unique($options));
                                    $rawVal =
                                        $item['answer'] ??
                                        ($item['answer_value'] ??
                                            ($item['answer_text'] ??
                                                ($item['value'] ??
                                                    ($item['selected_value'] ??
                                                        ($item['selected_label'] ??
                                                            ($item['selected'] ??
                                                                ($item['answer_index'] ?? ($answer ?? null))))))));
                                    if (is_array($rawVal)) {
                                        $ansValue = $rawVal['value'] ?? null;
                                        $ansLabel = $rawVal['label'] ?? ($rawVal['text'] ?? null);
                                        $currentRaw = $ansValue ?? ($ansLabel ?? '');
                                    } else {
                                        $currentRaw = is_bool($rawVal) ? ($rawVal ? 'ya' : 'tidak') : (string) $rawVal;
                                    }
                                    if ($currentRaw !== '' && is_numeric($currentRaw)) {
                                        $idx = (int) $currentRaw;
                                        if (isset($options[$idx])) {
                                            $currentRaw = (string) $options[$idx];
                                        } elseif ($idx > 0 && isset($options[$idx - 1])) {
                                            $currentRaw = (string) $options[$idx - 1];
                                        }
                                    } else {
                                        if ($currentRaw !== '' && isset($valueToLabel[$currentRaw])) {
                                            $currentRaw = $valueToLabel[$currentRaw];
                                        } elseif (
                                            $currentRaw !== '' &&
                                            !empty($rawOptions) &&
                                            is_array($rawOptions[0] ?? null)
                                        ) {
                                            foreach ($rawOptions as $row) {
                                                $lbl =
                                                    $row['option_text'] ??
                                                    ($row['label'] ?? ($row['text'] ?? ($row['name'] ?? '')));
                                                $val = $row['value'] ?? null;
                                                if ($val !== null && $norm($val) === $norm($currentRaw)) {
                                                    $currentRaw = (string) $lbl;
                                                    break;
                                                }
                                            }
                                        }
                                    }
                                    $currentAliased = $aliasYN($currentRaw, 'ya', 'tidak');
                                @endphp
                                <div class="q-answers">
                                    @forelse($options as $label)
                                        @php $checked=$aliasYN($label,'ya','tidak')===$currentAliased; @endphp
                                        <span class="radio-label"><span
                                                class="radio {{ $checked ? 'is-checked' : '' }}"></span><span
                                                class="radio-text">{{ $label !== '' ? $label : '-' }}</span></span>
                                    @empty
                                        @php
                                            $isYes = $currentAliased === 'ya';
                                            $isNo = $currentAliased === 'tidak';
                                        @endphp
                                        <span class="radio-label"><span
                                                class="radio {{ $isYes ? 'is-checked' : '' }}"></span><span
                                                class="radio-text">Ya</span></span>
                                        <span class="radio-label"><span
                                                class="radio {{ $isNo ? 'is-checked' : '' }}"></span><span
                                                class="radio-text">Tidak</span></span>
                                    @endforelse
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
                                                fn($v) => ['option_text' => trim($v), 'selected' => true],
                                                explode(',', $answer),
                                            );
                                        }
                                    }
                                @endphp
                                @foreach ($opts as $opt)
                                    <label class="checkbox-label"><input type="checkbox"
                                            {{ !empty($opt['selected']) ? 'checked' : '' }} disabled>
                                        <span>{{ $opt['option_text'] ?? '-' }}</span></label><br>
                                @endforeach
                            @break

                            @case('5')
                                @php
                                    $raw =
                                        $item['yes_or_no_with_other_question'] ??
                                        ($item['answer'] ??
                                            ($item['answer_value'] ?? ($item['value'] ?? ($answer ?? null))));
                                    $normYN = is_bool($raw) ? ($raw ? 'yes' : 'no') : $aliasYN($raw, 'yes', 'no');
                                    $qYes = $item['question_additional'] ?? ($item['question_yes'] ?? null);
                                    $aYes = $item['answer_additional'] ?? ($item['answer_yes'] ?? null);
                                    $qNo = $item['question_additional_no'] ?? ($item['question_no'] ?? null);
                                    $aNo = $item['answer_additional_no'] ?? ($item['answer_no'] ?? null);
                                @endphp
                                <div class="q-answers">
                                    <span class="radio-label"><span
                                            class="radio {{ $normYN === 'yes' ? 'is-checked' : '' }}"></span><span
                                            class="radio-text">Ya</span></span>
                                    <span class="radio-label"><span
                                            class="radio {{ $normYN === 'no' ? 'is-checked' : '' }}"></span><span
                                            class="radio-text">Tidak</span></span>
                                </div>
                                @if ($normYN === 'yes')
                                    <div class="q-additional">
                                        <p><strong>Pertanyaan Tambahan:</strong> {{ $qYes ?: '-' }}</p>
                                        <p><strong>Jawaban:</strong> {{ $aYes === '' || $aYes === null ? '-' : $aYes }}</p>
                                    </div>
                                @elseif($normYN === 'no')
                                    <div class="q-additional">
                                        <p><strong>Pertanyaan Tambahan (No):</strong> {{ $qNo ?: '-' }}</p>
                                        <p><strong>Jawaban:</strong> {{ $aNo === '' || $aNo === null ? '-' : $aNo }}</p>
                                    </div>
                                @endif
                            @break

                            @case('6')
                                @php
                                    $mainAnswer = is_array($answer)
                                        ? json_encode($answer, JSON_UNESCAPED_UNICODE)
                                        : (string) $answer;
                                    $childQ =
                                        $item['question_additional_type_with_child_question'] ??
                                        ($item['child_question'] ?? ($item['question_additional'] ?? null));
                                    $childTyp =
                                        $item['question_additional_type_with_child_question_options'] ??
                                        ($item['child_type'] ?? ($item['question_additional_type'] ?? null));
                                    $childTyp = is_string($childTyp) ? strtolower($childTyp) : $childTyp;
                                    $childRaw =
                                        $item['answer_additional_type_with_child_question'] ??
                                        ($item['answer_additional'] ?? ($item['child_answer'] ?? null));
                                    if ($childRaw === null && is_array($answer)) {
                                        $childRaw =
                                            $answer['child_answer'] ??
                                            ($answer['answer_additional'] ?? ($answer['answer'] ?? null));
                                    }
                                    $childView = null;
                                    $childYN = null;
                                    switch ($childTyp) {
                                        case 'format_date':
                                            if (!empty($childRaw)) {
                                                try {
                                                    $childView = \Carbon\Carbon::parse($childRaw)->format('d/m/Y');
                                                } catch (\Exception $e) {
                                                    $childView = (string) $childRaw;
                                                }
                                            } else {
                                                $childView = '-';
                                            }
                                            break;
                                        case 'yes_or_no':
                                            $aliasYN2 = fn($s, $yes = 'yes', $no = 'no') => in_array(
                                                strtolower(trim((string) $s)),
                                                ['1', 'true', 'yes', 'y', 'iya', 'ya', 'setuju'],
                                            )
                                                ? $yes
                                                : (in_array(strtolower(trim((string) $s)), [
                                                    '0',
                                                    'false',
                                                    'no',
                                                    'n',
                                                    'tidak',
                                                    'gak',
                                                    'enggak',
                                                ])
                                                    ? $no
                                                    : strtolower(trim((string) $s)));
                                            $childYN = is_bool($childRaw)
                                                ? ($childRaw
                                                    ? 'yes'
                                                    : 'no')
                                                : $aliasYN2($childRaw, 'yes', 'no');
                                            break;
                                        default:
                                            $childView =
                                                $childRaw === '' || $childRaw === null
                                                    ? '-'
                                                    : (is_array($childRaw)
                                                        ? json_encode($childRaw, JSON_UNESCAPED_UNICODE)
                                                        : (string) $childRaw);
                                            break;
                                    }
                                @endphp
                                <div class="box">{{ $mainAnswer }}</div>
                                @if ($childQ)
                                    <div style="margin-top:8pt;">
                                        <p><strong>Pertanyaan Tambahan:</strong> {{ $childQ }}</p>
                                        @if ($childTyp === 'yes_or_no')
                                            @php
                                                $isYes = $childYN === 'yes';
                                                $isNo = $childYN === 'no';
                                            @endphp
                                            <div class="q-answers">
                                                <span class="radio-label"><span
                                                        class="radio {{ $isYes ? 'is-checked' : '' }}"></span><span
                                                        class="radio-text">Ya</span></span>
                                                <span class="radio-label"><span
                                                        class="radio {{ $isNo ? 'is-checked' : '' }}"></span><span
                                                        class="radio-text">Tidak</span></span>
                                            </div>
                                        @else
                                            <p><strong>Jawaban:</strong> {{ $childView }}</p>
                                        @endif
                                    </div>
                                @endif
                            @break

                            @case('7')
                                <label class="radio-label"><input type="radio" disabled
                                        {{ $lowerAnswer === 'yes' ? 'checked' : '' }}> Ya</label>
                                <label class="radio-label"><input type="radio" disabled
                                        {{ $lowerAnswer === 'no' ? 'checked' : '' }}> Tidak</label>
                                @if (!empty($item['nested']) && is_array($item['nested']))
                                    <div style="margin-left:20px;">
                                        @foreach ($item['nested'] as $nested)
                                            <p><strong>- {{ $nested['question'] ?? '-' }}</strong></p>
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
                                    $kelurahan_desa =
                                        $ans['kelurahan_desa'] ?? ($ans['kelurahan'] ?? ($ans['desa'] ?? '-'));
                                    $kecamatan = $ans['kecamatan'] ?? '-';
                                    $agama = $ans['agama'] ?? '-';
                                    $status_kawin = $ans['status_perkawinan'] ?? ($ans['status'] ?? '-');
                                    $pekerjaan = $ans['pekerjaan'] ?? '-';
                                    $kewarganegaraan = $ans['kewarganegaraan'] ?? ($ans['kwn'] ?? '-');
                                    $berlaku_hingga = $ans['berlaku_hingga'] ?? ($ans['berlaku'] ?? '-');
                                @endphp
                                <div class="box">
                                    <table>
                                        <tr>
                                            <td style="width:38%;">NIK</td>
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
                                <div class="box">{{ $answer }}</div>
                        @endswitch
                    </div>
                @endforeach

                {{-- Pernyataan 1 --}}
                <div class="declaration no-page-break">
                    <p class="declaration-text">
                        Dengan ini Saya <strong>MENYATAKAN</strong> bahwa Saya telah membaca, memahami informasi dan
                        manfaat asuransi ini serta telah menjawab dengan lengkap, benar dan sejujur-jujurnya seluruh
                        pertanyaan di atas, serta menyetujui bahwa Penanggung berhak untuk membatalkan perjanjian
                        asuransi ini sejak awal dan tidak wajib membayar klaim manfaat asuransi dan ganti rugi apapun,
                        apabila pernyataan dan jawaban yang saya sampaikan tidak benar dan tidak sesuai dengan kondisi
                        yang sebenarnya.
                    </p>
                    <div class="image-and-text">
                        <img src="{{ public_path('assets/images/check-approve.png') }}" alt="logo approve"
                            class="approve-icon">
                        <p class="agree-text"><b>Setuju</b></p>
                    </div>
                </div>

            </div>
        </div>

        {{-- FOOTER BAR --}}
        <div class="page-footerbar">
            <div class="brand">
                PT. Asuransi Ciputra Indonesia (Ciputra Life) berizin dan diawasi oleh Otoritas Jasa Keuangan.
            </div>
            <div class="count"></div>
        </div>
    </div>

    {{-- ================= PAGE 2 ================= --}}
    <div class="page page-2">
        <div class="content-foreground">
            <div class="container">
                <div class="no-page-break">
                    <div style="margin-top:24px;margin-bottom:8px;border-top:2px solid #0C8160;"></div>
                    <p style="color:#0C8160;font-weight:bold;font-size:13px;">Proses 2 : Persetujuan terkait Ketentuan
                        Pinjaman Premi Otomatis</p>

                    <ol class="custom-ordered">
                        <li>Apabila pembayaran Premi tidak diterima sampai dengan berakhirnya Masa Leluasa, dan</li>
                        <li>Polis sudah memiliki Nilai Tunai,</li>
                    </ol>

                    <p style="margin-top:10px;">Maka Penanggung akan memberlakukan Pinjaman Premi Otomatis untuk menjaga
                        Polis tetap aktif dengan ketentuan sebagai berikut:</p>

                    <ol class="lower-alpha">
                        <li>Hanya berlaku dengan jumlah tunggakan premi lebih kecil atau sama dengan 80% dari Nilai
                            Tunai setelah dikurangi kewajiban lain;</li>
                        <li>Selama berlakunya Pinjaman Premi Otomatis, Nilai Tunai yang terbentuk akan digunakan sebagai
                            jaminan atas Pinjaman Premi Otomatis yang diberikan oleh Penanggung;</li>
                        <li>Pinjaman Premi Otomatis ini akan dikenakan bunga yang besarnya akan ditetapkan sesuai dengan
                            ketentuan Penanggung dari waktu ke waktu;</li>
                        <li>Apabila selama berlakunya Pinjaman Premi Otomatis tersebut Nilai Tunai yang menjadi jaminan
                            jumlahnya lebih kecil dari Premi tertunggak beserta beban bunga dan kewajiban lain (bila
                            ada), maka Polis otomatis berakhir atau lapse sejak Tanggal Jatuh Tempo Premi terakhir yang
                            tidak dibayar. Pemegang Polis dapat melakukan Pemulihan Polis dengan melunasi seluruh Premi
                            yang tertunggak beserta beban bunga dan kewajiban lain (bila ada);</li>
                        <li>Apabila Pemegang Polis mempunyai hak menerima Manfaat Asuransi, maka Penanggung akan
                            membayarkan Manfaat Asuransi setelah dipotong dengan seluruh premi yang tertunggak beserta
                            beban bunga dan kewajiban lain (bila ada);</li>
                        <li>Apabila Pemegang Polis mengembalikan kepada Penanggung untuk memanfaatkan fasilitas Pinjaman
                            Premi Otomatis, Pemegang Polis diwajibkan melunasi setiap dan seluruh premi yang tertunggak
                            yang muncul dalam periode Pinjaman Premi Otomatis beserta beban bunga dan kewajiban lain
                            (bila ada);</li>
                        <li>Informasi saldo Nilai Tunai yang terbentuk dan data Pinjaman Premi Otomatis beserta beban
                            bunga dan kewajiban lain (bila ada) dapat diakses melalui Dashboard yang disediakan
                            Penanggung;</li>
                        <li>Bapak/Ibu dapat membaca dan mempelajari lebih lanjut ketentuan Pinjaman Premi Otomatis ini
                            di Ketentuan Polis dan juga di Ringkasan Informasi Produk dan Layanan yang kami kirimkan
                            setelah Polis aktif.</li>
                    </ol>

                    <div class="image-and-text">
                        <img src="{{ public_path('assets/images/check-approve.png') }}" alt="logo approve"
                            width="20">
                        <p><b>Setuju</b></p>
                    </div>
                </div>
            </div>
        </div>

        {{-- FOOTER BAR --}}
        <div class="page-footerbar">
            <div class="brand">
                PT. Asuransi Ciputra Indonesia (Ciputra Life) berizin dan diawasi oleh Otoritas Jasa Keuangan.
            </div>
            <div class="count"></div>
        </div>
    </div>

    {{-- ===== Tulis nomor halaman di badge (DOMPDF) ===== --}}
    <script type="text/php">
    if (isset($pdf)) {
        $font = $fontMetrics->get_font("DejaVu Sans", "bold");
        $size = 16;
        $badgeWidth = 160;  // harus sama dengan CSS .count width (pt)
        $badgeHeight = 85;  // harus sama dengan CSS .count height (pt)

        // Koordinat kira-kira tengah badge (koreksi kecil biar visual pas)
        $x = $pdf->get_width() - ($badgeWidth / 2) - 10;
        $y = $pdf->get_height() - ($badgeHeight / 2) - 6;

        // putih (range 0..1)
        $color = array(1, 1, 1);

        $pdf->page_text($x, $y, "{PAGE_NUM}", $font, $size, $color);
    }
  </script>
</body>

</html>
