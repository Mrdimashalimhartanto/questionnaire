<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>PDF Questionnaire</title>
    <link rel="stylesheet" href="{{ public_path('css/questionnaire-pdf-2.css') }}">
</head>

<style>
    /* Aktifkan named pages untuk wrapper halaman */
    .page.page-1 {
        page: p1;
    }

    .page.page-2 {
        page: p2;
    }

    /* Footer dinamis sebagai background halaman */
    @page p1 {
        background-image: url('{{ public_path('assets/images/footer-image-page-1.png') }}');
        background-repeat: no-repeat;
        background-position: left bottom;
        background-size: 100% auto;
    }

    @page p2 {
        background-image: url('{{ public_path('assets/images/footer-image-page-2.png') }}');
        background-repeat: no-repeat;
        background-position: left bottom;
        background-size: 100% auto;
    }
</style>

<body>
    {{-- Hero --}}
    <div class="page-full">
        <img class="full-width" src="{{ public_path('assets/images/banner-questionnaire.png') }}" alt="Hero Banner">
    </div>

    {{-- title banner --}}
    <div class="banner-wrapper">
        <img class="full-width" src="{{ public_path('assets/images/banner_title_questionnaire.png') }}"
            alt="Title Banner">
    </div>

    <!-- ================= PAGE 1 ================= -->
    <div class="page page-1">
        <div class="container">

            {{-- Banner --}}
            <p class="question-title">Program yang Anda ambil membutuhkan tambahan informasi berikut:</p>
            <ol>
                <li>Konfirmasi Data Kesehatan</li>
                <li>Persetujuan Pinjaman Premi Otomatis</li>
            </ol>

            <div class="divider"></div>

            <h2 class="question-title">Proses 1: Questionnaire Asuransi Ciputra Indonesia</h2>

            {{-- Questions Loop --}}
            @foreach ($answers as $index => $item)
                <div style="margin-bottom: 20px;">
                    <p><strong>{{ $index + 1 }}.</strong> {{ $item['question'] ?? '-' }}</p>

                    @php
                        $type = $item['type'] ?? null;
                        $answer = $item['answer'] ?? '';
                        $lowerAnswer = strtolower(is_string($answer) ? $answer : '');

                        // ===== Helpers umum (dipakai beberapa case) =====
                        $toArray = function ($maybe) {
                            if ($maybe instanceof \Illuminate\Support\Collection) {
                                return $maybe->toArray();
                            }

                            if (is_string($maybe)) {
                                $t = trim($maybe);
                                // Coba JSON dulu
                                if ($t !== '' && in_array($t[0], ['[', '{'])) {
                                    $dec = json_decode($t, true);
                                    if (json_last_error() === JSON_ERROR_NONE) {
                                        return (array) $dec;
                                    }
                                }
                                // Fallback: string dipisah koma
                                return array_map('trim', explode(',', $maybe));
                            }
                            return is_array($maybe) ? $maybe : [];
                        };

                        $norm = fn($s) => strtolower(trim((string) $s));

                        // Normalisasi alias "ya/tidak"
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
                    @endphp

                    @switch($type)
                        {{-- 1. Text --}}
                        @case('1')
                            <div class="box">{{ $answer }}</div>
                        @break

                        {{-- 2. Date --}}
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

                        {{-- 3. Single Choice --}}
                        @case('3')
                            @php
                                // 1) Ambil opsi (repeater ataupun fallback "options")
                                $optSource = $item['single_choice_options'] ?? ($item['options'] ?? []);
                                $rawOptions = $toArray($optSource);

                                // Simpan label final + map value->label bila tersedia
                                $options = []; // label final untuk ditampilkan
                                $valueToLabel = []; // map value => label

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

                                // 2) Ambil jawaban dari banyak kemungkinan key
                                $rawVal =
                                    $item['answer'] ??
                                    ($item['answer_value'] ??
                                        ($item['answer_text'] ??
                                            ($item['value'] ??
                                                ($item['selected_value'] ??
                                                    ($item['selected_label'] ??
                                                        ($item['selected'] ??
                                                            ($item['answer_index'] ?? ($answer ?? null))))))));

                                // Jawaban bisa array {value,label}
                                if (is_array($rawVal)) {
                                    $ansValue = $rawVal['value'] ?? null;
                                    $ansLabel = $rawVal['label'] ?? ($rawVal['text'] ?? null);
                                    $currentRaw = $ansValue ?? ($ansLabel ?? '');
                                } else {
                                    if (is_bool($rawVal)) {
                                        $currentRaw = $rawVal ? 'ya' : 'tidak';
                                    } else {
                                        $currentRaw = (string) $rawVal;
                                    }
                                }

                                // 3) Mapping angka index -> label (0-based lalu 1-based)
                                if ($currentRaw !== '' && is_numeric($currentRaw)) {
                                    $idx = (int) $currentRaw;
                                    if (isset($options[$idx])) {
                                        $currentRaw = (string) $options[$idx];
                                    } elseif ($idx > 0 && isset($options[$idx - 1])) {
                                        $currentRaw = (string) $options[$idx - 1];
                                    }
                                } else {
                                    // Kalau current adalah "value", map ke label
                                    if ($currentRaw !== '' && isset($valueToLabel[$currentRaw])) {
                                        $currentRaw = $valueToLabel[$currentRaw];
                                    } else {
                                        // Coba cocokkan ke "value" di array opsi kalau bentuknya pasangan
                                        if (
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
                                }

                                // Aliaskan label juga agar "Ya"/"yes"/"1" nyambung
                                $currentAliased = $aliasYN($currentRaw, 'ya', 'tidak');
                            @endphp

                            <div class="q-answers">
                                @forelse ($options as $label)
                                    @php
                                        $checked = $aliasYN($label, 'ya', 'tidak') === $currentAliased;
                                    @endphp
                                    <span class="radio-label">
                                        <span class="radio {{ $checked ? 'is-checked' : '' }}" aria-hidden="true"></span>
                                        <span class="radio-text">{{ $label !== '' ? $label : '-' }}</span>
                                    </span>
                                @empty
                                    {{-- Fallback Ya/Tidak kalau opsi kosong --}}
                                    @php
                                        $isYes = $currentAliased === 'ya';
                                        $isNo = $currentAliased === 'tidak';
                                    @endphp
                                    <span class="radio-label">
                                        <span class="radio {{ $isYes ? 'is-checked' : '' }}" aria-hidden="true"></span>
                                        <span class="radio-text">Ya</span>
                                    </span>
                                    <span class="radio-label">
                                        <span class="radio {{ $isNo ? 'is-checked' : '' }}" aria-hidden="true"></span>
                                        <span class="radio-text">Tidak</span>
                                    </span>
                                @endforelse
                            </div>
                        @break

                        {{-- 4. Multiple Choice (tetap) --}}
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
                                        $opts = explode(',', $answer);
                                        $opts = array_map(
                                            fn($val) => ['option_text' => trim($val), 'selected' => true],
                                            $opts,
                                        );
                                    }
                                }
                            @endphp
                            @foreach ($opts as $opt)
                                <label class="checkbox-label">
                                    <input type="checkbox" {{ !empty($opt['selected']) ? 'checked' : '' }} disabled>
                                    <span>{{ $opt['option_text'] ?? '-' }}</span>
                                </label><br>
                            @endforeach
                        @break

                        {{-- 5. Yes/No with Additional --}}
                        @case('5')
                            @php
                                // Ambil jawaban utama (hindari "null ??" chain)
                                $raw =
                                    $item['yes_or_no_with_other_question'] ??
                                    ($item['answer'] ??
                                        ($item['answer_value'] ?? ($item['value'] ?? ($answer ?? null))));

                                if (is_bool($raw)) {
                                    $normYN = $raw ? 'yes' : 'no';
                                } else {
                                    $normYN = $aliasYN($raw, 'yes', 'no'); // 'yes' / 'no'
                                }

                                // Field tambahan (cover beberapa kemungkinan nama)
                                $qYes = $item['question_additional'] ?? ($item['question_yes'] ?? null);
                                $aYes = $item['answer_additional'] ?? ($item['answer_yes'] ?? null);
                                $qNo = $item['question_additional_no'] ?? ($item['question_no'] ?? null);
                                $aNo = $item['answer_additional_no'] ?? ($item['answer_no'] ?? null);
                            @endphp

                            <div class="q-answers">
                                <span class="radio-label">
                                    <span class="radio {{ $normYN === 'yes' ? 'is-checked' : '' }}" aria-hidden="true"></span>
                                    <span class="radio-text">Ya</span>
                                </span>
                                <span class="radio-label">
                                    <span class="radio {{ $normYN === 'no' ? 'is-checked' : '' }}" aria-hidden="true"></span>
                                    <span class="radio-text">Tidak</span>
                                </span>
                            </div>

                            @if ($normYN === 'yes')
                                <div class="q-additional">
                                    <p><strong>Pertanyaan Tambahan:</strong> {{ $qYes ?: '-' }}</p>
                                    <p><strong>Jawaban:</strong> {{ $aYes === '' || $aYes === null ? '-' : $aYes }}</p>
                                </div>
                            @elseif ($normYN === 'no')
                                <div class="q-additional">
                                    <p><strong>Pertanyaan Tambahan (No):</strong> {{ $qNo ?: '-' }}</p>
                                    <p><strong>Jawaban:</strong> {{ $aNo === '' || $aNo === null ? '-' : $aNo }}</p>
                                </div>
                            @endif
                        @break

                        {{-- 6. With Child Question (tampilkan sebagai teks, bukan input) --}}
                        @case('6')
                            @php
                                // Helper alias yes/no konsisten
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

                                // 1) Tampilkan jawaban utama (kalau array -> stringify)
                                $mainAnswer = is_array($answer)
                                    ? json_encode($answer, JSON_UNESCAPED_UNICODE)
                                    : (string) $answer;

                                // 2) Ambil child question & tipe dari beberapa kemungkinan key
                                $childQ =
                                    $item['question_additional_type_with_child_question'] ??
                                    ($item['child_question'] ?? ($item['question_additional'] ?? null));

                                $childTyp =
                                    $item['question_additional_type_with_child_question_options'] ??
                                    ($item['child_type'] ?? ($item['question_additional_type'] ?? null));
                                $childTyp = is_string($childTyp) ? strtolower($childTyp) : $childTyp;

                                // 3) Ambil child answer dari beberapa kemungkinan key
                                $childRaw =
                                    $item['answer_additional_type_with_child_question'] ??
                                    ($item['answer_additional'] ?? ($item['child_answer'] ?? null));

                                // Beberapa template menyimpan di $answer sebagai array/object
                                if ($childRaw === null && is_array($answer)) {
                                    $childRaw =
                                        $answer['child_answer'] ??
                                        ($answer['answer_additional'] ?? ($answer['answer'] ?? null));
                                }

                                // Normalisasi tampilan child answer tergantung tipe
                                $childView = null; // string untuk simple_text/date
                                $childYN = null; // 'yes' | 'no' untuk yes_or_no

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
                                        if (is_bool($childRaw)) {
                                            $childYN = $childRaw ? 'yes' : 'no';
                                        } else {
                                            $childYN = $aliasYN($childRaw, 'yes', 'no'); // pastikan hanya satu nilai
                                        }
                                        break;

                                    case 'simple_text':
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

                            {{-- Jawaban utama (plain text) --}}
                            <div class="box">{{ $mainAnswer }}</div>

                            {{-- Child question kalau ada: tampil sebagai TEKS --}}
                            @if ($childQ)
                                <div style="margin-top:8pt;">
                                    <p><strong>Pertanyaan Tambahan:</strong> {{ $childQ }}</p>

                                    @if ($childTyp === 'yes_or_no')
                                        @php
                                            $isYes = $childYN === 'yes';
                                            $isNo = $childYN === 'no';
                                        @endphp
                                        <div class="q-answers">
                                            <span class="radio-label">
                                                <span class="radio {{ $isYes ? 'is-checked' : '' }}" aria-hidden="true"></span>
                                                <span class="radio-text">Ya</span>
                                            </span>
                                            <span class="radio-label">
                                                <span class="radio {{ $isNo ? 'is-checked' : '' }}" aria-hidden="true"></span>
                                                <span class="radio-text">Tidak</span>
                                            </span>
                                        </div>
                                    @else
                                        <p><strong>Jawaban:</strong> {{ $childView }}</p>
                                    @endif
                                </div>
                            @endif
                        @break

                        {{-- 7. Nested Yes/No (tetap) --}}
                        @case('7')
                            <label class="radio-label">
                                <input type="radio" disabled {{ $lowerAnswer === 'yes' ? 'checked' : '' }}> Ya
                            </label>
                            <label class="radio-label">
                                <input type="radio" disabled {{ $lowerAnswer === 'no' ? 'checked' : '' }}> Tidak
                            </label>
                            @if (!empty($item['nested']) && is_array($item['nested']))
                                <div style="margin-left: 20px;">
                                    @foreach ($item['nested'] as $nested)
                                        <p><strong>- {{ $nested['question'] ?? '-' }}</strong></p>
                                        <div class="box">{{ $nested['answer'] ?? '-' }}</div>
                                    @endforeach
                                </div>
                            @endif
                        @break

                        {{-- 8. Upload KTP / OCR (tetap) --}}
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

                        {{-- Default fallback --}}

                        @default
                            <div class="box">{{ $answer }}</div>
                    @endswitch
                </div>
            @endforeach


            {{-- Pernyataan 1 --}}
            <div class="declaration">
                <p class="declaration-text">
                    Dengan ini Saya <strong>MENYATAKAN</strong> bahwa Saya telah membaca, memahami informasi dan manfaat
                    asuransi ini serta telah menjawab dengan lengkap, benar dan sejujur-jujurnya seluruh pertanyaan di
                    atas,
                    serta menyetujui bahwa Penanggung berhak untuk membatalkan perjanjian asuransi ini sejak awal dan
                    tidak
                    wajib membayar klaim manfaat asuransi dan ganti rugi apapun, apabila pernyataan dan jawaban yang
                    saya
                    sampaikan tidak benar dan tidak sesuai dengan kondisi yang sebenarnya.
                </p>
                <br>
                <div class="image-and-text">
                    <img src="{{ public_path('assets/images/check-approve.png') }}" alt="logo approve"
                        class="approve-icon">
                    <p class="agree-text"><b>Setuju</b></p>
                </div>
            </div>

        </div>

        {{-- FOOTER khusus PAGE 1 (absolute, tidak ketiban) --}}
        <div class="page page-1"></div>
    </div>

    <!-- ================= PAGE 2 ================= -->
    <div class="page page-2">
        <div class="container">

            {{-- Declaration / Proses 2 --}}
            <div class="no-page-break">
                <div style="margin-top: 24px; margin-bottom: 8px; border-top: 2px solid #0C8160;"></div>
                <p style="color: #0C8160; font-weight: bold; font-size: 13px;">
                    Proses 2 : Persetujuan terkait Ketentuan Pinjaman Premi Otomatis
                </p>

                <ol class="custom-ordered">
                    <li>Apabila pembayaran Premi tidak diterima sampai dengan berakhirnya Masa Leluasa, dan</li>
                    <li>Polis sudah memiliki Nilai Tunai,</li>
                </ol>

                <p style="margin-top: 10px;">
                    Maka Penanggung akan memberlakukan Pinjaman Premi Otomatis untuk menjaga Polis tetap aktif dengan
                    ketentuan sebagai berikut:
                </p>

                <ol class="lower-alpha">
                    <li>Hanya berlaku dengan jumlah tunggakan premi lebih kecil atau sama dengan 80% dari Nilai Tunai
                        setelah dikurangi kewajiban lain;</li>
                    <li>Selama berlakunya Pinjaman Premi Otomatis, Nilai Tunai yang terbentuk akan digunakan sebagai
                        jaminan
                        atas Pinjaman Premi Otomatis yang diberikan oleh Penanggung;</li>
                    <li>Pinjaman Premi Otomatis ini akan dikenakan bunga yang besarnya akan ditetapkan sesuai dengan
                        ketentuan Penanggung dari waktu ke waktu;</li>
                    <li>Apabila selama berlakunya Pinjaman Premi Otomatis tersebut Nilai Tunai yang menjadi jaminan
                        jumlahnya lebih kecil dari Premi tertunggak beserta beban bunga dan kewajiban lain (bila ada),
                        maka
                        Polis otomatis berakhir atau lapse sejak Tanggal Jatuh Tempo Premi terakhir yang tidak dibayar.
                        Pemegang Polis dapat melakukan Pemulihan Polis dengan melunasi seluruh Premi yang tertunggak
                        beserta
                        beban bunga dan kewajiban lain (bila ada);</li>
                    <li>Apabila Pemegang Polis mempunyai hak menerima Manfaat Asuransi, maka Penanggung akan membayarkan
                        Manfaat Asuransi setelah dipotong dengan seluruh premi yang tertunggak beserta beban bunga dan
                        kewajiban lain (bila ada);</li>
                    <li>Apabila Pemegang Polis mengembalikan kepada Penanggung untuk memanfaatkan fasilitas Pinjaman
                        Premi
                        Otomatis, Pemegang Polis diwajibkan melunasi setiap dan seluruh premi yang tertunggak yang
                        muncul
                        dalam periode Pinjaman Premi Otomatis beserta beban bunga dan kewajiban lain (bila ada);</li>
                    <li>Informasi saldo Nilai Tunai yang terbentuk dan data Pinjaman Premi Otomatis beserta beban bunga
                        dan
                        kewajiban lain (bila ada) dapat diakses melalui Dashboard yang disediakan Penanggung;</li>
                    <li>Bapak/Ibu dapat membaca dan mempelajari lebih lanjut ketentuan Pinjaman Premi Otomatis ini di
                        Ketentuan Polis dan juga di Ringkasan Informasi Produk dan Layanan yang kami kirimkan setelah
                        Polis
                        aktif.</li>
                </ol>
                <div class="image-and-text">
                    <img src="{{ public_path('assets/images/check-approve.png') }}" alt="logo approve" width="20">
                    <p><b>Setuju</b></p>
                </div>
            </div>

        </div>

        {{-- FOOTER khusus PAGE 2 --}}
        <div class="page page-2"></div>
    </div>

</body>

</html>
