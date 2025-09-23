{{-- resources/views/pdf/pages/page-1.blade.php --}}
<div class="page page-1">
    <div class="content-foreground">
        <div class="container">
            <table class="table table-text" cellspacing=0 cellpadding=0>
                <tr>
                    <td style="width:70mm">NAMA PEMEGANG POLIS</td>
                    <td style="width:1mm">:</td>
                    <td style="width:179mm;">Dimas Halim Hartanto</td>

                </tr>
                <tr>
                    <td style="width:70mm">PRODUK</td>
                    <td style="width:1mm;">:</td>
                    <td style="width:179mm;">Asuransi Target Dana</td>
                </tr>
                <tr>
                    <td style="width:70mm">NOMOR POLIS</td>
                    <td style="width:1mm;">:</td>
                    <td style="width:179mm;">Asuransi Target Dana</td>
                </tr>

            </table>
            <p class="question-title">Program yang Anda ambil membutuhkan tambahan informasi berikut:</p>
            <ol>
                <li>Konfirmasi Data Kesehatan</li>
                <li>Persetujuan Pinjaman Premi Otomatis</li>
            </ol>

            <h2 class="question-title">Proses 1: Questionnaire Asuransi Ciputra Indonesia</h2>

            {{-- Loop Q&A --}}
            @include('pdf.partials.questions-loop')
            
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
