{{-- resources/views/pdf/pages/page-1.blade.php --}}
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

            {{-- Loop Q&A --}}
            {{-- @include('pdf.partials.questions-loop') --}}
            <table class="table table-text" cellspacing="0" cellpadding="0">
                <thead>
                    <tr>
                        <th class="width-10">No.</th>
                        <th class="width-60">Pertanyaan</th>
                        <th class="width-30">Jawaban</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($answers as $index => $item)
                        @php
                            $q = $item['question'] ?? '-';
                            $type = (string) ($item['type'] ?? '');
                            $ans = $item['answer'] ?? '';
                            $lower = is_string($ans) ? strtolower($ans) : '';

                            // Nilai jawaban yang akan ditampilkan (HTML aman untuk DOMPDF)
                            $ansView = '-';

                            switch ($type) {
                                // 1) Text
                                case '1':
                                    $ansView = $ans === '' || $ans === null ? '—' : e($ans);
                                    break;

                                // 2) Date
                                case '2':
                                    $ansView = $ans === '' || $ans === null ? '—' : e($fmtDate($ans));
                                    break;

                                // 3) Single choice
                                case '3':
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
                                                                ($item['answer_index'] ?? ($ans ?? null))))))));
                                    if (is_array($rawVal)) {
                                        $ansValue = $rawVal['value'] ?? null;
                                        $ansLabel = $rawVal['label'] ?? ($rawVal['text'] ?? null);
                                        $current = $ansValue ?? ($ansLabel ?? '');
                                    } else {
                                        $current = is_bool($rawVal) ? ($rawVal ? 'ya' : 'tidak') : (string) $rawVal;
                                    }

                                    if ($current !== '' && is_numeric($current)) {
                                        $idx = (int) $current;
                                        if (isset($options[$idx])) {
                                            $current = (string) $options[$idx];
                                        } elseif ($idx > 0 && isset($options[$idx - 1])) {
                                            $current = (string) $options[$idx - 1];
                                        }
                                    } else {
                                        if ($current !== '' && isset($valueToLabel[$current])) {
                                            $current = $valueToLabel[$current];
                                        } elseif (
                                            $current !== '' &&
                                            !empty($rawOptions) &&
                                            is_array($rawOptions[0] ?? null)
                                        ) {
                                            foreach ($rawOptions as $row) {
                                                $lbl =
                                                    $row['option_text'] ??
                                                    ($row['label'] ?? ($row['text'] ?? ($row['name'] ?? '')));
                                                $val = $row['value'] ?? null;
                                                if ($val !== null && $norm($val) === $norm($current)) {
                                                    $current = (string) $lbl;
                                                    break;
                                                }
                                            }
                                        }
                                    }
                                    $ansView = $current === '' ? '—' : e($current);
                                    break;

                                // 4) Multiple choice
                                case '4':
                                    $opts = [];
                                    if (is_array($ans)) {
                                        $opts = $ans;
                                    } elseif (is_string($ans)) {
                                        $decoded = json_decode($ans, true);
                                        if (is_array($decoded) && isset($decoded[0]['option_text'])) {
                                            $opts = $decoded;
                                        } else {
                                            $opts = array_map(
                                                fn($v) => ['option_text' => trim($v), 'selected' => true],
                                                explode(',', $ans),
                                            );
                                        }
                                    }
                                    $labels = [];
                                    foreach ($opts as $o) {
                                        if (!empty($o['selected'])) {
                                            $labels[] = trim(
                                                (string) ($o['option_text'] ??
                                                    ($o['label'] ?? ($o['text'] ?? ($o['value'] ?? '')))),
                                            );
                                        }
                                    }
                                    $labels = array_values(array_filter($labels, fn($v) => $v !== ''));
                                    $ansView = empty($labels) ? '—' : e(implode(', ', $labels));
                                    break;

                                // 5) Yes/No dengan pertanyaan tambahan
                                case '5':
                                    $raw =
                                        $item['yes_or_no_with_other_question'] ??
                                        ($item['answer'] ??
                                            ($item['answer_value'] ?? ($item['value'] ?? ($ans ?? null))));
                                    $yn = is_bool($raw) ? ($raw ? 'yes' : 'no') : $aliasYN($raw, 'yes', 'no');
                                    $label = $yn === 'yes' ? 'Ya' : ($yn === 'no' ? 'Tidak' : (string) $raw);

                                    $qYes = $item['question_additional'] ?? ($item['question_yes'] ?? null);
                                    $aYes = $item['answer_additional'] ?? ($item['answer_yes'] ?? null);
                                    $qNo = $item['question_additional_no'] ?? ($item['question_no'] ?? null);
                                    $aNo = $item['answer_additional_no'] ?? ($item['answer_no'] ?? null);

                                    $extraQ = $yn === 'yes' ? $qYes : ($yn === 'no' ? $qNo : null);
                                    $extraA = $yn === 'yes' ? $aYes : ($yn === 'no' ? $aNo : null);

                                    $html = '<p class="ans-line"><b>' . $label . '</b></p>';
                                    if ($extraQ) {
                                        $html .=
                                            '<p class="ans-line"><b>Pertanyaan Tambahan:</b> ' . e($extraQ) . '</p>';
                                        $html .=
                                            '<p class="ans-line"><b>Jawaban:</b> ' .
                                            e($extraA === '' || $extraA === null ? '—' : $extraA) .
                                            '</p>';
                                    }
                                    $ansView = $html;
                                    break;

                                // 6) Jawaban + child question (beragam tipe)
                                case '6':
                                    $mainAnswer = is_array($ans)
                                        ? json_encode($ans, JSON_UNESCAPED_UNICODE)
                                        : (string) $ans;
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
                                    if ($childRaw === null && is_array($ans)) {
                                        $childRaw =
                                            $ans['child_answer'] ??
                                            ($ans['answer_additional'] ?? ($ans['answer'] ?? null));
                                    }

                                    $childView = null;
                                    $childYN = null;
                                    if ($childTyp === 'format_date') {
                                        $childView = $childRaw ? $fmtDate($childRaw) : '-';
                                    } elseif ($childTyp === 'yes_or_no') {
                                        $childYN = is_bool($childRaw)
                                            ? ($childRaw
                                                ? 'yes'
                                                : 'no')
                                            : $aliasYN($childRaw, 'yes', 'no');
                                    } else {
                                        $childView =
                                            $childRaw === '' || $childRaw === null
                                                ? '-'
                                                : (is_array($childRaw)
                                                    ? json_encode($childRaw, JSON_UNESCAPED_UNICODE)
                                                    : (string) $childRaw);
                                    }

                                    $html = '<p class="ans-line">' . e($mainAnswer === '' ? '—' : $mainAnswer) . '</p>';
                                    if ($childQ) {
                                        $html .=
                                            '<p class="ans-line"><b>Pertanyaan Tambahan:</b> ' . e($childQ) . '</p>';
                                        if ($childTyp === 'yes_or_no') {
                                            $html .=
                                                '<p class="ans-line"><b>Jawaban:</b> ' .
                                                ($childYN === 'yes' ? 'Ya' : ($childYN === 'no' ? 'Tidak' : '—')) .
                                                '</p>';
                                        } else {
                                            $html .= '<p class="ans-line"><b>Jawaban:</b> ' . e($childView) . '</p>';
                                        }
                                    }
                                    $ansView = $html;
                                    break;

                                // 7) Yes/No sederhana + nested list
                                case '7':
                                    $yn = $lower === 'yes' ? 'Ya' : ($lower === 'no' ? 'Tidak' : (string) $ans);
                                    $html = '<p class="ans-line"><b>' . $yn . '</b></p>';
                                    if (!empty($item['nested']) && is_array($item['nested'])) {
                                        foreach ($item['nested'] as $nested) {
                                            $html .=
                                                '<p class="ans-line">• <b>' .
                                                e($nested['question'] ?? '-') .
                                                '</b></p>';
                                            $html .=
                                                '<p class="ans-line" style="margin-left:8pt;">' .
                                                e($nested['answer'] ?? '-') .
                                                '</p>';
                                        }
                                    }
                                    $ansView = $html;
                                    break;

                                // 8) KTP (tampilkan ringkas multi-baris)
                                case '8':
                                    $a = $ans;
                                    if (is_string($a)) {
                                        $d = json_decode($a, true);
                                        if (json_last_error() === JSON_ERROR_NONE && is_array($d)) {
                                            $a = $d;
                                        }
                                    }
                                    $a = is_array($a) ? $a : [];
                                    $lines = [
                                        'NIK' => $a['nik'] ?? '-',
                                        'Nama' => $a['nama'] ?? '-',
                                        'Tempat / Tanggal Lahir' => trim(
                                            ($a['tempat_lahir'] ?? ($a['tempat'] ?? '-')) .
                                                ($a['tanggal_lahir'] ?? ($a['tgl_lahir'] ?? '')
                                                    ? ', ' . ($a['tanggal_lahir'] ?? $a['tgl_lahir'])
                                                    : ''),
                                        ),
                                        'Jenis Kelamin' => $a['jenis_kelamin'] ?? ($a['gender'] ?? '-'),
                                        'Golongan Darah' => $a['golongan_darah'] ?? ($a['gol_darah'] ?? '-'),
                                        'Alamat' => $a['alamat'] ?? '-',
                                        'RT / RW' => trim(($a['rt'] ?? '-') . '/' . ($a['rw'] ?? '-'), '/'),
                                        'Kelurahan / Desa' =>
                                            $a['kelurahan_desa'] ?? ($a['kelurahan'] ?? ($a['desa'] ?? '-')),
                                        'Kecamatan' => $a['kecamatan'] ?? '-',
                                        'Agama' => $a['agama'] ?? '-',
                                        'Status Perkawinan' => $a['status_perkawinan'] ?? ($a['status'] ?? '-'),
                                        'Pekerjaan' => $a['pekerjaan'] ?? '-',
                                        'Kewarganegaraan' => $a['kewarganegaraan'] ?? ($a['kwn'] ?? '-'),
                                        'Berlaku Hingga' => $a['berlaku_hingga'] ?? ($a['berlaku'] ?? '-'),
                                    ];
                                    $html = '';
                                    foreach ($lines as $k => $v) {
                                        $html .= '<p class="ans-line"><b>' . e($k) . '</b>: ' . e($v) . '</p>';
                                    }
                                    $ansView = $html ?: '—';
                                    break;

                                // default
                                default:
                                    if (is_array($ans)) {
                                        $ansView = e(json_encode($ans, JSON_UNESCAPED_UNICODE));
                                    } else {
                                        $ansView = $ans === '' || $ans === null ? '—' : e((string) $ans);
                                    }
                                    break;
                            }
                        @endphp

                        <tr>
                            <td class="width-10">{{ $index + 1 }}</td>
                            <td class="width-60">{{ $q }}</td>
                            <td class="width-30">{!! $ansView !!}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" style="text-align:center; color:#6b7280;">Belum ada pertanyaan/jawaban.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            {{-- Pernyataan --}}
            <div class="declaration no-page-break">
                <p class="declaration-text">
                    Dengan ini Saya <strong>MENYATAKAN</strong> bahwa Saya telah membaca, memahami informasi dan manfaat
                    asuransi
                    ini serta telah menjawab dengan lengkap, benar dan sejujur-jujurnya seluruh pertanyaan di atas,
                    serta menyetujui
                    bahwa Penanggung berhak untuk membatalkan perjanjian asuransi ini sejak awal dan tidak wajib
                    membayar klaim manfaat
                    asuransi dan ganti rugi apapun, apabila pernyataan dan jawaban yang saya sampaikan tidak benar dan
                    tidak sesuai
                    dengan kondisi yang sebenarnya.
                </p>
                <div class="image-and-text">
                    <img src="{{ public_path('assets/images/check-approve.png') }}" alt="logo approve"
                        class="approve-icon">
                    <p class="agree-text"><b>Setuju</b></p>
                </div>
            </div>

        </div>
    </div>

    @include('pdf.partials.footerbar')
</div>
