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
                        // ===== Helpers =====
                        $firstFilled = function (array $arr, array $keys, $fallback = '') {
                            foreach ($keys as $k) {
                                if (array_key_exists($k, $arr) && $arr[$k] !== null && $arr[$k] !== '') {
                                    return $arr[$k];
                                }
                            }
                            return $fallback;
                        };
                        $toStr = fn($v) => is_bool($v) ? ($v ? '1' : '0') : (string) $v;
                        $yesNoNorm = function ($raw) {
                            $v = strtolower(trim($raw));
                            if (in_array($v, ['ya', 'yes', 'true', '1'], true)) {
                                return 'yes';
                            }
                            if (in_array($v, ['tidak', 'no', 'false', '0'], true)) {
                                return 'no';
                            }
                            return '';
                        };
                        $eq = fn($a, $b) => strtolower(trim((string) $a)) === strtolower(trim((string) $b));

                        // Pastikan type string (kadang ada yang numeric)
                        $type = (string) ($item['type'] ?? null);

                        // Jawaban "global" yang mungkin sudah disediakan parent
                        $answer = $item['answer'] ?? '';
                        $lowerAnswer = strtolower(is_string($answer) ? $answer : $toStr($answer));
                    @endphp

                    @switch($type)
                        {{-- 1. Simple text --}}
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

                        {{-- 3. Single choice --}}
                        @case('3')
                            @php
                                // 1) Kumpulkan opsi dari repeater atau fallback "options"
                                $optRows = $item['single_choice_options'] ?? ($item['options'] ?? []);
                                $options = [];
                                if (is_array($optRows)) {
                                    foreach ($optRows as $row) {
                                        $options[] = is_array($row) ? $row['option_text'] ?? '' : (string) $row;
                                    }
                                } else {
                                    $options = array_map('trim', explode(',', (string) $optRows));
                                }

                                // 2) Ambil jawaban dari beberapa kemungkinan key
                                $rawVal = $firstFilled(
                                    $item,
                                    [
                                        'answer',
                                        'answer_text',
                                        'answer_value',
                                        'value',
                                        'selected',
                                        'single_choice_answer',
                                        'answer_index',
                                    ],
                                    $answer,
                                );

                                // 3) Jika angka → coba map ke opsi (0-based dulu, fallback 1-based)
                                if (is_numeric($rawVal)) {
                                    $idx = (int) $rawVal;
                                    if (isset($options[$idx])) {
                                        $currentRaw = (string) $options[$idx];
                                    } elseif ($idx > 0 && isset($options[$idx - 1])) {
                                        $currentRaw = (string) $options[$idx - 1];
                                    } else {
                                        $currentRaw = (string) $rawVal; // fallback: langsung bandingkan string angka
                                    }
                                } else {
                                    $currentRaw = $toStr($rawVal);
                                }
                                $current = strtolower(trim($currentRaw));
                            @endphp

                            <div class="q-answers">
                                @forelse ($options as $label)
                                    @php $checked = $eq($label, $current); @endphp
                                    <span class="radio-label">
                                        <span class="radio {{ $checked ? 'is-checked' : '' }}" aria-hidden="true"></span>
                                        <span class="radio-text">{{ $label !== '' ? $label : '-' }}</span>
                                    </span>
                                @empty
                                    {{-- Fallback Ya/Tidak --}}
                                    @php
                                        $isYes = in_array($current, ['ya', 'yes', 'true', '1'], true);
                                        $isNo = in_array($current, ['tidak', 'no', 'false', '0'], true);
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

                        {{-- 4. Multiple choice --}}
                        @case('4')
                            @php
                                $opts = [];
                                if (is_array($answer)) {
                                    $opts = $answer; // sudah dalam bentuk [{option_text, selected}]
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
                            @foreach ($opts as $opt)
                                <label class="checkbox-label">
                                    <input type="checkbox" {{ !empty($opt['selected']) ? 'checked' : '' }} disabled>
                                    <span>{{ $opt['option_text'] ?? '-' }}</span>
                                </label><br>
                            @endforeach
                        @break

                        {{-- 5. Yes/No with other question --}}
                        @case('5')
                            @php
                                // Ambil jawaban utama dari beberapa kemungkinan key
                                $raw = $firstFilled(
                                    $item,
                                    [
                                        'answer',
                                        'answer_text',
                                        'answer_value',
                                        'value',
                                        'yes_or_no_with_other_question', // dari Select di builder
                                    ],
                                    $answer,
                                );
                                $norm = $yesNoNorm($toStr($raw));

                                // Field tambahan
                                $qYes = $item['question_additional'] ?? null;
                                $aYes = $item['answer_additional'] ?? null;
                                $qNo = $item['question_additional_no'] ?? null;
                                $aNo = $item['answer_additional_no'] ?? null;
                            @endphp

                            <div class="q-answers">
                                <span class="radio-label">
                                    <span class="radio {{ $norm === 'yes' ? 'is-checked' : '' }}" aria-hidden="true"></span>
                                    <span class="radio-text">Ya</span>
                                </span>
                                <span class="radio-label">
                                    <span class="radio {{ $norm === 'no' ? 'is-checked' : '' }}" aria-hidden="true"></span>
                                    <span class="radio-text">Tidak</span>
                                </span>
                            </div>

                            @if ($norm === 'yes')
                                <div class="q-additional">
                                    <p><strong>Pertanyaan Tambahan:</strong> {{ $qYes ?: '-' }}</p>
                                    <p><strong>Jawaban:</strong> {{ $aYes === '' || $aYes === null ? '-' : $aYes }}</p>
                                </div>
                            @elseif ($norm === 'no')
                                <div class="q-additional">
                                    <p><strong>Pertanyaan Tambahan (No):</strong> {{ $qNo ?: '-' }}</p>
                                    <p><strong>Jawaban:</strong> {{ $aNo === '' || $aNo === null ? '-' : $aNo }}</p>
                                </div>
                            @endif
                        @break

                        {{-- 6. Key-value / object --}}
                        @case('6')
                            @if (is_array($answer))
                                <ul>
                                    @foreach ($answer as $k => $v)
                                        <li><strong>{{ $k }}:</strong> {{ is_array($v) ? implode(', ', $v) : $v }}
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <div class="box">{{ $answer }}</div>
                            @endif
                        @break

                        {{-- 7. Yes/No simple with nested list --}}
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

                        {{-- 8. Upload KTP / OCR --}}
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
