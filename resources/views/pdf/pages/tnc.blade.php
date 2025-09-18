<div class="page page-tnc">
    <div class="container">
        <h2 class="question-title">Pernyataan & Ketentuan</h2>

        <p class="no-page-break">
            Dengan ini Saya <strong>MENYATAKAN</strong> bahwa Saya telah membaca, memahami informasi dan manfaat
            asuransi ini serta telah menjawab dengan lengkap, benar dan sejujur-jujurnya seluruh pertanyaan di atas,
            serta menyetujui bahwa Penanggung berhak untuk membatalkan perjanjian asuransi ini sejak awal dan tidak
            wajib
            membayar klaim manfaat asuransi dan ganti rugi apapun, apabila pernyataan dan jawaban yang saya sampaikan
            tidak
            benar dan tidak sesuai dengan kondisi yang sebenarnya.
        </p>

        <div style="height:8pt"></div>

        <div class="image-and-text no-page-break">
            <img src="{{ public_path('assets/images/check-approve.png') }}" alt="logo approve" class="approve-icon">
            <p><b>Setuju</b></p>
        </div>

        {{-- TTD area --}}
        <div style="margin-top:28pt;" class="no-page-break">
            <p>Tanda Tangan Pemegang Polis</p>
            <div style="height:60pt;border-bottom:1px solid #aaa;"></div>
            <p style="margin-top:6pt;">Nama: {{ $signName ?? '________________' }}</p>
            <p>Tanggal: {{ $signDate ?? now()->format('d/m/Y') }}</p>
        </div>
    </div>
</div>
