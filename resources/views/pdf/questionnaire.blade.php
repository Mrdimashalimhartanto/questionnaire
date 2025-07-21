<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <title>PDF Questionnaire</title>
    <link rel="stylesheet" href="{{ public_path('css/pdf-questionnaire.css') }}">
</head>

<body>
    <div class="page">
        <div class="hero-header">
            <h1>Questionnaire</h1>
            <p>Selamat datang di Questionnaire Asuransi Ciputra Life! Temukan solusi perlindungan terbaik dengan
                menjawab beberapa pertanyaan sederhana.</p>
        </div>

        <div class="form-header-banner">
            <p>
                Form Pengisian Questionnaire<br />Asuransi Ciputra Indonesia
            </p>
            <img src="{{ asset('assets/images/logo.png') }}" alt="Ciputra Life Logo">
        </div>

        <div class="content-area content-area-with-button">
            <p class="primary-color mt-20 mb-10"><strong>Program yang Anda ambil membutuhkan tambahan kelengkapan
                    informasi berikut
                    ini untuk diproses lebih lanjut:</strong></p>
            <ul>
                <li>1. Konfirmasi Data Kesehatan</li>
                <li>2. Persetujuan terkait Pinjaman Premi Otomatis</li>
            </ul>

            <div class="section-divider"></div>

            <h2 class="primary-color mt-20 mb-10">Proses 1: Questionnaire Asuransi Ciputra Indonesia</h2>

            {{-- The foreach loop and switch statement for answers remain largely the same,
                as they are for rendering dynamic content based on data, not layout. --}}
            @foreach ($answers as $index => $item)
                <div class="question">
                    <p><strong>{{ $index + 1 }}.</strong> {{ $item['question'] ?? '-' }}</p>

                    @php
                        $type = $item['type'] ?? null;
                        $answer = $item['answer'] ?? '';
                        $lowerAnswer = strtolower(is_string($answer) ? $answer : '');
                    @endphp

                    @switch($type)
                        @case('1')
                        @case('3')
                            <div class="input-text">{{ $answer }}</div>
                        @break

                        @case('2')
                            <div class="input-text">{{ \Carbon\Carbon::parse($answer)->translatedFormat('d F Y') }}</div>
                        @break

                        @case('4')
                            @php $options = is_array($answer) ? $answer : json_decode($answer, true); @endphp
                            <div class="checkbox-group">
                                @foreach ($options as $opt)
                                    <label><input type="checkbox" {{ !empty($opt['selected']) ? 'checked' : '' }} disabled>
                                        {{ $opt['option_text'] ?? '-' }}</label>
                                @endforeach
                            </div>
                        @break

                        @case('5')
                            <div class="radio-group">
                                <label><input type="radio" {{ in_array($lowerAnswer, ['ya', 'yes']) ? 'checked' : '' }}
                                        disabled>
                                    Ya</label>
                                <label><input type="radio" {{ in_array($lowerAnswer, ['tidak', 'no']) ? 'checked' : '' }}
                                        disabled>
                                    Tidak</label>
                            </div>
                        @break

                        @case('6')
                            @if (is_array($answer))
                                <ul style="list-style-type: disc; padding-left: 30px;">
                                    @foreach ($answer as $key => $val)
                                        <li><strong>{{ $key }}</strong>:
                                            {{ is_array($val) ? implode(', ', $val) : $val }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <div class="input-text">{{ $answer }}</div>
                            @endif
                        @break

                        @case('7')
                            <div class="radio-group">
                                <label><input type="radio" {{ $lowerAnswer === 'yes' ? 'checked' : '' }} disabled> Ya</label>
                                <label><input type="radio" {{ $lowerAnswer === 'no' ? 'checked' : '' }} disabled>
                                    Tidak</label>
                            </div>
                            @if (isset($item['nested']))
                                <div style="margin-left: 20px; margin-top: 10px;">
                                    @foreach ($item['nested'] as $nestedItem)
                                        <p style="margin-bottom: 5px;"><strong>- {{ $nestedItem['question'] ?? '-' }}</strong>
                                        </p>
                                        <div class="input-text">{{ $nestedItem['answer'] ?? '-' }}</div>
                                    @endforeach
                                </div>
                            @endif
                        @break

                        @default
                            <div class="input-text">{{ $answer }}</div>
                    @endswitch
                </div>
            @endforeach

            <p class="declaration-text">
                Dengan ini Saya <strong>MENYATAKAN</strong> bahwa Saya telah membaca, memahami informasi dan manfaat
                asuransi ini serta telah
                menjawab dengan lengkap, benar dan sejujur-jujurnya seluruh pertanyaan di atas, serta menyetujui
                Penanggung berhak untuk
                membatalkan perjanjian asuransi ini sejak awal apabila ada pernyataan atau keterangan yang tidak benar
                atau ada fakta-fakta
                yang disembunyikan, dan Saya setuju bahwa apabila ada pernyataan atau keterangan yang tidak benar atau
                ada fakta-fakta yang
                disembunyikan, Penanggung berhak untuk membatalkan perjanjian asuransi ini sejak awal.
            </p>
            <div class="checkbox-consent">
                <input type="checkbox" checked disabled style="vertical-align: middle;"> <span
                    style="vertical-align: middle;">Setuju</span>
            </div>

            <div class="section-divider"></div>

            <h2 class="primary-color mt-20 mb-10">Proses 2: Persetujuan terkait Ketentuan Pinjaman Premi Otomatis</h2>
            <p class="declaration-text">
                Dengan ini Saya <strong>MENYATAKAN</strong> bahwa Saya telah membaca, memahami informasi dan menyetujui
                ketentuan yang berlaku.
            </p>
            <ol>
                <li>Apabila pembayaran premi tidak diterima sampai dengan berakhirnya masa leluasa, dan:
                    <ol type="a">
                        <li>Polis sudah memiliki Nilai Tunai;</li>
                        <li>Maka Penanggung akan memberikan Pinjaman Premi Otomatis untuk membayar Premi yang jatuh
                            tempo sesuai dengan ketentuan sebagai berikut:
                            <ol type="i">
                                <li>Pinjaman Premi Otomatis akan diberikan sejumlah Premi yang belum dibayar ditambah
                                    bunga Pinjaman Premi Otomatis sampai dengan tanggal jatuh tempo berikutnya.</li>
                                <li>Selama berlakunya Pinjaman Premi Otomatis, total bunga yang terbentuk akan digunakan
                                    sebagai jaminan atas Pinjaman Premi Otomatis yang diberikan oleh Penanggung.</li>
                                <li>Pinjaman Premi Otomatis ini akan dikenakan bunga yang besarnya akan ditetapkan
                                    sesuai dengan ketentuan Penanggung dari waktu ke waktu.</li>
                                <li>Apabila Premi yang terutang tidak dibayar pada tanggal jatuh tempo, dan jumlah
                                    Pinjaman Premi Otomatis (termasuk bunga) mencapai jumlah Nilai Tunai Polis, maka
                                    Polis akan berakhir.</li>
                                <li>Apabila Pemegang Polis mempunyai hak menerima Manfaat Asuransi, maka Penanggung akan
                                    membayarkan Manfaat Asuransi setelah dikurangi seluruh premi yang belum dibayar dan
                                    Pinjaman Premi Otomatis yang terbentuk.</li>
                                <li>Apabila Pemegang Polis mengembalikan kepada Penanggung untuk melunasi sebagian atau
                                    seluruh Pinjaman Premi Otomatis, maka Pengembalian tersebut akan diperhitungkan
                                    dengan mengurangi Pinjaman Premi Otomatis yang terbentuk.</li>
                                <li>Informasi mengenai Pinjaman Premi Otomatis (termasuk bunga) akan dikirimkan kepada
                                    Pemegang Polis secara berkala.</li>
                                <li>Apabila ada perubahan ketentuan Pinjaman Premi Otomatis, Penanggung akan
                                    memberitahukan kepada Pemegang Polis melalui cara yang dianggap patut.</li>
                            </ol>
                        </li>
                    </ol>
                </li>
            </ol>
        </div>
    </div>

    <div class="footer">
        {{-- Re-added the "Lanjutkan" button to the footer area or adjust its parent for positioning --}}
        <div class="footer-columns">
            <div class="footer-left">
                <p><strong>Powered By:</strong></p>
                <p><strong>PT. Asuransi Ciputra Indonesia</strong></p>
                <p>DBS Bank Tower Lt. 14, Ciputra World I<br>
                    Jl. Prof. Dr. Satrio kav 3-5, Jakarta Selatan</p>
                <p class="mt-10">Berizin & diawasi oleh OJK</p>
            </div>
            <div class="footer-right">
                <ul class="footer-menu">
                    <li>BERANDA</li>
                    <li>PELUANG</li>
                    <li>PROGRAM</li>
                    <li>TENTANG KAMI</li>
                    <li>PRIVASI & KEBIJAKAN</li>
                </ul>
                <p style="text-align: right;"><strong>Business Support:</strong> 📞 0819 1150 0234</p>
                <p class="mt-5" style="text-align: right;">Kontak: 📞 1500 239 | WhatsApp 📱 0817 0239 990 | ✉️
                    nasabah@ciputralife.com</p>
                <p class="mt-10" style="text-align: right;">© 2025 Ciputra Life. All Rights Reserved</p>
            </div>
        </div>
    </div>
</body>

</html>
