{{-- resources/views/pdf/questionnaire.blade.php --}}
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>PDF Questionnaire</title>
    <link rel="stylesheet" href="{{ asset('pdf.css') }}" type="text/css">
    <link rel="stylesheet" href="{{ asset('pdf2.css') }}" type="text/css">
</head>

<body>

    {{-- Hero (full bleed) --}}
    <div class="page-full">
        <img class="full-width" src="{{ asset('assets/images/banner-questionnaire.png') }}" alt="Hero Banner">
    </div>

    {{-- Title banner --}}
    <div class="banner-wrapper">
        <img class="full-width" src="{{ asset('assets/images/banner_title_questionnaire.png') }}" alt="Title Banner">
    </div>

    {{-- ================= PAGE 1 ================= --}}
    <div class="page page-1">
        <div class="content-foreground">
            <div class="container">
                <table class="table table-text" cellspacing=0 cellpadding=0>
                    <tr>
                        <td colspan="2" style="width:250mm;">Program yang Anda ambil membutuhkan tambahan kelengkapan
                            informasi berikut ini untuk dapat diproses lebih lanjut:</td>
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

                <div style="margin-top:10px;">
                    <img src="https://esim.ciputralife.com/assets/images/target-dana/list-td.png" style="width:100%;">
                    <div style="position:absolute;margin-left:5mm;top:94.5mm;">
                        <p style="font:16px 'Arial';color:white;">
                            Proses 1 : Konfirmasi Data Kesehatan</p>
                    </div>
                </div>

                {{-- ===== Questions Loop (tetap) ===== --}}
                <table class="table table-text" cellspacing="0" cellpadding="0">
                    @foreach ($answers as $i => $item)
                        @php
                            $q = $item['question'] ?? '-';
                            $type = $norm($item['type'] ?? '');
                            $ans = $item['answer'] ?? null;
                        @endphp

                        <tr>
                            <td style="width: 5mm;">{{ $i + 1 }}.</td>
                            <td style="width: 245mm;">
                                {{ $q }}
                                <br><br>

                                {{-- ===== CASE: YES/NO ===== --}}
                                @if (in_array($type, ['yes_no', 'yesno', 'boolean'], true))
                                    @php $yn = $aliasYN($ans); @endphp
                                    <table class="table table-text" cellspacing="0" cellpadding="0">
                                        <tr>
                                            <td style="width: 22mm;">
                                                <div class="image-and-text">
                                                    <img src="{{ $yn === 'yes' ? $iconTick : $iconEmpty }}"
                                                        width="18">
                                                    <p>Ya</p>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="image-and-text">
                                                    <img src="{{ $yn === 'no' ? $iconTick : $iconEmpty }}"
                                                        width="18">
                                                    <p>Tidak</p>
                                                </div>
                                            </td>
                                        </tr>
                                    </table>
                                    <br>

                                    {{-- ===== CASE: LIST + YES/NO (contoh daftar penyakit) ===== --}}
                                @elseif ($type === 'list_yes_no')
                                    @php
                                        // sub-list bisa ada di 'list' / 'items' / 'options'
                                        $list = $toArray($item['list'] ?? ($item['items'] ?? ($item['options'] ?? [])));
                                    @endphp
                                    <table class="table table-text" cellspacing="0" cellpadding="0">
                                        @foreach ($list as $k => $label)
                                            @php
                                                $labelText = is_array($label)
                                                    ? $label['label'] ?? ($label['text'] ?? ($label['value'] ?? '-'))
                                                    : $label;
                                            @endphp
                                            <tr>
                                                <td style="width: 5mm;">{{ $k + 1 }}.</td>
                                                <td style="width: 240mm;">{{ $labelText }}</td>
                                            </tr>
                                        @endforeach
                                    </table>
                                    <br>
                                    @php $yn = $aliasYN($ans); @endphp
                                    <table class="table table-text" cellspacing="0" cellpadding="0">
                                        <tr>
                                            <td style="width: 22mm;">
                                                <div class="image-and-text">
                                                    <img src="{{ $yn === 'yes' ? $iconTick : $iconEmpty }}"
                                                        width="18">
                                                    <p>Ya</p>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="image-and-text">
                                                    <img src="{{ $yn === 'no' ? $iconTick : $iconEmpty }}"
                                                        width="18">
                                                    <p>Tidak</p>
                                                </div>
                                            </td>
                                        </tr>
                                    </table>
                                    <br>

                                    {{-- ===== CASE: SINGLE CHOICE ===== --}}
                                @elseif (in_array($type, ['single_choice', 'radio'], true))
                                    @php
                                        $opts = $toArray($item['options'] ?? []);
                                        $ansNorm = $norm(
                                            is_array($ans) ? $ans['label'] ?? ($ans['value'] ?? '') : $ans,
                                        );
                                    @endphp
                                    <table class="table table-text" cellspacing="0" cellpadding="0">
                                        <tr>
                                            @foreach ($opts as $opt)
                                                @php
                                                    $label = is_array($opt)
                                                        ? $opt['label'] ?? ($opt['value'] ?? '-')
                                                        : $opt;
                                                    $checked = $norm($label) === $ansNorm;
                                                @endphp
                                                <td style="padding-right: 8pt;">
                                                    <div class="image-and-text">
                                                        <img src="{{ $checked ? $iconTick : $iconEmpty }}"
                                                            width="18">
                                                        <p>{{ $label }}</p>
                                                    </div>
                                                </td>
                                            @endforeach
                                        </tr>
                                    </table>
                                    <br>

                                    {{-- ===== CASE: MULTIPLE CHOICE ===== --}}
                                @elseif (in_array($type, ['multiple_choice', 'checkbox'], true))
                                    @php
                                        $opts = $toArray($item['options'] ?? []);
                                        $ansArr = $toArray($ans);
                                        $ansNormSet = array_map(
                                            $norm,
                                            array_map(function ($v) {
                                                return is_array($v) ? $v['label'] ?? ($v['value'] ?? '') : $v;
                                            }, $ansArr),
                                        );
                                    @endphp
                                    <table class="table table-text" cellspacing="0" cellpadding="0">
                                        @foreach ($opts as $k => $opt)
                                            @php
                                                $label = is_array($opt)
                                                    ? $opt['label'] ?? ($opt['value'] ?? '-')
                                                    : $opt;
                                                $checked = in_array($norm($label), $ansNormSet, true);
                                            @endphp
                                            <tr>
                                                <td style="width: 5mm;">{{ $k + 1 }}.</td>
                                                <td>
                                                    <div class="image-and-text">
                                                        <img src="{{ $checked ? $iconTick : $iconEmpty }}"
                                                            width="18">
                                                        <p>{{ $label }}</p>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </table>
                                    <br>

                                    {{-- ===== DEFAULT (teks/tanggal/angka/dll) ===== --}}
                                @else
                                    @php
                                        $val = $ans;
                                        if (is_array($val)) {
                                            $val = json_encode($val, JSON_UNESCAPED_UNICODE);
                                        }
                                    @endphp
                                    <div>{{ $val === null || $val === '' ? '-' : $val }}</div>
                                    <br>
                                @endif
                            </td>
                        </tr>
                    @endforeach

                    {{-- ===== Pernyataan & Setuju ===== --}}
                    <tr>
                        <td colspan="2" style="width:250mm;">
                            Dengan ini Saya <b>MENYATAKAN</b> bahwa Saya telah membaca, memahami informasi dan manfaat
                            asuransi ini serta telah menjawab dengan lengkap, benar dan sejujur-jujurnya seluruh
                            pertanyaan
                            di atas, serta menyetujui bahwa Penanggung berhak untuk membatalkan perjanjian asuransi ini
                            sejak
                            awal dan tidak wajib membayar klaim manfaat asuransi dan ganti rugi apapun, apabila
                            pernyataan dan
                            jawaban yang saya sampaikan tidak benar dan tidak sesuai dengan kondisi yang sebenarnya.
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2" style="width:250mm;">
                            <br>
                            <div class="image-and-text">
                                {{-- <img src="{{ $iconAgree }}" width="24"> --}}
                                <p><b>Setuju</b></p>
                            </div>
                        </td>
                    </tr>
                </table>


                {{-- Pernyataan 1 --}}
                {{-- <div class="declaration no-page-break">
                    <p class="declaration-text">
                        Dengan ini Saya <strong>MENYATAKAN</strong> bahwa Saya telah membaca, memahami informasi dan
                        manfaat asuransi ini serta telah menjawab dengan lengkap, benar dan sejujur-jujurnya seluruh
                        pertanyaan di atas, serta menyetujui bahwa Penanggung berhak untuk membatalkan perjanjian
                        asuransi ini sejak awal dan tidak wajib membayar klaim manfaat asuransi dan ganti rugi apapun,
                        apabila pernyataan dan jawaban yang saya sampaikan tidak benar dan tidak sesuai dengan kondisi
                        yang sebenarnya.
                    </p>
                    <div class="image-and-text">
                        <img src="{{ asset('assets/images/check-approve.png') }}" alt="logo approve"
                            class="approve-icon">
                        <p class="agree-text"><b>Setuju</b></p>
                    </div>
                </div> --}}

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
                        <img src="{{ asset('assets/images/check-approve.png') }}" alt="logo approve" width="20">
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
