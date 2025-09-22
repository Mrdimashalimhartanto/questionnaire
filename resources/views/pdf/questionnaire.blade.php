{{-- resources/views/pdf/questionnaire-dynamic.blade.php --}}
<!DOCTYPE html>
<html lang="id">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta charset="UTF-8">
    <style>
        .content {
            color: #333;
            font: 24px "Arial";
        }

        header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 100px;
        }

        footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 70px;
        }

        .msg-text {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 100px;
        }

        .page {
            padding-top: 140px;
            padding-left: 70px;
            padding-right: 70px;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th,
        .table td {
            vertical-align: top;
            padding: 1mm 1mm 1mm 0mm;
        }

        .table-text {
            line-height: 1.5;
            padding-top: 2px;
            padding-bottom: 2px;
            text-align: justify;
        }

        .table-msg {
            text-align: center;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 230px;
            width: 100%;
        }

        .table-msg p {
            font-size: 11px;
            border: 1px solid #333;
            margin-left: 50px;
            margin-right: 50px;
            padding-top: 10px;
            padding-bottom: 10px;
            font-weight: bold;
        }

        .image-and-text img,
        .image-and-text p {
            display: inline-block;
            vertical-align: middle;
            margin: 0;
            padding: 0;
        }

        .q-title {
            font-size: 15px;
            font-weight: bold;
        }

        .box {
            border: 1px solid #444;
            padding: 6px 8px;
            font-size: 14px;
        }

        .q-answers {
            margin-top: 4px;
            margin-bottom: 4px;
        }

        .radio-line {
            margin-right: 16px;
            display: inline-block;
        }

        .radio-text {
            font-size: 14px;
        }

        /* keterbacaan 11–14px pada konten */
        .page .table.table-text td,
        .page .table.table-text p,
        .box,
        .radio-text {
            font-size: 13px;
        }
    </style>
</head>

<body class="content">
    <header>
        <img src="https://esim.ciputralife.com/assets/images/target-dana/header-image.png" alt="Header Image"
            width="100%">
    </header>

    <footer>
        <img src="https://esim.ciputralife.com/assets/images/target-dana/footer-image-page-1.png" alt="Footer Image"
            width="100%">
    </footer>

    <div class="page">

        {{-- HEADER INFO --}}
        <table class="table table-text" cellspacing="0" cellpadding="0">
            <tr>
                <td style="width:70mm">NAMA PEMEGANG POLIS</td>
                <td style="width:1mm">:</td>
                <td style="width:179mm;">{{ $Ph_Name ?? '-' }}</td>
            </tr>
            <tr>
                <td style="width:70mm">NAMA TERTANGGUNG</td>
                <td style="width:1mm;">:</td>
                <td style="width:179mm;">{{ $In_Name ?? '-' }}</td>
            </tr>
            <tr>
                <td style="width:70mm">NOMOR POLIS</td>
                <td style="width:1mm;">:</td>
                <td style="width:179mm;">{{ $No_Polis ?? '-' }}</td>
            </tr>
        </table>

        <table class="table table-text" cellspacing="0" cellpadding="0">
            <tr>
                <td colspan="2" style="width:250mm;">
                    Program yang Anda ambil membutuhkan tambahan kelengkapan informasi berikut ini untuk dapat diproses
                    lebih lanjut:
                </td>
            </tr>
            <tr>
                <td style="width:2.5mm">1.</td>
                <td style="width:247.5mm;">Konfirmasi Data Kesehatan</td>
            </tr>
            <tr>
                <td style="width:2.5mm">2.</td>
                <td style="width:247.5mm;">Persetujuan terkait Ketentuan Pinjaman Premi Otomatis</td>
            </tr>
        </table>

        <div style="margin-top:10px; position:relative;">
            <img src="https://esim.ciputralife.com/assets/images/target-dana/list-td.png" style="width:100%;">
            <div style="position:absolute;margin-left:5mm;top:94.5mm;">
                <p style="font:16px 'Arial';color:white;">Proses 1 : Konfirmasi Data Kesehatan</p>
            </div>
        </div>

        {{-- ============== HELPERS & LOOP ============== --}}
        @php
            // Ikon untuk centang/kosong (ikuti aset yang sudah dipakai di template)
            $iconChecked = 'https://esim.ciputralife.com/assets/images/target-dana/tick.png';
            $iconEmpty = 'https://esim.ciputralife.com/assets/images/target-dana/check-box-empty.png';

            if (!isset($answers) || (!is_array($answers) && !($answers instanceof \Illuminate\Support\Collection))) {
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

        <table class="table table-text" cellspacing="0" cellpadding="0">
            @foreach ($answers as $index => $item)
                @php
                    $type = $item['type'] ?? null;
                    $answer = $item['answer'] ?? '';
                    $lowerAnswer = strtolower(is_string($answer) ? $answer : '');
                @endphp

                {{-- SATU PERTANYAAN --}}
                <tr>
                    <td style="width:2.5mm; white-space:nowrap; vertical-align:top;">{{ $index + 1 }}.</td>
                    <td style="width:247.5mm;">
                        <div class="q-title">{{ $item['question'] ?? '-' }}</div>

                        @switch($type)
                            {{-- Text --}}
                            @case('1')
                                <div class="box" style="margin-top:4px;">{{ $answer }}</div>
                            @break

                            {{-- Date --}}
                            @case('2')
                                @php
                                    try {
                                        $formatted = \Carbon\Carbon::parse($answer)->format('d/m/Y');
                                    } catch (\Exception $e) {
                                        $formatted = $answer;
                                    }
                                @endphp
                                <div class="box" style="margin-top:4px;">{{ $formatted }}</div>
                            @break

                            {{-- Single choice / Yes-No --}}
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

                                <div class="q-answers" style="margin-top:6px;">
                                    @forelse ($options as $label)
                                        @php $checked = ($aliasYN($label,'ya','tidak') === $currentAliased); @endphp
                                        <span class="radio-line">
                                            <span class="image-and-text">
                                                <img src="{{ $checked ? $iconChecked : $iconEmpty }}" width="18px">
                                                <span class="radio-text"> {{ $label !== '' ? $label : '-' }}</span>
                                            </span>
                                        </span>
                                    @empty
                                        @php
                                            $isYes = $currentAliased === 'ya';
                                            $isNo = $currentAliased === 'tidak';
                                        @endphp
                                        <span class="radio-line">
                                            <span class="image-and-text">
                                                <img src="{{ $isYes ? $iconChecked : $iconEmpty }}" width="18px"><span
                                                    class="radio-text"> Ya</span>
                                            </span>
                                        </span>
                                        <span class="radio-line">
                                            <span class="image-and-text">
                                                <img src="{{ $isNo ? $iconChecked : $iconEmpty }}" width="18px"><span
                                                    class="radio-text"> Tidak</span>
                                            </span>
                                        </span>
                                    @endforelse
                                </div>
                            @break

                            {{-- Multiple choice --}}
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
                                <div style="margin-top:6px;">
                                    @foreach ($opts as $opt)
                                        <div class="image-and-text" style="margin-bottom:2px;">
                                            <img src="{{ !empty($opt['selected']) ? $iconChecked : $iconEmpty }}"
                                                width="18px">
                                            <span class="radio-text"> {{ $opt['option_text'] ?? '-' }}</span>
                                        </div><br>
                                    @endforeach
                                </div>
                            @break

                            {{-- Yes/No with additional question --}}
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

                                <div class="q-answers" style="margin-top:6px;">
                                    <span class="radio-line">
                                        <span class="image-and-text">
                                            <img src="{{ $normYN === 'yes' ? $iconChecked : $iconEmpty }}" width="18px"><span
                                                class="radio-text"> Ya</span>
                                        </span>
                                    </span>
                                    <span class="radio-line">
                                        <span class="image-and-text">
                                            <img src="{{ $normYN === 'no' ? $iconChecked : $iconEmpty }}" width="18px"><span
                                                class="radio-text"> Tidak</span>
                                        </span>
                                    </span>
                                </div>

                                @if ($normYN === 'yes')
                                    <div style="margin-top:6px;">
                                        <p><strong>Pertanyaan Tambahan:</strong> {{ $qYes ?: '-' }}</p>
                                        <p><strong>Jawaban:</strong> {{ $aYes === '' || $aYes === null ? '-' : $aYes }}</p>
                                    </div>
                                @elseif($normYN === 'no')
                                    <div style="margin-top:6px;">
                                        <p><strong>Pertanyaan Tambahan (No):</strong> {{ $qNo ?: '-' }}</p>
                                        <p><strong>Jawaban:</strong> {{ $aNo === '' || $aNo === null ? '-' : $aNo }}</p>
                                    </div>
                                @endif
                            @break

                            {{-- Additional type with child question --}}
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

                                <div class="box" style="margin-top:6px;">{{ $mainAnswer }}</div>
                                @if ($childQ)
                                    <div style="margin-top:8px;">
                                        <p><strong>Pertanyaan Tambahan:</strong> {{ $childQ }}</p>
                                        @if ($childTyp === 'yes_or_no')
                                            <div class="q-answers">
                                                <span class="radio-line">
                                                    <span class="image-and-text">
                                                        <img src="{{ $childYN === 'yes' ? $iconChecked : $iconEmpty }}"
                                                            width="18px"><span class="radio-text"> Ya</span>
                                                    </span>
                                                </span>
                                                <span class="radio-line">
                                                    <span class="image-and-text">
                                                        <img src="{{ $childYN === 'no' ? $iconChecked : $iconEmpty }}"
                                                            width="18px"><span class="radio-text"> Tidak</span>
                                                    </span>
                                                </span>
                                            </div>
                                        @else
                                            <p><strong>Jawaban:</strong> {{ $childView }}</p>
                                        @endif
                                    </div>
                                @endif
                            @break

                            {{-- Nested questionnaire --}}
                            @case('7')
                                <div class="q-answers" style="margin-top:6px;">
                                    <span class="radio-line">
                                        <span class="image-and-text">
                                            <img src="{{ $lowerAnswer === 'yes' ? $iconChecked : $iconEmpty }}"
                                                width="18px"><span class="radio-text"> Ya</span>
                                        </span>
                                    </span>
                                    <span class="radio-line">
                                        <span class="image-and-text">
                                            <img src="{{ $lowerAnswer === 'no' ? $iconChecked : $iconEmpty }}"
                                                width="18px"><span class="radio-text"> Tidak</span>
                                        </span>
                                    </span>
                                </div>

                                @if (!empty($item['nested']) && is_array($item['nested']))
                                    <div style="margin-left:10mm; margin-top:4px;">
                                        @foreach ($item['nested'] as $nested)
                                            <p><strong>- {{ $nested['question'] ?? '-' }}</strong></p>
                                            <div class="box">{{ $nested['answer'] ?? '-' }}</div>
                                        @endforeach
                                    </div>
                                @endif
                            @break

                            {{-- KTP Upload (OCR fields) --}}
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

                                <div class="box" style="margin-top:6px;">
                                    <table class="table" cellspacing="0" cellpadding="0">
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

                            {{-- Default fallback --}}

                            @default
                                <div class="box" style="margin-top:4px;">{{ $answer }}</div>
                        @endswitch
                    </td>
                </tr>
                {{-- spacer antar pertanyaan --}}
                <tr>
                    <td style="height:6px;"></td>
                    <td></td>
                </tr>
            @endforeach

            {{-- Pernyataan --}}
            <tr>
                <td colspan="2" style="width:250mm;">
                    Dengan ini Saya <strong>MENYATAKAN</strong> bahwa Saya telah membaca, memahami informasi dan manfaat
                    asuransi ini serta
                    telah menjawab dengan lengkap, benar dan sejujur-jujurnya seluruh pertanyaan di atas, serta
                    menyetujui bahwa Penanggung
                    berhak untuk membatalkan perjanjian asuransi ini sejak awal dan tidak wajib membayar klaim manfaat
                    asuransi dan
                    ganti rugi apapun, apabila pernyataan dan jawaban yang saya sampaikan tidak benar dan tidak sesuai
                    dengan kondisi
                    yang sebenarnya.
                </td>
            </tr>
            <tr>
                <td colspan="2" style="width:250mm;">
                    <br>
                    <div class="image-and-text">
                        <img src="https://esim.ciputralife.com/assets/images/target-dana/check-approve.png"
                            width="24px">
                        <p><b>Setuju</b></p>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    {{-- MSG FOOTER --}}
    <table class="table-msg" cellspacing="0" cellpadding="0">
        <tr>
            <td>
                <p>
                    Sesuai pengisian yang dilakukan Pemegang Polis secara elektronik melalui
                    www.ciputraeclub.co.id pada tanggal {{ $Formated_Date_Time ?? '-' }} WIB
                </p>
            </td>
        </tr>
    </table>

</body>

</html>
