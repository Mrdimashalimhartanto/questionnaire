{{-- Upload KTP / OCR --}}
@php
    $ans = $answer;
    if (is_string($ans)) {
        $decoded = json_decode($ans, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) $ans = $decoded;
    }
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

<div class="box">
    <table>
        <tr><td style="width:38%;">NIK</td><td>: {{ $nik }}</td></tr>
        <tr><td>Nama</td><td>: {{ $nama }}</td></tr>
        <tr><td>Tempat / Tanggal Lahir</td><td>: {{ $tempat_lahir }}{{ $tanggal_lahir ? ', '.$tanggal_lahir : '' }}</td></tr>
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
</div>
