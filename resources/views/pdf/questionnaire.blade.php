{{-- ====== HERO ====== --}}
<div class="hero">
  <img class="img-full" src="{{ public_path('assets/images/banner-questionnaire.png') }}" alt="Hero Banner">
</div>

{{-- ====== TITLE BANNER ====== --}}
<div class="title-banner">
  <img class="img-full" src="{{ public_path('assets/images/banner_title_questionnaire.png') }}" alt="Title Banner">
</div>

<!-- ================= PAGE 1 ================= -->
<div class="page page-1">
  <div class="container">

    <p class="heading">Program yang Anda ambil membutuhkan tambahan informasi berikut:</p>
    <ol class="ol-tight">
      <li>Konfirmasi Data Kesehatan</li>
      <li>Persetujuan Pinjaman Premi Otomatis</li>
    </ol>

    <div class="divider"></div>

    <h2 class="section-title">Proses 1: Questionnaire Asuransi Ciputra Indonesia</h2>

    {{-- Questions Loop --}}
    @foreach ($answers as $index => $item)
      @php
        $type = $item['type'] ?? null;
        $answer = $item['answer'] ?? '';
        $lowerAnswer = strtolower(is_string($answer) ? $answer : '');
      @endphp

      <div class="q-item">
        <p class="q-text"><strong>{{ $index + 1 }}.</strong> {{ $item['question'] ?? '-' }}</p>

        @switch($type)
          @case('1')
            <div class="box">{{ $answer }}</div>
          @break

          @case('2')
            @php
              try { $formatted = \Carbon\Carbon::parse($answer)->format('d/m/Y'); }
              catch (\Exception $e) { $formatted = $answer; }
            @endphp
            <div class="box">{{ $formatted }}</div>
          @break

          @case('3')
            @php
              $options = isset($item['options'])
                ? (is_array($item['options']) ? $item['options'] : explode(',', $item['options']))
                : [];
              $current = strtolower(trim($answer));
            @endphp

            <div class="q-answers">
              @if (count($options))
                @foreach ($options as $opt)
                  @php
                    $optText = is_array($opt) ? strtolower(trim($opt['option_text'] ?? '')) : strtolower(trim($opt));
                    $label = is_array($opt) ? ($opt['option_text'] ?? '-') : $opt;
                    $checked = $optText === $current;
                  @endphp
                  <span class="radio-label">
                    <span class="radio {{ $checked ? 'is-checked' : '' }}"></span>
                    <span class="radio-text">{{ $label }}</span>
                  </span>
                @endforeach
              @else
                @php
                  $checkedYa = $current === 'ya';
                  $checkedTidak = $current === 'tidak';
                @endphp
                <span class="radio-label">
                  <span class="radio {{ $checkedYa ? 'is-checked' : '' }}"></span>
                  <span class="radio-text">Ya</span>
                </span>
                <span class="radio-label">
                  <span class="radio {{ $checkedTidak ? 'is-checked' : '' }}"></span>
                  <span class="radio-text">Tidak</span>
                </span>
              @endif
            </div>
          @break

          @case('4')
            @php
              $opts = [];
              if (is_array($answer)) $opts = $answer;
              elseif (is_string($answer)) {
                $decoded = json_decode($answer, true);
                if (is_array($decoded) && isset($decoded[0]['option_text'])) $opts = $decoded;
                else {
                  $opts = array_map(fn($v) => ['option_text' => trim($v), 'selected' => true], explode(',', $answer));
                }
              }
            @endphp
            <div class="checks">
              @foreach ($opts as $opt)
                <span class="check">
                  <span class="box-check {{ !empty($opt['selected']) ? 'is-checked' : '' }}"></span>
                  <span>{{ $opt['option_text'] ?? '-' }}</span>
                </span>
              @endforeach
            </div>
          @break

          @case('5')
            <div class="q-answers">
              <span class="radio-label">
                <span class="radio {{ $lowerAnswer === 'yes' ? 'is-checked' : '' }}"></span>
                <span class="radio-text">Ya</span>
              </span>
              <span class="radio-label">
                <span class="radio {{ $lowerAnswer === 'no' ? 'is-checked' : '' }}"></span>
                <span class="radio-text">Tidak</span>
              </span>
            </div>
            <div class="q-sub">
              @if ($lowerAnswer === 'yes')
                <p class="q-sub-q"><strong>Pertanyaan Tambahan:</strong> {{ $item['question_additional'] ?? '-' }}</p>
                <div class="box">{{ $item['answer_additional'] ?? '-' }}</div>
              @else
                <p class="q-sub-q"><strong>Pertanyaan Tambahan (No):</strong> {{ $item['question_additional_no'] ?? '-' }}</p>
                <div class="box">{{ $item['answer_additional_no'] ?? '-' }}</div>
              @endif
            </div>
          @break

          @case('6')
            @if (is_array($answer))
              <table class="kv">
                @foreach ($answer as $k => $v)
                  <tr><td class="k">{{ $k }}</td><td class="v">{{ is_array($v) ? implode(', ', $v) : $v }}</td></tr>
                @endforeach
              </table>
            @else
              <div class="box">{{ $answer }}</div>
            @endif
          @break

          @case('7')
            <div class="q-answers">
              <span class="radio-label">
                <span class="radio {{ $lowerAnswer === 'yes' ? 'is-checked' : '' }}"></span>
                <span class="radio-text">Ya</span>
              </span>
              <span class="radio-label">
                <span class="radio {{ $lowerAnswer === 'no' ? 'is-checked' : '' }}"></span>
                <span class="radio-text">Tidak</span>
              </span>
            </div>
            @if (!empty($item['nested']) && is_array($item['nested']))
              <div class="q-nested">
                @foreach ($item['nested'] as $nested)
                  <p class="q-sub-q"><strong>- {{ $nested['question'] ?? '-' }}</strong></p>
                  <div class="box">{{ $nested['answer'] ?? '-' }}</div>
                @endforeach
              </div>
            @endif
          @break

          @case('8')
            @php
              $ans = $answer;
              if (is_string($ans)) { $decoded = json_decode($ans, true); if (json_last_error() === JSON_ERROR_NONE) $ans = $decoded; }
              $ans = is_array($ans) ? $ans : [];
              $nik = $ans['nik'] ?? '-';
              $nama = $ans['nama'] ?? '-';
              $tempat_lahir = $ans['tempat_lahir'] ?? ($ans['tempat'] ?? '-');
              $tanggal_lahir = $ans['tanggal_lahir'] ?? ($ans['tgl_lahir'] ?? '-');
              $jk = $ans['jenis_kelamin'] ?? ($ans['gender'] ?? '-');
              $gol_darah = $ans['golongan_darah'] ?? ($ans['gol_darah'] ?? '-');
              $alamat = $ans['alamat'] ?? '-';
              $rt = $ans['rt'] ?? '-';
              $rw = $ans['rw'] ?? '-';
              $kelurahan_desa = $ans['kelurahan_desa'] ?? ($ans['kelurahan'] ?? ($ans['desa'] ?? '-'));
              $kecamatan = $ans['kecamatan'] ?? '-';
              $agama = $ans['agama'] ?? '-';
              $status_kawin = $ans['status_perkawinan'] ?? ($ans['status'] ?? '-');
              $pekerjaan = $ans['pekerjaan'] ?? '-';
              $kewarganegaraan = $ans['kewarganegaraan'] ?? ($ans['kwn'] ?? '-');
              $berlaku_hingga = $ans['berlaku_hingga'] ?? ($ans['berlaku'] ?? '-');
            @endphp

            <table class="table-ktp">
              <tr><td>NIK</td><td>: {{ $nik }}</td></tr>
              <tr><td>Nama</td><td>: {{ $nama }}</td></tr>
              <tr><td>Tempat / Tanggal Lahir</td><td>: {{ $tempat_lahir }}{{ $tanggal_lahir ? ', ' . $tanggal_lahir : '' }}</td></tr>
              <tr><td>Jenis Kelamin</td><td>: {{ $jk }}</td></tr>
              <tr><td>Golongan Darah</td><td>: {{ $gol_darah }}</td></tr>
              <tr><td>Alamat</td><td>: {{ $alamat }}</td></tr>
              <tr><td>RT / RW</td><td>: {{ $rt }}/{{ $rw }}</td></tr>
              <tr><td>Kelurahan / Desa</td><td>: {{ $kelurahan_desa }}</td></tr>
              <tr><td>Kecamatan</td><td>: {{ $kecamatan }}</td></tr>
              <tr><td>Agama</td><td>: {{ $agama }}</td></tr>
              <tr><td>Status Perkawinan</td><td>: {{ $status_kawin }}</td></tr>
              <tr><td>Pekerjaan</td><td>: {{ $pekerjaan }}</td></tr>
              <tr><td>Kewarganegaraan</td><td>: {{ $kewarganegaraan }}</td></tr>
              <tr><td>Berlaku Hingga</td><td>: {{ $berlaku_hingga }}</td></tr>
            </table>
          @break

          @default
            <div class="box">{{ $answer }}</div>
        @endswitch
      </div>
    @endforeach

    {{-- Pernyataan 1 --}}
    <div class="declaration no-break">
      <p class="declaration-text">
        Dengan ini Saya <strong>MENYATAKAN</strong> bahwa Saya telah membaca, memahami informasi dan manfaat asuransi ini...
      </p>
      <div class="agree">
        <img src="{{ public_path('assets/images/check-approve.png') }}" alt="logo approve" class="agree-icon">
        <span class="agree-text"><strong>Setuju</strong></span>
      </div>
    </div>

  </div>

  {{-- FOOTER PAGE 1 --}}
  <div class="footer footer-1">
    <img class="img-full" src="{{ public_path('assets/images/footer-image-page-1.png') }}" alt="Footer Page 1">
  </div>
</div>

<!-- ================= PAGE 2 ================= -->
<div class="page page-2">
  <div class="container">

    <div class="bar-top"></div>
    <p class="section-title">Proses 2 : Persetujuan terkait Ketentuan Pinjaman Premi Otomatis</p>

    <ol class="ol-tight">
      <li>Apabila pembayaran Premi tidak diterima sampai dengan berakhirnya Masa Leluasa, dan</li>
      <li>Polis sudah memiliki Nilai Tunai,</li>
    </ol>

    <p class="para">Maka Penanggung akan memberlakukan Pinjaman Premi Otomatis untuk menjaga Polis tetap aktif dengan ketentuan sebagai berikut:</p>

    <ol class="ol-alpha">
      <li>Hanya berlaku dengan jumlah tunggakan premi ...</li>
      <!-- dst -->
    </ol>

    <div class="agree">
      <img src="{{ public_path('assets/images/check-approve.png') }}" alt="logo approve" class="agree-icon">
      <span class="agree-text"><strong>Setuju</strong></span>
    </div>

  </div>

  {{-- FOOTER PAGE 2 --}}
  <div class="footer footer-2">
    <img class="img-full" src="{{ public_path('assets/images/footer-image-page-2.png') }}" alt="Footer Page 2">
  </div>
</div>
