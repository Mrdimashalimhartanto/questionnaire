{{-- resources/views/pdf/pages/page-1.blade.php --}}
{{-- <div class="page page-1">
    <div class="content-foreground">
        <div class="container">

            <p class="question-title">Program yang Anda ambil membutuhkan tambahan informasi berikut:</p>
            <ol>
                <li>Konfirmasi Data Kesehatan</li>
                <li>Persetujuan Pinjaman Premi Otomatis</li>
            </ol>

            <div class="divider"></div>
            <h2 class="question-title">Proses 1: Questionnaire Asuransi Ciputra Indonesia</h2>

            @include('pdf.partials.questions-loop')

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
</div> --}}


<header>
    <img src="{{ url('https://esim.ciputralife.com/assets/images/target-dana/header-image.png') }}" alt="Header Image" width="100%">
</header>
<footer>
    <img src="{{ url('https://esim.ciputralife.com/assets/images/target-dana/footer-image-page-1.png') }}" alt="Footer Image"
        width="100%">
</footer>
<div class="page">
    <table class="table table-text" cellspacing=0 cellpadding=0>
        <tr>
            <td colspan="2" style="width:250mm;">Program yang Anda ambil membutuhkan tambahan kelengkapan informasi
                berikut ini untuk dapat diproses lebih lanjut:</td>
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
        <img src="{{ url('https://esim.ciputralife.com/assets/images/target-dana/list-td.png') }}" style="width:100%;">
        <div style="position:absolute;margin-left:5mm;top:94.5mm;">
            <p style="font:16px 'Arial';color:white;">
                Proses 1 : Konfirmasi Data Kesehatan</p>
        </div>
    </div>
    <table class="table table-text" cellspacing=0 cellpadding=0>
        <tr>
            @include('pdf.partials.questions-loop')
        </tr>
        <tr>
            <td colspan="2" style="width:250mm;">
                Dengan ini Saya MENYATAKAN bahwa Saya telah membaca, memahami informasi dan manfaat asuransi ini serta
                telah
                menjawab dengan lengkap, benar dan sejujur-jujurnya seluruh pertanyaan di atas, serta menyetujui bahwa
                Penanggung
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
                    <img src="{{ url('https://esim.ciputralife.com/assets/images/target-dana/check-approve.png') }}" width="24px">
                    <p><b>Setuju</b></p>
                </div>
            </td>
        </tr>
    </table>
</div>
