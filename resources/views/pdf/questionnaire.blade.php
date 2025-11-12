{{-- resources/views/pdf/questionnaire.blade.php --}}
@php
    $schema = $schema ?? [];
    $answers = $answers ?? [];
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>{{ $title ?? 'Questionnaire PDF' }}</title>
    <style>
        @page {
            margin: 112px 40px 80px 40px;
        }

        /* 80 header + 32 gap */

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #111;
        }

        /* Header & Footer fixed */
        header {
            position: fixed;
            top: -80px;
            left: 0;
            right: 0;
            height: 80px;
        }

        footer {
            position: fixed;
            bottom: -60px;
            left: 0;
            right: 0;
            height: 60px;
        }

        .hr {
            height: 1px;
            background: #e5e7eb;
            border: 0;
            margin: 8px 0 12px;
        }

        /* Pagination */
        .page-num:after {
            content: counter(page) " / " counter(pages);
        }

        /* Titles */
        .title {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 6px;
        }

        .subtitle {
            font-size: 12px;
            color: #374151;
        }

        /* Sections */
        .section {
            page-break-inside: avoid;
            margin-bottom: 12px;
        }

        .q {
            margin-bottom: 6px;
        }

        .q-label {
            font-weight: bold;
            margin-bottom: 4px;
        }

        .q-value {
            margin-left: 8px;
        }

        /* Avoid breaking complex blocks */
        .avoid-break {
            page-break-inside: avoid;
        }

        /* Table-like layout for Q/A */
        .row {
            display: block;
        }

        .row .cell-label {
            display: inline-block;
            width: 34%;
            vertical-align: top;
            font-weight: bold;
        }

        .row .cell-value {
            display: inline-block;
            width: 64%;
            vertical-align: top;
            font-weight: bold;
        }

        /* Small utilities */
        .muted {
            color: #6b7280;
            font-size: 10px;
        }

        .badge {
            display: inline-block;
            padding: 2px 6px;
            border: 1px solid #9ca3af;
            border-radius: 4px;
            font-size: 10px;
        }

        .img {
            max-width: 100%;
            height: auto;
        }

        /* Styles dipakai di renderer jawaban */
        .box {
            border: 1px solid #d1d5db;
            padding: 6px 8px;
            border-radius: 4px;
            background: #fafafa;
            display: inline-block;
            max-width: 100%;
            word-wrap: break-word;
        }

        .q-answers {
            margin: 6px 0 2px;
        }

        /* =============== [LABEL WRAPPER] =============== */
        /* radio: default inline (mudah untuk Ya/Tidak horizontal) */
        .radio-label{
        display:inline-block;
        vertical-align:middle;
        margin:0 12px 4px 0;
        font-size:11px;
        }
        /* checkbox: default vertikal rapi */
        .checkbox-label{
        display:block;
        vertical-align:middle;
        margin:0 0 4px 0;
        font-size:11px;
        }

        /* =============== [RADIO ONLY] =============== */
        .radio{
        width:12px; height:12px;
        border:1px solid #333; border-radius:50%;
        display:inline-block; position:relative; margin-right:6px;
        vertical-align:middle;
        }
        .radio .fill{
        display:none; position:absolute; left:50%; top:50%;
        width:6px; height:6px; margin-left:-3px; margin-top:-3px;
        border-radius:50%; background:#333;
        }
        .radio.is-checked .fill{ display:block; }

        /* =============== [CHECKBOX ONLY] =============== */
        .checkbox{
        width:12px; height:12px;
        border:1px solid #333; border-radius:2px;
        display:inline-block; position:relative; margin-right:6px;
        vertical-align:middle;
        }
        .checkbox .fill{
        display:none; position:absolute; left:50%; top:50%;
        width:8px; height:8px; margin-left:-4px; margin-top:-4px;
        background:#333; border-radius:1px;
        }
        .checkbox.is-checked .fill{ display:block; }

        /* =============== [HELPERS] =============== */
        .radio-text, .checkbox-text{ display:inline-block; vertical-align:middle; }

        /* Multiple choice group tetap vertikal */
        .multiple-choice-group{
        display:block; margin-top:2px;
        }
    </style>
</head>

<body>

    {{-- HEADER --}}
    <header class="avoid-break">
        <table width="100%">
            <tr>
                <td width="20%">
                    <img src="{{ public_path('assets/images/logo.png') }}" alt="Logo" style="height:50px;">
                </td>
                <td width="80%" align="right">
                    <div class="title">{{ $company ?? 'Questionnaire Asuransi Ciputra Life' }}</div>
                    <div class="subtitle">Questionnaire ID : {{ $qnr_id ?? '-' }}</div>
                    <div class="muted">Generated at: {{ $generated_at ?? now()->format('d M Y H:i') }}</div>
                </td>
            </tr>
        </table>
        <div class="hr"></div>
    </header>

    {{-- FOOTER --}}
    <footer class="avoid-break">
        <div class="hr"></div>
        <table width="100%">
            <tr>
                <td class="muted">© {{ date('Y') }} {{ $company ?? 'Ciputra Life' }} — Confidential</td>
                <td align="right" class="muted">Halaman <span class="page-num"></span></td>
            </tr>
        </table>
    </footer>

    <main>
        {{-- HERO / SUMMARY --}}
        <div class="section avoid-break">
            <br />
            <div class="row"><span class="cell-label">QNR ID</span><span
                    class="cell-value">{{ $qnr_id }}</span></div>
            <div class="row"><span class="cell-label">Nama Kuesioner</span><span
                    class="cell-value">{{ $questionnaire_name ?? '-' }}</span></div>
            <div class="row"><span class="cell-label">Deskripsi</span><span
                    class="cell-value">{{ $questionnaire_description ?? '-' }}</span></div>
            @if (!empty($instance?->external_id))
                <div class="row"><span class="cell-label">External ID</span><span
                        class="cell-value">{{ $instance->external_id }}</span></div>
            @endif
        </div>

        {{-- ========== DAFTAR PERTANYAAN + JAWABAN ========== --}}
        @php
            $toArray =
                $toArray ??
                function ($v) {
                    if (is_array($v)) {
                        return $v;
                    }
                    if (is_string($v)) {
                        $d = json_decode($v, true);
                        if (json_last_error() === JSON_ERROR_NONE && is_array($d)) {
                            return $d;
                        }
                    }
                    return [];
                };
            $norm =
                $norm ??
                function ($s) {
                    return strtolower(trim(is_scalar($s) ? (string) $s : ''));
                };
            $aliasYN =
                $aliasYN ??
                function ($s, $yes = 'ya', $no = 'tidak') use ($norm) {
                    $n = $norm($s);
                    if (in_array($n, ['1', 'true', 'yes', 'y', 'iya', 'ya', 'setuju'])) {
                        return $yes;
                    }
                    if (in_array($n, ['0', 'false', 'no', 'n', 'tidak', 'gak', 'enggak'])) {
                        return $no;
                    }
                    return $n;
                };
        @endphp

        @foreach ($answers as $index => $item)
            @php
                $type = (string) ($item['type'] ?? ($item['question_type'] ?? ''));
                $question = $item['question'] ?? ($item['question_desc'] ?? '-');

                // FLAT coalesce: ambil jawaban dari semua kemungkinan key builder
                $answer =
                    $item['answer'] ??
                    ($item['value'] ??
                        ($item['answer_value'] ??
                            ($item['answer_text'] ??
                                ($item['simple_text'] ??
                                    ($item['format_date'] ??
                                        ($item['yes_or_no_with_other_question'] ??
                                            ($item['for_answer_with_nested_questionnaire'] ??
                                                ($item['upload_ktp'] ?? null))))))));

                $lowerAnswer = is_string($answer) ? strtolower($answer) : '';
            @endphp

            <div class="section">
                <div class="q">
                    <p class="q-label">{{ $index + 1 . '. ' }}{{ $question }}</p>

                    @switch($type)
                        @case('1')
                            {{-- SIMPLE TEXT --}}
                            <div class="box">{{ $answer !== null && $answer !== '' ? $answer : '-' }}</div>
                        @break

                        @case('2')
                            {{-- FORMAT DATE --}}
                            @php
                                $raw = $answer ?? ($item['format_date'] ?? '');
                                try {
                                    $formatted = $raw ? \Carbon\Carbon::parse($raw)->format('d/m/Y') : '-';
                                } catch (\Exception $e) {
                                    $formatted = (string) ($raw ?: '-');
                                }
                            @endphp
                            <div class="box">{{ $formatted }}</div>
                        @break

                        @case('3')
    {{-- SINGLE CHOICE --}}
    @php
        $rawOptions   = $toArray($item['single_choice_options'] ?? ($item['options'] ?? []));
        $options      = [];
        $valueToLabel = [];

        foreach ($rawOptions as $row) {
            if (is_array($row)) {
                $label = $row['option_text'] ?? ($row['label'] ?? ($row['text'] ?? ($row['name'] ?? ($row['value'] ?? ''))));
                $value = $row['value'] ?? null;
                $label = (string) $label;
                if ($label !== '') $options[] = $label;
                if ($value !== null) $valueToLabel[(string)$value] = $label;
            } else {
                $label = (string) $row;
                if ($label !== '') $options[] = $label;
            }
        }
        $options = array_values(array_unique($options));

        $rawVal = $answer
            ?? ($item['selected_value']
            ?? ($item['selected_label']
            ?? ($item['selected']
            ?? ($item['answer_index'] ?? null))));

        if (is_array($rawVal)) {
            $ansValue   = $rawVal['value'] ?? null;
            $ansLabel   = $rawVal['label'] ?? ($rawVal['text'] ?? null);
            $currentRaw = $ansValue ?? ($ansLabel ?? '');
        } else {
            $currentRaw = is_bool($rawVal) ? ($rawVal ? 'ya' : 'tidak') : (string)($rawVal ?? '');
        }

        if ($currentRaw !== '' && is_numeric($currentRaw)) {
            $idx = (int)$currentRaw;
            if (isset($options[$idx])) {
                $currentRaw = (string)$options[$idx];
            } elseif ($idx > 0 && isset($options[$idx - 1])) {
                $currentRaw = (string)$options[$idx - 1];
            }
        } else {
            if ($currentRaw !== '' && isset($valueToLabel[$currentRaw])) {
                $currentRaw = $valueToLabel[$currentRaw];
            } elseif ($currentRaw !== '' && !empty($rawOptions) && is_array($rawOptions[0] ?? null)) {
                foreach ($rawOptions as $row) {
                    $lbl = $row['option_text'] ?? ($row['label'] ?? ($row['text'] ?? ($row['name'] ?? '')));
                    $val = $row['value'] ?? null;
                    if ($val !== null && $norm($val) === $norm($currentRaw)) { $currentRaw = (string)$lbl; break; }
                }
            }
        }

        $currentAliased = $aliasYN($currentRaw, 'ya', 'tidak');
    @endphp

    <div class="q-answers">
        @forelse($options as $label)
            @php $checked = $aliasYN($label,'ya','tidak') === $currentAliased; @endphp
            <span class="radio-label">
                <span class="radio {{ $checked ? 'is-checked' : '' }}"><span class="fill"></span></span>
                <span class="radio-text">{{ $label !== '' ? $label : '-' }}</span>
            </span>
        @empty
            @php $isYes = $currentAliased === 'ya'; $isNo = $currentAliased === 'tidak'; @endphp
            <span class="radio-label">
                <span class="radio {{ $isYes ? 'is-checked' : '' }}"><span class="fill"></span></span>
                <span class="radio-text">Ya</span>
            </span>
            <span class="radio-label">
                <span class="radio {{ $isNo ? 'is-checked' : '' }}"><span class="fill"></span></span>
                <span class="radio-text">Tidak</span>
            </span>
        @endforelse
    </div>
@break


                       @case('4')
    {{-- MULTIPLE CHOICE --}}
    @php
        $rawOpts = $toArray($item['multiple_choice_options'] ?? ($item['options'] ?? []));

        $selectedSet = [];

        $answerRaw = $answer
            ?? ($item['selected_values']
            ?? ($item['selected_labels']
            ?? ($item['selected'] ?? null)));

        $pushToSet = function($v) use (&$selectedSet, $norm) {
            if ($v === null) return;
            if (is_array($v)) {
                foreach ($v as $vv) {
                    if (is_array($vv)) {
                        $lbl = $vv['option_text'] ?? ($vv['label'] ?? ($vv['text'] ?? ($vv['name'] ?? ($vv['value'] ?? ''))));
                        if ($lbl !== '') $selectedSet[$norm($lbl)] = true;
                        if (!empty($vv['value'])) $selectedSet[$norm($vv['value'])] = true;
                        if (!empty($vv['selected']) && $lbl !== '') $selectedSet[$norm($lbl)] = true;
                    } else {
                        $s = trim((string)$vv);
                        if ($s !== '') $selectedSet[$norm($s)] = true;
                    }
                }
            } else {
                $s = trim((string)$v);
                if ($s === '') return;
                $dec = json_decode($s, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($dec)) {
                    $dec = array_values($dec);
                    foreach ($dec as $vv) {
                        if (is_array($vv)) {
                            $lbl = $vv['option_text'] ?? ($vv['label'] ?? ($vv['text'] ?? ($vv['name'] ?? ($vv['value'] ?? ''))));
                            if ($lbl !== '') $selectedSet[$norm($lbl)] = true;
                            if (!empty($vv['value'])) $selectedSet[$norm($vv['value'])] = true;
                            if (!empty($vv['selected']) && $lbl !== '') $selectedSet[$norm($lbl)] = true;
                        } else {
                            $ss = trim((string)$vv);
                            if ($ss !== '') $selectedSet[$norm($ss)] = true;
                        }
                    }
                } else {
                    foreach (explode(',', $s) as $part) {
                        $ss = trim($part);
                        if ($ss !== '') $selectedSet[$norm($ss)] = true;
                    }
                }
            }
        };
        $pushToSet($answerRaw);

        $opts = [];
        if (!empty($rawOpts)) {
            foreach ($rawOpts as $row) {
                if (is_array($row)) {
                    $label = $row['option_text'] ?? ($row['label'] ?? ($row['text'] ?? ($row['name'] ?? ($row['value'] ?? ''))));
                    $value = $row['value'] ?? null;
                    $sel   = isset($row['selected']) ? (bool)$row['selected'] : false;

                    if (!$sel && !empty($selectedSet)) {
                        $sel = isset($selectedSet[$norm($label)]) || ($value !== null && isset($selectedSet[$norm($value)]));
                    }

                    $label = (string)$label;
                    if ($label !== '') $opts[] = ['option_text' => $label, 'selected' => $sel];
                } else {
                    $label = (string)$row;
                    $sel   = !empty($selectedSet) && isset($selectedSet[$norm($label)]);
                    if ($label !== '') $opts[] = ['option_text' => $label, 'selected' => $sel];
                }
            }
        } else {
            if (!empty($selectedSet)) {
                foreach (array_keys($selectedSet) as $key) {
                    $opts[] = ['option_text' => $key, 'selected' => true];
                }
            }
        }

        $seen = [];
        $final = [];
        foreach ($opts as $o) {
            $k = $norm($o['option_text']);
            if (!isset($seen[$k])) {
                $seen[$k] = count($final);
                $final[] = $o;
            } else {
                if ($o['selected']) $final[$seen[$k]]['selected'] = true;
            }
        }
        $opts = $final;
    @endphp

    <div class="multiple-choice-group">
        @forelse ($opts as $opt)
            @php $checked = !empty($opt['selected']); @endphp
            <label class="checkbox-label">
                <span class="checkbox {{ $checked ? 'is-checked' : '' }}"><span class="fill"></span></span>
                <span class="checkbox-text">{{ $opt['option_text'] ?? '-' }}</span>
            </label>
        @empty
            <div class="box">-</div>
        @endforelse
    </div>
@break


                        @case('5')
                            {{-- YES/NO + ADDITIONAL --}}
                            @php
                                $raw = $answer ?? ($item['yes_or_no_with_other_question'] ?? null);
                                $normYN = is_bool($raw) ? ($raw ? 'yes' : 'no') : $aliasYN($raw, 'yes', 'no');
                                $qYes = $item['question_additional'] ?? null;
                                $aYes = $item['answer_additional'] ?? null;
                                $qNo = $item['question_additional_no'] ?? null;
                                $aNo = $item['answer_additional_no'] ?? null;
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
                                <div class="q-value" style="margin-top:6px;">
                                    <p><strong>Pertanyaan Tambahan:</strong> {{ $qYes ?: '-' }}</p>
                                    <p><strong>Jawaban:</strong> {{ $aYes === '' || $aYes === null ? '-' : $aYes }}</p>
                                </div>
                            @elseif($normYN === 'no')
                                <div class="q-value" style="margin-top:6px;">
                                    <p><strong>Pertanyaan Tambahan (No):</strong> {{ $qNo ?: '-' }}</p>
                                    <p><strong>Jawaban:</strong> {{ $aNo === '' || $aNo === null ? '-' : $aNo }}</p>
                                </div>
                            @endif
                        @break

                        @case('6')
                            {{-- CHILD QUESTION --}}
                            @php
                                $mainAnswer = is_array($answer)
                                    ? json_encode($answer, JSON_UNESCAPED_UNICODE)
                                    : (string) ($answer ?? '');
                                $childQ =
                                    $item['question_additional_type_with_child_question'] ??
                                    ($item['child_question'] ?? null);
                                $childTyp =
                                    $item['question_additional_type_with_child_question_options'] ??
                                    ($item['child_type'] ?? null);
                                $childTyp = is_string($childTyp) ? strtolower($childTyp) : $childTyp;
                                $childRaw =
                                    $item['answer_additional_type_with_child_question'] ??
                                    ($item['answer_additional'] ?? ($item['child_answer'] ?? null));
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
                                        $childYN = is_bool($childRaw)
                                            ? ($childRaw
                                                ? 'yes'
                                                : 'no')
                                            : (in_array($norm($childRaw), [
                                                '1',
                                                'true',
                                                'yes',
                                                'y',
                                                'iya',
                                                'ya',
                                                'setuju',
                                            ])
                                                ? 'yes'
                                                : (in_array($norm($childRaw), [
                                                    '0',
                                                    'false',
                                                    'no',
                                                    'n',
                                                    'tidak',
                                                    'gak',
                                                    'enggak',
                                                ])
                                                    ? 'no'
                                                    : $norm($childRaw)));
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
                            <div class="box">{{ $mainAnswer !== '' ? $mainAnswer : '-' }}</div>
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
                            {{-- YES/NO + NESTED QUESTIONNAIRE --}}
                            @php
                                $rawYN = $answer ?? ($item['for_answer_with_nested_questionnaire'] ?? null);
                                $normYN = is_bool($rawYN) ? ($rawYN ? 'yes' : 'no') : $aliasYN($rawYN, 'yes', 'no');
                            @endphp
                            <span class="radio-label"><span
                                    class="radio {{ $normYN === 'yes' ? 'is-checked' : '' }}"></span><span
                                    class="radio-text">Ya</span></span>
                            <span class="radio-label"><span
                                    class="radio {{ $normYN === 'no' ? 'is-checked' : '' }}"></span><span
                                    class="radio-text">Tidak</span></span>
                            @if (!empty($item['nested']) && is_array($item['nested']))
                                <div style="margin-left:20px; margin-top:6px;">
                                    @foreach ($item['nested'] as $nested)
                                        <p><strong>- {{ $nested['question'] ?? ($nested['question_desc'] ?? '-') }}</strong>
                                        </p>
                                        <div class="box">{{ $nested['answer'] ?? ($nested['simple_text'] ?? '-') }}</div>
                                    @endforeach
                                </div>
                            @endif
                        @break

                        @case('8')
                            {{-- UPLOAD KTP (OCR) --}}
                            @php
                                $ans = $answer ?? ($item['ktp_result'] ?? []);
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
                            {{-- FALLBACK --}}
                            <div class="box">
                                {{ is_scalar($answer) ? ($answer === '' ? '-' : $answer) : json_encode($answer, JSON_UNESCAPED_UNICODE) }}
                            </div>
                    @endswitch
                </div>
            </div>
        @endforeach
        {{-- ========== /END FOREACH ========== --}}

        {{-- Pernyataan (sesuai UI) --}}
        @php
            // set true/false dari sumber datamu bila ada:
            $consentChecked = !empty($instance?->consent) || (!empty($meta?['consent']) && $meta['consent'] === true);
        @endphp

        {{-- Pernyataan --}}
        <div class="section avoid-break">
            <span class="badge">Pernyataan</span>

            <div class="box" style="margin-top:6px;">
                <div style="line-height:1.5;">
                    Dengan ini Saya <strong>MENYATAKAN</strong> bahwa Saya telah membaca, memahami informasi dan manfaat
                    asuransi ini serta telah menjawab dengan lengkap, benar dan sejujur-jujurnya seluruh pertanyaan di atas,
                    serta menyetujui bahwa Penanggung berhak untuk membatalkan perjanjian asuransi ini sejak awal dan tidak
                    wajib membayar klaim manfaat asuransi dan ganti rugi apapun, apabila pernyataan dan jawaban yang saya
                    sampaikan tidak benar dan tidak sesuai dengan kondisi yang sebenarnya.
                </div>
            </div>

            <div style="margin-top:8px;">
                <label class="checkbox-label" style="display:inline-block;">
                    <span class="checkbox {{ $consentChecked ? 'is-checked' : '' }}"><span class="fill"></span></span>
                    <span class="checkbox-text">Setuju</span>
                </label>
            </div>
        </div>
    </main>
</body>

</html>
