<div class="page page-2">
    <div class="container">
        <h2 class="question-title">Data Tambahan</h2>

        @foreach ($answersPage2 ?? [] as $i => $row)
            <div style="margin-bottom:14pt;">
                <p><strong>{{ $i + 1 }}.</strong> {{ $row['question'] ?? '-' }}</p>
                <div class="box">{{ $row['answer'] ?? '-' }}</div>
            </div>
        @endforeach
    </div>

    <div class="footer-abs-2">
        <img class="full-width" src="{{ public_path('assets/images/footer-image-page-2.png') }}" alt="Footer Page 2">
    </div>
</div>
