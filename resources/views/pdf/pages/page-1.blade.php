<div class="page page-1">
    <div class="container">
        {{-- Banner judul (opsional) --}}
        <div class="banner-wrapper no-page-break">
            <img class="full-width" src="{{ public_path('assets/images/banner_title_questionnaire.png') }}"
                alt="Title Banner">
        </div>

        {{-- Konten page 1 --}}
        <h2 class="question-title">Program yang Anda ambil membutuhkan tambahan informasi berikut:</h2>
        <ol>
            <li>Konfirmasi Data Kesehatan</li>
            <li>Persetujuan Pinjaman Premi Otomatis</li>
            <li>…</li>
        </ol>

        {{-- contoh blok jawaban --}}
        @foreach ($answersPage1 ?? [] as $i => $row)
            <div style="margin-bottom:14pt;">
                <p><strong>{{ $i + 1 }}.</strong> {{ $row['question'] ?? '-' }}</p>
                <div class="box">{{ $row['answer'] ?? '-' }}</div>
            </div>
        @endforeach
    </div>

    {{-- Footer khusus halaman 1 (opsional) --}}
    <div class="footer-abs">
        <img class="full-width" src="{{ public_path('assets/images/footer-image-page-1.png') }}" alt="Footer Page 1">
    </div>
</div>
