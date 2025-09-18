<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>PDF Questionnaire</title>

    <style>
        .content {
            color: #333;
            font: 24px "Arial";
        }

        /* Header/Footer fixed untuk tiap halaman */
        header,
        footer {
            position: fixed;
            left: 0;
            right: 0;
        }

        header {
            top: 0;
            height: 100px;
        }

        footer {
            bottom: 0;
            height: 70px;
        }

        /* Area konten halaman */
        .page {
            padding-top: 140px;
            /* kompensasi tinggi header */
            padding-left: 70px;
            padding-right: 70px;
        }

        .table-text {
            line-height: 1.5;
            padding-top: 2px;
            padding-bottom: 2px;
            text-align: justify;
        }

        .table td,
        .table th {
            vertical-align: top;
            padding: 1mm 1mm 1mm 0mm;
        }

        .image-and-text img,
        .image-and-text p {
            display: inline-block;
            vertical-align: middle;
            margin: 0;
            padding: 0;
        }

        /* Box jawaban sederhana */
        .box {
            border: 1px solid #333;
            padding: 6px 8px;
            margin-top: 6px;
            font-size: 14px;
        }

        /* Tampilan radio/checkbox untuk render statis di PDF */
        .q-answers {
            display: inline-block;
            margin-top: 6px;
        }

        .radio-label {
            margin-right: 14px;
            font-size: 13px;
        }

        .radio {
            display: inline-block;
            width: 12px;
            height: 12px;
            border: 1px solid #333;
            border-radius: 50%;
            margin-right: 6px;
        }

        .radio.is-checked {
            background: #333;
        }

        .checkbox-label {
            font-size: 13px;
        }

        /* Pesan bawah halaman */
        .table-msg {
            text-align: center;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            width: 100%;
        }

        .table-msg p {
            font-size: 11px;
            border: 1px solid #333;
            margin: 0 50px 10px 50px;
            padding: 10px 6px;
            font-weight: bold;
        }

        /* Page break antar halaman */
        .page-break {
            page-break-after: always;
        }
    </style>
</head>

<body class="content">
    {{-- ====================== PAGE 1 ====================== --}}
    <header>
        {{-- Ganti ke public_path(...) kalau pakai DOMPDF tanpa remote --}}
        <img src="{{ asset('assets/images/target-dana/header-image.png') }}" alt="Header Image" width="100%">
    </header>
    <footer>
        <img src="{{ asset('assets/images/target-dana/footer-image-page-1.png') }}" alt="Footer Image" width="100%">
    </footer>

    <div class="page">
        {{-- Identitas dari template halaman 1 --}}
        <table class="table table-text" cellspacing="0" cellpadding="0">
            <tr>
                <td style="width:70mm">NAMA PEMEGANG POLIS</td>
                <td style="width:1mm">:</td>
                <td style="width:179mm;">{{ $ph_name ?? '-' }}</td>
            </tr>
            <tr>
                <td style="width:70mm">NAMA TERTANGGUNG</td>
                <td style="width:1mm">:</td>
                <td style="width:179mm;">{{ $in_name ?? '-' }}</td>
            </tr>
            <tr>
                <td style="width:70mm">NOMOR POLIS</td>
                <td style="width:1mm">:</td>
                <td style="width:179mm;">{{ $no_polis ?? '-' }}</td>
            </tr>
        </table>

        <table class="table table-text" cellspacing="0" cellpadding="0" style="margin-top:8px;">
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

        <div style="margin-top:10px;">
            <img src="{{ asset('assets/images/target-dana/list-td.png') }}" style="width:100%;">
            <div style="position:absolute;margin-left:5mm;top:94.5mm;">
                <p style="font:16px 'Arial';color:white;">Proses 1 : Konfirmasi Data Kesehatan</p>
            </div>
        </div>

        {{-- ====== LOOP HASIL QUESTIONNAIRE (pakai partial) ====== --}}
        @include('pdf._answers_loop', ['answers' => $answers ?? []])

        {{-- Pernyataan & Setuju (diambil dari page-1.html) --}}
        <table class="table table-text" cellspacing="0" cellpadding="0" style="margin-top:10px;">
            <tr>
                <td colspan="2" style="width:250mm;">
                    Dengan ini Saya MENYATAKAN bahwa Saya telah membaca, memahami informasi dan manfaat asuransi ini
                    serta telah
                    menjawab dengan lengkap, benar dan sejujur-jujurnya seluruh pertanyaan di atas, serta menyetujui
                    bahwa Penanggung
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
                        <img src="{{ asset('assets/images/target-dana/check-approve.png') }}" width="24px"
                            alt="approve">
                        <p><b>Setuju</b></p>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="table-msg">
        <p>
            Sesuai pengisian yang dilakukan Pemegang Polis secara elektronik melalui www.ciputraeclub.co.id
            pada tanggal {{ $formatted_date_time ?? now()->timezone('Asia/Jakarta')->format('d F Y H:i') }} WIB
        </p>
    </div>

    <div class="page-break"></div>

    {{-- ====================== PAGE 2 (APL) ====================== --}}
    <header>
        <img src="{{ asset('assets/images/target-dana/header-image.png') }}" alt="Header Image" width="100%">
    </header>
    <footer>
        <img src="{{ asset('assets/images/target-dana/footer-image-page-2.png') }}" alt="Footer Image" width="100%">
    </footer>

    <div class="page">
        <div style="margin-top:10px;">
            <img src="{{ asset('assets/images/target-dana/list-td.png') }}" style="width:100%;">
            <div style="position:absolute;margin-left:5mm;top:36.6mm;">
                <p style="font:16px 'Arial';color:white;">
                    Proses 2 : Persetujuan terkait Ketentuan Pinjaman Premi Otomatis
                </p>
            </div>
        </div>

        {{-- Butir a–h dari file page-2.html --}}
        <table class="table table-text" cellspacing="0" cellpadding="0" style="margin-top:10px;">
            <tr>
                <td style="width:2.5mm">1.</td>
                <td style="width:247.5mm;">Apabila pembayaran Premi tidak diterima sampai dengan berakhirnya Masa
                    Leluasa, dan</td>
            </tr>
            <tr>
                <td style="width:2.5mm">2.</td>
                <td style="width:247.5mm;">
                    Polis sudah memiliki Nilai Tunai,<br><br>
                    Maka Penanggung akan memberlakukan Pinjaman Premi Otomatis untuk menjaga Polis tetap aktif dengan
                    ketentuan sebagai berikut:
                    <br><br>

                    <table class="table table-text" cellspacing="0" cellpadding="0">
                        <tr>
                            <td style="width:2.5mm">a.</td>
                            <td style="width:245mm;">Hanya berlaku dengan jumlah tunggakan premi lebih kecil atau sama
                                dengan 80% dari Nilai Tunai setelah dikurangi kewajiban lain;</td>
                        </tr>
                        <tr>
                            <td style="width:2.5mm">b.</td>
                            <td style="width:245mm;">Selama berlakunya Pinjaman Premi Otomatis, Nilai Tunai yang
                                terbentuk akan digunakan sebagai jaminan atas Pinjaman Premi Otomatis yang diberikan
                                oleh Penanggung;</td>
                        </tr>
                        <tr>
                            <td style="width:2.5mm">c.</td>
                            <td style="width:245mm;">Pinjaman Premi Otomatis ini akan dikenakan bunga yang besarnya akan
                                ditetapkan sesuai dengan ketentuan Penanggung dari waktu ke waktu;</td>
                        </tr>
                        <tr>
                            <td style="width:2.5mm">d.</td>
                            <td style="width:245mm;">Apabila selama berlakunya Pinjaman Premi otomatis tersebut Nilai
                                Tunai yang menjadi jaminan jumlahnya lebih kecil dari Premi tertunggak beserta beban
                                bunga dan kewajiban lain (bila ada), maka Polis otomatis berakhir (lapse) sejak Tanggal
                                Jatuh Tempo Premi terakhir yang tidak dibayar. Pemegang Polis dapat melakukan Pemulihan
                                Polis dengan melunasi seluruh Premi yang tertunggak ditambah beban bunga dan kewajiban
                                lain (bila ada);</td>
                        </tr>
                        <tr>
                            <td style="width:2.5mm">e.</td>
                            <td style="width:245mm;">Apabila Pemegang Polis mempunyai hak menerima Manfaat Asuransi,
                                maka Penanggung akan membayarkan Manfaat Asuransi setelah dipotong dengan seluruh premi
                                yang tertunggak beserta bunga dan kewajiban lain (bila ada);</td>
                        </tr>
                        <tr>
                            <td style="width:2.5mm">f.</td>
                            <td style="width:245mm;">Apabila Pemegang Polis memberitahukan kepada Penanggung untuk
                                berhenti memanfaatkan fasilitas Pinjaman Premi Otomatis, Pemegang Polis diwajibkan
                                melunasi setiap dan seluruh premi yang tertunggak dalam periode Pinjaman Premi Otomatis
                                beserta beban bunga dan kewajiban lain (bila ada);</td>
                        </tr>
                        <tr>
                            <td style="width:2.5mm">g.</td>
                            <td style="width:245mm;">Informasi saldo Nilai Tunai yang terbentuk dan data Pinjaman Premi
                                Otomatis beserta beban bunga dan kewajiban lain (bila ada) dapat diakses melalui
                                Dashboard yang disediakan Penanggung;</td>
                        </tr>
                        <tr>
                            <td style="width:2.5mm">h.</td>
                            <td style="width:245mm;">Bapak/Ibu dapat membaca dan mempelajari lebih lanjut ketentuan
                                Pinjaman Premi Otomatis ini di Ketentuan Polis dan juga di Ringkasan Informasi Produk
                                dan Layanan yang kami kirimkan setelah Polis aktif.</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <br>
        <table class="table table-text" cellspacing="0" cellpadding="0">
            <tr>
                <td colspan="2" style="width:250mm;">
                    Saya dengan ini menyatakan sudah MEMBACA, MEMAHAMI dan MENYETUJUI ketentuan Pinjaman Premi Otomatis
                    tersebut di atas
                </td>
            </tr>
            <tr>
                <td colspan="2" style="width:250mm;">
                    <br>
                    <div class="image-and-text">
                        <img src="{{ asset('assets/images/target-dana/check-approve.png') }}" width="24px"
                            alt="approve">
                        <p><b>Setuju</b></p>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="table-msg">
        <p>
            Sesuai pengisian yang dilakukan Pemegang Polis secara elektronik melalui www.ciputraeclub.co.id
            pada tanggal {{ $formatted_date_time ?? now()->timezone('Asia/Jakarta')->format('d F Y H:i') }} WIB
        </p>
    </div>

    <div class="page-break"></div>

    {{-- ====================== PAGE 3 (T&C Email Style – opsional) ====================== --}}
    {{-- Bagian ini mengambil konten dari tnc.html; aktifkan jika kamu mau pisahkan T&C jadi halaman sendiri --}}
    <div class="page">
        <div style="width: 100%; margin: 0 auto;">
            <div align="center" style="margin-bottom:10px;">
                <img src="{{ asset('assets/images/ciputralife-logo-mail.jpg') }}" alt="logo">
            </div>

            <p style="text-align:center;"><strong>KETENTUAN PEMBERLAKUAN PINJAMAN PREMI OTOMATIS (AUTOMATIC PREMIUM
                    LOAN) UNTUK PRODUK ASURANSI TARGET DANA</strong></p>

            <ol style="list-style-type: decimal;margin-left:8px;">
                <li><strong>Apabila pembayaran Premi tidak diterima sampai dengan berakhirnya Masa Leluasa</strong>,
                    dan&nbsp;</li>
                <li><strong>Polis sudah memiliki Nilai Tunai</strong>,&nbsp;</li>
            </ol>

            <p style="text-align:justify;margin-left:25px;">
                maka Penanggung akan <strong>memberlakukan Pinjaman Premi Otomatis (Automatic Premium Loan) untuk
                    menjaga Polis tetap aktif dengan ketentuan sebagai berikut</strong> :
            </p>

            {{-- (Daftar a–h serupa halaman 2, bisa dibiarkan ringkas atau diulang penuh sesuai kebutuhan) --}}
            <h3 style="margin-top:16px;"><i><strong>MENYETUJUI</strong></i></h3>
            <p>Jakarta, {{ $formatted_date_time ?? now()->timezone('Asia/Jakarta')->format('d F Y H:i') }}</p>
        </div>
    </div>

</body>

</html>
