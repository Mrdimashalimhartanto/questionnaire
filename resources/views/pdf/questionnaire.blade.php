{{-- resources/views/pdf/questionnaire.blade.php --}}
@php
    $schema  = $schema  ?? [];
    $answers = $answers ?? [];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title ?? 'Questionnaire PDF' }}</title>
    <style>
        /* ===== Page box =====
        * Top margin 112 = header 80 + gap 32 (tetap)
        * Bottom margin diperkecil dari 80 -> 64 agar ada ruang ekstra
        */
        @page { margin: 112px 40px 64px 40px; }

        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #111; }

        /* Header & Footer fixed */
        header { position: fixed; top: -80px; left: 0; right: 0; height: 80px; }
        footer { position: fixed; bottom: -60px; left: 0; right: 0; height: 60px; }

        .hr { height: 1px; background: #e5e7eb; border: 0; margin: 6px 0 10px; }

        /* Pagination */
        .page-num:after { content: counter(page) " / " counter(pages); }

        /* Sections & keep rules */
        .section { page-break-inside: avoid; margin-bottom: 10px; }
        .avoid-break, .keep-together { page-break-inside: avoid; }

        /* Titles */
        .title { font-size: 15px; font-weight: bold; margin-bottom: 4px; }
        .subtitle { font-size: 11px; color: #374151; }

        /* Table-like layout for summary */
        .row { display: block; }
        .row .cell-label { display: inline-block; width: 34%; vertical-align: top; font-weight: bold; }
        .row .cell-value { display: inline-block; width: 64%; vertical-align: top; font-weight: normal; }

        /* Utilities */
        .muted { color: #6b7280; font-size: 9.8px; }
        .badge { display: inline-block; padding: 2px 6px; border: 1px solid #9ca3af; border-radius: 4px; font-size: 10px; }
        .img { max-width: 100%; height: auto; }

        /* Q & A */
        .q { margin-bottom: 4px; }
        .q-label { font-weight: bold; margin-bottom: 4px; }
        .q-value { margin-left: 8px; }

        .box {
            border: 1px solid #d1d5db; padding: 5px 7px; border-radius: 4px;
            background: #fafafa; display: inline-block; max-width: 100%; word-wrap: break-word;
        }
        .q-answers { margin: 4px 0 0; }
        .answer {margin-top:8px;}

        /* Radio & Checkbox */
        .radio-label{ display:inline-block; vertical-align:middle; margin:0 10px 2px 0; font-size:10.5px; }
        .checkbox-label{ display: block; margin-bottom: 2px; font-size: 11px; }

        .radio{
            width:12px; height:12px; border:1px solid #333; border-radius:50%;
            display:inline-block; position:relative; margin-right:6px; vertical-align:middle;
        }
        .radio .fill{ display:none; position:absolute; left:50%; top:50%; width:6px; height:6px;
            margin-left:-3px; margin-top:-3px; border-radius:50%; background:#333; }
        .radio.is-checked .fill{ display:block; }

        .checkbox{
            width: 11px;
            height: 11px;
            border: 1px solid #0c8261;
            border-radius: 2px;
            display: inline-block;
            vertical-align: middle;
            margin-right: 5px;
            box-sizing: border-box;
        }

        /* === centang, bukan kotak solid === */
        .checkbox .fill{
        width: 100%;
        height: 100%;
    }
        /* .checkbox .fill{
            display:none;
            position:absolute;
            left:2px;
            top:0px;
            width:7px;
            height:10px;
            border-style: solid;
            border-color:#333;
            border-width:0 2px 2px 0;   
            transform: rotate(45deg);   
        } */
        .checkbox.is-checked .fill{
        background: #0c8261; /* fill ungu ketika dicentang */
    }
    .checkbox-text{
        vertical-align: middle;
    }

        .radio-text, .checkbox-text{ display:inline-block; vertical-align:middle; }

        .multiple-choice-group{ display:block; margin-top:1px; }

        /* Green headings & divider */
        .heading-green { color:#0f766e; font-weight:700; }
        .process-title { color:#0f766e; font-weight:700; margin: 2px 0 6px; }
        .hr-green { height:2px; background:#0f766e; border:0; margin:8px 0 10px; }

        /* Lists */
        ol.decimal { margin: 4px 0 0 16px; padding:0; list-style: decimal; }
        ol.alpha   { margin: 4px 0 0 20px; padding:0; list-style: lower-alpha; }

        .long-text { line-height:1.48; margin-top:4px; }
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
                <td class="muted">© {{ date('Y') }} {{ $company ?? 'Asuransi Ciputra Life' }} — Confidential</td>
                <td align="right" class="muted">Halaman <span class="page-num"></span></td>
            </tr>
        </table>
    </footer>

    <main>
        {{-- HERO / SUMMARY --}}
        <div class="section avoid-break">
            <br />
            <div class="row"><span class="cell-label">QNR ID</span><span class="cell-value">{{ $qnr_id }}</span></div>
            <div class="row"><span class="cell-label">Nama Kuesioner</span><span class="cell-value">{{ $questionnaire_name ?? '-' }}</span></div>
            <div class="row"><span class="cell-label">Deskripsi</span><span class="cell-value">{{ $questionnaire_description ?? '-' }}</span></div>
            @if (!empty($instance?->external_id))
                <div class="row"><span class="cell-label">External ID</span><span class="cell-value">{{ $instance->external_id }}</span></div>
            @endif
        </div>

        {{-- PREFACE (gambar 2) --}}
        <div class="section avoid-break">
            <p class="heading-green">
                Program yang Anda ambil membutuhkan tambahan kelengkapan informasi berikut ini untuk dapat diproses lebih lanjut:
            </p>
            <ol class="decimal">
                <li>Konfirmasi Data Kesehatan</li>
                <li>Persetujuan terkait Pinjaman Premi Otomatis</li>
            </ol>
            <div class="hr-green"></div>
            <p class="process-title">Proses 1 : Questionnaire Asuransi Ciputra Indonesia</p>
        </div>

        {{-- ====== Q&A LOOP ====== --}}
        @php
            $toArray = $toArray ?? function ($v) {
                if (is_array($v)) return $v;
                if (is_string($v)) { $d = json_decode($v, true); if (json_last_error()===JSON_ERROR_NONE && is_array($d)) return $d; }
                return [];
            };
            $norm = $norm ?? function ($s) { return strtolower(trim(is_scalar($s) ? (string)$s : '')); };
            $aliasYN = $aliasYN ?? function ($s, $yes='ya', $no='tidak') use($norm) {
                $n = $norm($s);
                if (in_array($n,['1','true','yes','y','iya','ya','setuju'])) return $yes;
                if (in_array($n,['0','false','no','n','tidak','gak','enggak'])) return $no;
                return $n;
            };
        @endphp

       @foreach ($answers as $index => $item)
                @php
                    $type = (string) ($item['type'] ?? ($item['question_type'] ?? ''));
                    $question = $item['question'] ?? ($item['question_desc'] ?? '-');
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
                    $ansGap = 'margin-top:8px;'; // << jarak pertanyaan -> jawaban
                @endphp

                <div class="section">
                    <div class="q">
                        <p class="q-label">{{ $index + 1 . '. ' }}{{ $question }}</p>

                        @switch($type)
                            @case('1') {{-- SIMPLE TEXT --}}
                                <div class="answer" style="{{ $ansGap }}">
                                    <div class="box">{{ $answer !== null && $answer !== '' ? $answer : '-' }}</div>
                                </div>
                            @break

                            @case('2') {{-- FORMAT DATE --}}
                                @php
                                    $raw = $answer ?? ($item['format_date'] ?? '');
                                    try { $formatted = $raw ? \Carbon\Carbon::parse($raw)->format('d/m/Y') : '-'; }
                                    catch (\Exception $e) { $formatted = (string)($raw ?: '-'); }
                                @endphp
                                <div class="answer" style="{{ $ansGap }}">
                                    <div class="box">{{ $formatted }}</div>
                                </div>
                            @break

                            @case('3') {{-- SINGLE CHOICE --}}
                                @php
                                    $rawOptions   = $toArray($item['single_choice_options'] ?? ($item['options'] ?? []));
                                    $options      = [];
                                    $valueToLabel = [];
                                    foreach ($rawOptions as $row) {
                                        if (is_array($row)) {
                                            $label = $row['option_text'] ?? ($row['label'] ?? ($row['text'] ?? ($row['name'] ?? ($row['value'] ?? ''))));
                                            $value = $row['value'] ?? null;
                                            $label = (string)$label;
                                            if ($label !== '') $options[] = $label;
                                            if ($value !== null) $valueToLabel[(string)$value] = $label;
                                        } else {
                                            $label = (string)$row;
                                            if ($label !== '') $options[] = $label;
                                        }
                                    }
                                    $options = array_values(array_unique($options));

                                    $rawVal = $answer ?? ($item['selected_value'] ?? ($item['selected_label'] ?? ($item['selected'] ?? ($item['answer_index'] ?? null))));
                                    if (is_array($rawVal)) {
                                        $ansValue = $rawVal['value'] ?? null; $ansLabel = $rawVal['label'] ?? ($rawVal['text'] ?? null);
                                        $currentRaw = $ansValue ?? ($ansLabel ?? '');
                                    } else {
                                        $currentRaw = is_bool($rawVal) ? ($rawVal ? 'ya':'tidak') : (string)($rawVal ?? '');
                                    }

                                    if ($currentRaw !== '' && is_numeric($currentRaw)) {
                                        $idx = (int)$currentRaw;
                                        if (isset($options[$idx])) $currentRaw = (string)$options[$idx];
                                        elseif ($idx>0 && isset($options[$idx-1])) $currentRaw = (string)$options[$idx-1];
                                    } else {
                                        if ($currentRaw !== '' && isset($valueToLabel[$currentRaw])) $currentRaw = $valueToLabel[$currentRaw];
                                        elseif ($currentRaw !== '' && !empty($rawOptions) && is_array($rawOptions[0] ?? null)) {
                                            foreach ($rawOptions as $row) {
                                                $lbl = $row['option_text'] ?? ($row['label'] ?? ($row['text'] ?? ($row['name'] ?? '')));
                                                $val = $row['value'] ?? null;
                                                if ($val !== null && $norm($val) === $norm($currentRaw)) { $currentRaw = (string)$lbl; break; }
                                            }
                                        }
                                    }
                                    $currentAliased = $aliasYN($currentRaw, 'ya', 'tidak');
                                @endphp
                                <div class="answer q-answers" style="{{ $ansGap }}">
                                    @forelse($options as $label)
                                        @php $checked = $aliasYN($label,'ya','tidak') === $currentAliased; @endphp
                                        <span class="radio-label">
                                            <span class="radio {{ $checked ? 'is-checked' : '' }}"><span class="fill"></span></span>
                                            <span class="radio-text">{{ $label !== '' ? $label : '-' }}</span>
                                        </span>
                                    @empty
                                        @php $isYes = $currentAliased === 'ya'; $isNo = $currentAliased === 'tidak'; @endphp
                                        <span class="radio-label"><span class="radio {{ $isYes ? 'is-checked' : '' }}"><span class="fill"></span></span><span class="radio-text">Ya</span></span>
                                        <span class="radio-label"><span class="radio {{ $isNo ? 'is-checked' : '' }}"><span class="fill"></span></span><span class="radio-text">Tidak</span></span>
                                    @endforelse
                                </div>
                            @break

                            @case('4') {{-- MULTIPLE CHOICE --}}
                                @php
                                    // Helper normalisasi label
                                    $norm = function ($v) {
                                        return mb_strtolower(trim((string) $v));
                                    };

                                    $opts = [];

                                    /*
                                    * 1) MODE LEGACY: utamakan data dari jawaban (seperti code lama)
                                    *    - Kalau $answer (atau JSON-nya) adalah array of object
                                    *      yang punya option_text/label/text/name/value,
                                    *      maka anggap LIST LENGKAP (termasuk yang tidak selected).
                                    */
                                    $answerArr = null;
                                    if (is_array($answer)) {
                                        $answerArr = $answer;
                                    } elseif (is_string($answer) && $answer !== '') {
                                        $decoded = json_decode($answer, true);
                                        if (is_array($decoded)) {
                                            $answerArr = $decoded;
                                        }
                                    }

                                    $usedLegacy = false;

                                    if (is_array($answerArr) && !empty($answerArr)) {
                                        $first = $answerArr[0];

                                        if (is_array($first) && (
                                            array_key_exists('option_text', $first) ||
                                            array_key_exists('label', $first) ||
                                            array_key_exists('text', $first) ||
                                            array_key_exists('name', $first) ||
                                            array_key_exists('value', $first)
                                        )) {
                                            // ✅ Jawaban sudah format lengkap → pakai langsung (mirip code lama)
                                            foreach ($answerArr as $row) {
                                                if (is_array($row)) {
                                                    $label =
                                                        $row['option_text']
                                                        ?? ($row['label']
                                                        ?? ($row['text']
                                                        ?? ($row['name']
                                                        ?? ($row['value'] ?? ''))));

                                                    $label = trim((string) $label);
                                                    if ($label === '') continue;

                                                    $selected = array_key_exists('selected', $row)
                                                        ? (bool) $row['selected']
                                                        : true; // default true seperti code lama

                                                    $opts[] = [
                                                        'option_text' => $label,
                                                        'selected'    => $selected,
                                                    ];
                                                } else {
                                                    // array of string → semua dianggap selected (lama juga begitu)
                                                    $lbl = trim((string) $row);
                                                    if ($lbl === '') continue;
                                                    $opts[] = [
                                                        'option_text' => $lbl,
                                                        'selected'    => true,
                                                    ];
                                                }
                                            }

                                            $usedLegacy = true;
                                        }
                                    }

                                    /*
                                    * 2) Kalau mode legacy TIDAK kepakai (jawaban bukan array lengkap),
                                    *    baru pakai logic schema + selectedMap (versi “pintar”).
                                    */
                                    if (!$usedLegacy) {
                                        // 0. Ambil schema question by index (semua opsi dari builder)
                                        $schemaItem  = $schema[$index] ?? null;
                                        $builderOpts = [];

                                        if (is_array($schemaItem)) {
                                            $builderOpts = $toArray(
                                                $schemaItem['multiple_choice_options'] ?? ($schemaItem['options'] ?? [])
                                            );
                                        }

                                        // Fallback kalau schema kosong → ambil dari item (jawaban)
                                        if (empty($builderOpts)) {
                                            $builderOpts = $toArray(
                                                $item['multiple_choice_options'] ?? ($item['options'] ?? [])
                                            );
                                        }

                                        // 1. Kumpulkan label yang DIPILIH user
                                        $answerRaw = $answer
                                            ?? ($item['selected_values']
                                            ?? ($item['selected_labels']
                                            ?? ($item['selected'] ?? null)));

                                        $selectedMap = [];
                                        $labelMap    = [];

                                        $pushSelected = function ($lbl) use (&$selectedMap, &$labelMap, $norm) {
                                            $lbl = trim((string) $lbl);
                                            if ($lbl === '') return;

                                            $key = $norm($lbl);
                                            $selectedMap[$key] = true;

                                            if (!isset($labelMap[$key])) {
                                                $labelMap[$key] = $lbl;
                                            }
                                        };

                                        if (is_array($answerRaw)) {
                                            foreach ($answerRaw as $row) {
                                                if (is_array($row)) {
                                                    $lbl =
                                                        $row['option_text']
                                                        ?? ($row['label']
                                                        ?? ($row['text']
                                                        ?? ($row['name']
                                                        ?? ($row['value'] ?? ''))));

                                                    $sel = array_key_exists('selected', $row)
                                                        ? (bool) $row['selected']
                                                        : true;

                                                    if ($sel) {
                                                        $pushSelected($lbl);
                                                    }
                                                } else {
                                                    $pushSelected($row);
                                                }
                                            }
                                        } elseif (is_string($answerRaw) && $answerRaw !== '') {
                                            $decoded = json_decode($answerRaw, true);
                                            if (is_array($decoded)) {
                                                foreach ($decoded as $row) {
                                                    if (is_array($row)) {
                                                        $lbl =
                                                            $row['option_text']
                                                            ?? ($row['label']
                                                            ?? ($row['text']
                                                            ?? ($row['name']
                                                            ?? ($row['value'] ?? ''))));

                                                        $sel = array_key_exists('selected', $row)
                                                            ? (bool) $row['selected']
                                                            : true;

                                                        if ($sel) {
                                                            $pushSelected($lbl);
                                                        }
                                                    } else {
                                                        $pushSelected($row);
                                                    }
                                                }
                                            } else {
                                                foreach (explode(',', $answerRaw) as $part) {
                                                    $pushSelected($part);
                                                }
                                            }
                                        }

                                        // 2. Bentuk daftar opsi final dari schema
                                        $existingKeys = [];

                                        foreach ($builderOpts as $row) {
                                            if (is_array($row)) {
                                                $label =
                                                    $row['option_text']
                                                    ?? ($row['label']
                                                    ?? ($row['text']
                                                    ?? ($row['name']
                                                    ?? ($row['value'] ?? ''))));
                                            } else {
                                                $label = (string) $row;
                                            }

                                            $label = (string) $label;
                                            if ($label === '') continue;

                                            $key = $norm($label);
                                            $existingKeys[$key] = true;

                                            $opts[] = [
                                                'option_text' => $label,
                                                'selected'    => !empty($selectedMap[$key]),
                                            ];
                                        }

                                        // 3. Tambahkan opsi dari jawaban yang tidak ada di schema (kalau ada)
                                        foreach ($selectedMap as $key => $isSelected) {
                                            if (!isset($existingKeys[$key])) {
                                                $opts[] = [
                                                    'option_text' => $labelMap[$key] ?? $key,
                                                    'selected'    => true,
                                                ];
                                            }
                                        }
                                    }
                                @endphp

                                <div class="answer multiple-choice-group" style="{{ $ansGap }}">
                                    @forelse ($opts as $opt)
                                        @php $checked = !empty($opt['selected']); @endphp
                                        <label class="checkbox-label">
                                            <span class="checkbox {{ $checked ? 'is-checked' : '' }}">
                                                <span class="fill"></span>
                                            </span>
                                            <span class="checkbox-text">
                                                {{ $opt['option_text'] ?? '-' }}
                                            </span>
                                        </label>
                                    @empty
                                        <div>-</div>
                                    @endforelse
                                </div>
                            @break

                            @case('5') {{-- YES/NO WITH OTHER QUESTION --}}
                                @php
                                    $raw = $answer ?? ($item['yes_or_no_with_other_question'] ?? null);
                                    $normYN = is_bool($raw) ? ($raw ? 'yes' : 'no') : $aliasYN($raw, 'yes', 'no');
                                    $qYes = $item['question_additional'] ?? null;
                                    $aYes = $item['answer_additional'] ?? null;
                                    $qNo = $item['question_additional_no'] ?? null;
                                    $aNo = $item['answer_additional_no'] ?? null;
                                @endphp
                                <div class="answer q-answers" style="{{ $ansGap }}">
                                    <span class="radio-label"><span class="radio {{ $normYN === 'yes' ? 'is-checked' : '' }}"><span class="fill"></span></span><span class="radio-text">Ya</span></span>
                                    <span class="radio-label"><span class="radio {{ $normYN === 'no' ? 'is-checked' : '' }}"><span class="fill"></span></span><span class="radio-text">Tidak</span></span>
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

                            @case('6') {{-- WITH CHILD QUESTION --}}
                                @php
                                    $mainAnswer = is_array($answer) ? json_encode($answer, JSON_UNESCAPED_UNICODE) : (string)($answer ?? '');
                                    $childQ   = $item['question_additional_type_with_child_question'] ?? ($item['child_question'] ?? null);
                                    $childTyp = $item['question_additional_type_with_child_question_options'] ?? ($item['child_type'] ?? null);
                                    $childTyp = is_string($childTyp) ? strtolower($childTyp) : $childTyp;
                                    $childRaw = $item['answer_additional_type_with_child_question'] ?? ($item['answer_additional'] ?? ($item['child_answer'] ?? null));
                                    $childView = null; $childYN = null;
                                    switch ($childTyp) {
                                        case 'format_date':
                                            if (!empty($childRaw)) { try { $childView = \Carbon\Carbon::parse($childRaw)->format('d/m/Y'); } catch (\Exception $e) { $childView = (string)$childRaw; } }
                                            else { $childView = '-'; }
                                            break;
                                        case 'yes_or_no':
                                            $childYN = is_bool($childRaw) ? ($childRaw ? 'yes' : 'no') :
                                                (in_array($norm($childRaw), ['1','true','yes','y','iya','ya','setuju']) ? 'yes' :
                                                (in_array($norm($childRaw), ['0','false','no','n','tidak','gak','enggak']) ? 'no' : $norm($childRaw)));
                                            break;
                                        default:
                                            $childView = ($childRaw === '' || $childRaw === null) ? '-' :
                                                (is_array($childRaw) ? json_encode($childRaw, JSON_UNESCAPED_UNICODE) : (string)$childRaw);
                                            break;
                                    }
                                @endphp
                                <div class="answer" style="{{ $ansGap }}">
                                    <div class="box">{{ $mainAnswer !== '' ? $mainAnswer : '-' }}</div>
                                </div>
                                @if ($childQ)
                                    <div style="margin-top:6px;">
                                        <p><strong>Pertanyaan Tambahan:</strong> {{ $childQ }}</p>
                                        @if ($childTyp === 'yes_or_no')
                                            @php $isYes = $childYN === 'yes'; $isNo = $childYN === 'no'; @endphp
                                            <div class="q-answers" style="margin-top:4px;">
                                                <span class="radio-label"><span class="radio {{ $isYes ? 'is-checked' : '' }}"><span class="fill"></span></span><span class="radio-text">Ya</span></span>
                                                <span class="radio-label"><span class="radio {{ $isNo ? 'is-checked' : '' }}"><span class="fill"></span></span><span class="radio-text">Tidak</span></span>
                                            </div>
                                        @else
                                            <p><strong>Jawaban:</strong> {{ $childView }}</p>
                                        @endif
                                    </div>
                                @endif
                            @break

                            @case('7') {{-- YES/NO WITH NESTED --}}
                                @php
                                    $rawYN = $answer ?? ($item['for_answer_with_nested_questionnaire'] ?? null);
                                    $normYN = is_bool($rawYN) ? ($rawYN ? 'yes' : 'no') : $aliasYN($rawYN, 'yes', 'no');
                                @endphp
                                <div class="answer" style="{{ $ansGap }}">
                                    <span class="radio-label"><span class="radio {{ $normYN === 'yes' ? 'is-checked' : '' }}"><span class="fill"></span></span><span class="radio-text">Ya</span></span>
                                    <span class="radio-label"><span class="radio {{ $normYN === 'no' ? 'is-checked' : '' }}"><span class="fill"></span></span><span class="radio-text">Tidak</span></span>
                                </div>
                                @if (!empty($item['nested']) && is_array($item['nested']))
                                    <div style="margin-left:20px; margin-top:6px;">
                                        @foreach ($item['nested'] as $nested)
                                            <p><strong>- {{ $nested['question'] ?? ($nested['question_desc'] ?? '-') }}</strong></p>
                                            <div class="box">{{ $nested['answer'] ?? ($nested['simple_text'] ?? '-') }}</div>
                                        @endforeach
                                    </div>
                                @endif
                            @break

                            @case('8') {{-- KTP RESULT --}}
                                @php
                                    $ans = $answer ?? ($item['ktp_result'] ?? []);
                                    if (is_string($ans)) { $decoded = json_decode($ans, true); if (json_last_error()===JSON_ERROR_NONE && is_array($decoded)) $ans = $decoded; }
                                    $ans = is_array($ans) ? $ans : [];
                                    $nik = $ans['nik'] ?? '-'; $nama = $ans['nama'] ?? '-';
                                    $tempat_lahir = $ans['tempat_lahir'] ?? ($ans['tempat'] ?? '-');
                                    $tanggal_lahir = $ans['tanggal_lahir'] ?? ($ans['tgl_lahir'] ?? '-');
                                    $jk = $ans['jenis_kelamin'] ?? ($ans['gender'] ?? '-');
                                    $gol_darah = $ans['golongan_darah'] ?? ($ans['gol_darah'] ?? '-');
                                    $alamat = $ans['alamat'] ?? '-';
                                    $rt = $ans['rt'] ?? '-'; $rw = $ans['rw'] ?? '-';
                                    $kelurahan_desa = $ans['kelurahan_desa'] ?? ($ans['kelurahan'] ?? ($ans['desa'] ?? '-'));
                                    $kecamatan = $ans['kecamatan'] ?? '-';
                                    $agama = $ans['agama'] ?? '-';
                                    $status_kawin = $ans['status_perkawinan'] ?? ($ans['status'] ?? '-');
                                    $pekerjaan = $ans['pekerjaan'] ?? '-';
                                    $kewarganegaraan = $ans['kewarganegaraan'] ?? ($ans['kwn'] ?? '-');
                                    $berlaku_hingga = $ans['berlaku_hingga'] ?? ($ans['berlaku'] ?? '-');
                                @endphp
                                <div class="answer" style="{{ $ansGap }}">
                                    <div class="box">
                                        <table>
                                            <tr><td style="width:38%;">NIK</td><td>: {{ $nik }}</td></tr>
                                            <tr><td>Nama</td><td>: {{ $nama }}</td></tr>
                                            <tr><td>Tempat / Tanggal Lahir</td><td>: {{ $tempat_lahir }}{{ $tanggal_lahir ? ', ' . $tanggal_lahir : '' }}</td></tr>
                                            <tr><td>Jenis Kelamin</td><td>: {{ $jk }}</td></tr>
                                            <tr><td>Golongan Darah</td><td>: {{ $gol_darah }}</td></tr>
                                            <tr><td>Alamat</td><td>: {{ $alamat }}</td></tr>
                                            <tr><td>RT / RW</td><td>: {{ $rt }}/{{ $rw }}</td></tr>
                                            <tr><td>Kelurahan / Desa</td><td>: {{ $kelurahan_desa }}</td></tr>
                                            <tr><td>Kecamatan</td><td>: {{ $kecamatan }}</td></tr>
                                            <tr><td>Agama</td><td>: {{ $agama }}</td></tr>
                                            <tr><td>Status Perkawinan</td><td>: {{ $status_kawin }}</td></tr>
                                            <tr><td>Pekerjaan</td><td>: {{ $pekerjaan }}</td></tr>
                                            <tr><td>Kewarganegaraan</td><td>: {{ $kewarganegaraan }}</td></tr>
                                            <tr><td>Berlaku Hingga</td><td>: {{ $berlaku_hingga }}</td></tr>
                                        </table>
                                    </div>
                                </div>
                            @break

                            @default
                                <div class="answer" style="{{ $ansGap }}">
                                    <div class="box">
                                        {{ is_scalar($answer) ? ($answer === '' ? '-' : $answer) : json_encode($answer, JSON_UNESCAPED_UNICODE) }}
                                    </div>
                                </div>
                        @endswitch
                    </div>
                </div>
            @endforeach
        {{-- ====== /END Q&A ====== --}}

        {{-- ====== PERNYATAAN (revisi spacing agar lebih lega) ====== --}}
        @php
            $consentFromInstance = isset($instance) && !empty($instance->consent);
            $consentFromMeta = !empty(($meta['consent'] ?? null));
            $consentChecked = $consentFromInstance || $consentFromMeta;
        @endphp
       <div class="section keep-together" style="margin-top:16px;">

        <div style="margin-top:8px; line-height:1.55; text-align:justify;">
            <div>
                Dengan ini Saya <strong>MENYATAKAN</strong> bahwa Saya telah membaca, memahami informasi dan manfaat
                asuransi ini serta telah menjawab dengan lengkap, benar dan sejujur-jujurnya seluruh pertanyaan di atas,
                serta menyetujui bahwa Penanggung berhak untuk membatalkan perjanjian asuransi ini sejak awal dan tidak
                wajib membayar klaim manfaat asuransi dan ganti rugi apapun, apabila pernyataan dan jawaban yang saya
                sampaikan tidak benar dan tidak sesuai dengan kondisi yang sebenarnya.
            </div>
        </div>

        <div style="margin-top:10px;">
             <label class="checkbox-label" style="display:inline-block;">

                {{-- GANTI checkbox nya dengan image --}}
                <img src="{{ public_path('assets/images/check-approve.png') }}" 
                    alt="checked" 
                    style="width:14px; height:14px; margin-right:6px; vertical-align:middle;">

                <span class="checkbox-text">Setuju</span>
            </label>
        </div>
    </div>



       {{-- ====== PROSES 2 : Tetap dengan garis hijau ====== --}}
        <div class="section avoid-break" style="margin-top:20px;">
            {{-- ✅ ini garis hijau (boleh atur tebalnya di CSS .hr-green) --}}
            <div class="hr-green" style="margin-top:4px; margin-bottom:8px;"></div>

            <p class="process-title">
                Proses 2 : Persetujuan terkait Ketentuan Pinjaman Premi Otomatis
            </p>

            <div class="long-text">
                <ol class="decimal">
                    <li>Apabila pembayaran Premi tidak diterima sampai dengan berakhirnya Masa Leluasa, dan</li>
                    <li>Polis sudah memiliki Nilai Tunai,</li>
                </ol>

                <p class="long-text" style="margin-top:6px;">
                    Maka Penanggung akan memberlakukan Pinjaman Premi Otomatis untuk menjaga Polis tetap aktif dengan ketentuan sebagai berikut:
                </p>

                <ol class="alpha">
                    <li>Hanya berlaku dengan jumlah tunggakan premi lebih kecil atau sama dengan 80% dari Nilai Tunai setelah dikurangi kewajiban lain;</li>
                    <li>Selama berlakunya Pinjaman Premi Otomatis, Nilai Tunai yang terbentuk akan digunakan sebagai jaminan atas Pinjaman Premi Otomatis yang diberikan oleh Penanggung;</li>
                    <li>Pinjaman Premi Otomatis ini akan dikenakan bunga yang besarnya akan ditetapkan sesuai dengan ketentuan Penanggung dari waktu ke waktu;</li>
                    <li>Apabila selama berlakunya Pinjaman Premi Otomatis tersebut Nilai Tunai yang menjadi jaminan jumlahnya lebih kecil dari Premi tertunggak beserta beban bunga dan kewajiban lain (bila ada), maka Polis otomatis berakhir atau lapse sejak Tanggal Jatuh Tempo Premi terakhir yang tidak dibayar. Pemegang Polis dapat melakukan Pemulihan Polis dengan melunasi seluruh Premi yang tertunggak beserta beban bunga dan kewajiban lain (bila ada);</li>
                    <li>Apabila Pemegang Polis mempunyai hak menerima Manfaat Asuransi, maka Penanggung akan membayarkan Manfaat Asuransi setelah dipotong dengan seluruh premi yang tertunggak beserta beban bunga dan kewajiban lain (bila ada);</li>
                    <li>Apabila Pemegang Polis mengembalikan kepada Penanggung untuk memanfaatkan fasilitas Pinjaman Premi Otomatis, Pemegang Polis diwajibkan melunasi setiap dan seluruh premi yang tertunggak yang muncul dalam periode Pinjaman Premi Otomatis beserta beban bunga dan kewajiban lain (bila ada);</li>
                    <li>Informasi saldo Nilai Tunai yang terbentuk dan data Pinjaman Premi Otomatis beserta beban bunga dan kewajiban lain (bila ada) dapat diakses melalui Dashboard yang disediakan Penanggung;</li>
                    <li>Bapak/Ibu dapat membaca dan mempelajari lebih lanjut ketentuan Pinjaman Premi Otomatis ini di Ketentuan Polis dan juga di Ringkasan Informasi Produk dan Layanan yang kami kirimkan setelah Polis aktif.</li>
                </ol>

               <p class="long-text" style="margin-top:8px;">
                    Saya dengan ini menyatakan sudah <strong>MEMBACA, MEMAHAMI</strong> dan <strong>MENYETUJUI</strong> ketentuan Pinjaman Premi Otomatis tersebut di atas.
                </p>

                <div style="margin-top:6px;">
                    <label class="checkbox-label" style="display:inline-block;">
                        <img src="{{ public_path('assets/images/check-approve.png') }}"
                            alt="checked"
                            style="width:14px; height:14px; margin-right:6px; vertical-align:middle;">
                        <span class="checkbox-text">Setuju</span>
                    </label>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
