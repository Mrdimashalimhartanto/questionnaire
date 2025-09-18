<div class="page p2">
    <div class="container">

        {{-- header kecil halaman --}}
        <div class="divider" style="margin-top:8pt; margin-bottom:8pt;"></div>
        <p class="question-title" style="margin-top:0;">
            Proses 2 : Persetujuan terkait Ketentuan Pinjaman Premi Otomatis
        </p>

        {{-- pembuka --}}
        <ol class="custom-ordered" style="margin-top:6pt;">
            <li>Apabila pembayaran Premi tidak diterima sampai dengan berakhirnya Masa Leluasa, dan</li>
            <li>Polis sudah memiliki Nilai Tunai,</li>
        </ol>

        <p style="margin-top:10px;">
            Maka Penanggung akan memberlakukan Pinjaman Premi Otomatis untuk menjaga Polis tetap aktif dengan ketentuan
            sebagai berikut:
        </p>

        {{-- butir-butir ketentuan --}}
        <ol style="list-style-type: lower-alpha; padding-left: 18pt; margin-top:6pt;">
            <li>Hanya berlaku dengan jumlah tunggakan premi &le; 80% dari Nilai Tunai setelah dikurangi kewajiban lain;
            </li>
            <li>Selama berlakunya Pinjaman Premi Otomatis, Nilai Tunai yang terbentuk akan digunakan sebagai jaminan;
            </li>
            <li>Pinjaman Premi Otomatis dikenakan bunga sesuai ketentuan Penanggung dari waktu ke waktu;</li>
            <li>Jika Nilai Tunai &lt; premi tertunggak + bunga + kewajiban lain, Polis otomatis berakhir (lapse);
                Pemegang Polis dapat melakukan pemulihan sesuai ketentuan;</li>
            <li>Jika berhak menerima Manfaat Asuransi, nilai manfaat akan dipotong premi tertunggak, bunga, dan
                kewajiban lain (bila ada);</li>
            <li>Dengan memanfaatkan fasilitas ini, Pemegang Polis wajib melunasi setiap premi tertunggak yang muncul
                selama periode fasilitas beserta bunganya;</li>
            <li>Informasi saldo Nilai Tunai dan data fasilitas dapat diakses melalui Dashboard yang disediakan
                Penanggung;</li>
            <li>Detail ketentuan terdapat pada Ketentuan Polis dan Ringkasan Informasi Produk &amp; Layanan (RIPL)
                setelah Polis aktif.</li>
        </ol>

        <div class="image-and-text" style="margin-top:10pt;">
            <img src="{{ public_path('assets/images/check-approve.png') }}" alt="logo approve" width="20">
            <p><b>Setuju</b></p>
        </div>

    </div>

    {{-- Footer khusus Page 2 --}}
    <div class="footer-abs">
        <img src="{{ public_path('assets/images/footer-image-page-2.png') }}" alt="Footer Page 2">
    </div>
</div>
