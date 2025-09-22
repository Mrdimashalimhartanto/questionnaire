{{-- resources/views/pdf/pages/page-2.blade.php --}}
<div class="page page-2">
    <div class="content-foreground">
        <div class="container">

            <div class="no-page-break">
                <div style="margin-top:24px;margin-bottom:8px;border-top:2px solid #0C8160;"></div>
                <p style="color:#0C8160;font-weight:bold;font-size:13px;">
                    Proses 2 : Persetujuan terkait Ketentuan Pinjaman Premi Otomatis
                </p>

                <ol class="custom-ordered">
                    <li>Apabila pembayaran Premi tidak diterima sampai dengan berakhirnya Masa Leluasa, dan</li>
                    <li>Polis sudah memiliki Nilai Tunai,</li>
                </ol>

                <p style="margin-top:10px;">
                    Maka Penanggung akan memberlakukan Pinjaman Premi Otomatis untuk menjaga Polis tetap aktif dengan
                    ketentuan sebagai berikut:
                </p>

                <ol class="lower-alpha">
                    <li>Hanya berlaku dengan jumlah tunggakan premi lebih kecil atau sama dengan 80% dari Nilai Tunai
                        setelah dikurangi kewajiban lain;</li>
                    <li>Selama berlakunya Pinjaman Premi Otomatis, Nilai Tunai yang terbentuk akan digunakan sebagai
                        jaminan atas Pinjaman Premi Otomatis yang diberikan oleh Penanggung;</li>
                    <li>Pinjaman Premi Otomatis ini akan dikenakan bunga yang besarnya akan ditetapkan sesuai dengan
                        ketentuan Penanggung dari waktu ke waktu;</li>
                    <li>Apabila selama berlakunya Pinjaman Premi Otomatis tersebut Nilai Tunai yang menjadi jaminan
                        jumlahnya lebih kecil dari Premi tertunggak beserta beban bunga dan kewajiban lain (bila ada),
                        maka Polis otomatis berakhir atau lapse sejak Tanggal Jatuh Tempo Premi terakhir yang tidak
                        dibayar. Pemegang Polis dapat melakukan Pemulihan Polis dengan melunasi seluruh Premi yang
                        tertunggak beserta beban bunga dan kewajiban lain (bila ada);</li>
                    <li>Apabila Pemegang Polis mempunyai hak menerima Manfaat Asuransi, maka Penanggung akan membayarkan
                        Manfaat Asuransi setelah dipotong dengan seluruh premi yang tertunggak beserta beban bunga dan
                        kewajiban lain (bila ada);</li>
                    <li>Apabila Pemegang Polis mengembalikan kepada Penanggung untuk memanfaatkan fasilitas Pinjaman
                        Premi Otomatis, Pemegang Polis diwajibkan melunasi setiap dan seluruh premi yang tertunggak yang
                        muncul dalam periode Pinjaman Premi Otomatis beserta beban bunga dan kewajiban lain (bila ada);
                    </li>
                    <li>Informasi saldo Nilai Tunai yang terbentuk dan data Pinjaman Premi Otomatis beserta beban bunga
                        dan kewajiban lain (bila ada) dapat diakses melalui Dashboard yang disediakan Penanggung;</li>
                    <li>Bapak/Ibu dapat membaca dan mempelajari lebih lanjut ketentuan Pinjaman Premi Otomatis ini di
                        Ketentuan Polis dan juga di Ringkasan Informasi Produk dan Layanan yang kami kirimkan setelah
                        Polis aktif.</li>
                </ol>

                <div class="image-and-text">
                    <img src="{{ public_path('assets/images/check-approve.png') }}" alt="logo approve" width="20">
                    <p><b>Setuju</b></p>
                </div>
            </div>

        </div>
    </div>

    @include('pdf.partials.footerbar')
</div>
