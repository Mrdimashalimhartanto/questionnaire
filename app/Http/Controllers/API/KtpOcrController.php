<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use thiagoalessio\TesseractOCR\TesseractOCR;
use Illuminate\Validation\ValidationException;

class KtpOcrController extends Controller
{
    public function upload(Request $request)
    {
        try {
            // ✅ Validasi file KTP
            $request->validate([
                'ktp' => 'required|image|mimes:jpeg,jpg,png|max:2048',
            ]);

            $image = $request->file('ktp');

            // ✅ Buat direktori sementara jika belum ada
            $folderPath = storage_path('app/ktp_temp');
            if (!is_dir($folderPath)) {
                mkdir($folderPath, 0775, true);
            }

            // ✅ Simpan file dengan nama unik
            $filename = Str::uuid() . '.' . $image->getClientOriginalExtension();
            $fullPath = $folderPath . '/' . $filename;

            $image->move($folderPath, $filename);

            if (!file_exists($fullPath)) {
                throw new \Exception("Gagal menyimpan file KTP.");
            }

            // ✅ Jalankan OCR
            $ocr = new TesseractOCR($fullPath);
            $text = $ocr->run();

            // ✅ Parsing hasil OCR ke data KTP
            $parsedData = $this->parseKtpText($text);

            // ✅ Hapus file sementara
            if (file_exists($fullPath)) {
                unlink($fullPath);
            }

            return response()->json([
                'success' => true,
                'message' => 'OCR berhasil dijalankan.',
                'data' => $parsedData,
                'raw_text' => $text,
            ]);
        }

        // ❌ Validasi error
        catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors' => $e->errors(),
            ], 422);
        }

        // ❌ Error umum
        catch (\Exception $e) {
            Log::error('OCR ERROR: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses KTP.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    private function parseKtpText($text)
    {
        $lines = explode("\n", strtoupper($text));
        $lines = array_values(array_filter(array_map('trim', $lines)));

        $data = [
            'nik' => null,
            'nama' => null,
            'tempat_lahir' => null,
            'tanggal_lahir' => null,
            'jenis_kelamin' => null,
            'golongan_darah' => null,
            'alamat' => null,
            'rt' => null,
            'rw' => null,
            'kelurahan_desa' => null,
            'kecamatan' => null,
            'agama' => null,
            'status_perkawinan' => null,
            'pekerjaan' => null,
            'kewarganegaraan' => null,
            'berlaku_hingga' => null,
        ];

        $last_key = null;

        foreach ($lines as $i => $line) {
            // NIK
            if (!$data['nik'] && preg_match('/NIK[^0-9A-Z]*[:\-]?\s*([0-9IOBL]{12,20})/', $line, $m)) {
                $nik = $this->fixOcrDigits($m[1]);
                $nik = preg_replace('/\D/', '', $nik);
                if (strlen($nik) === 16)
                    $data['nik'] = $nik;
            }

            // Nama
            if (!$data['nama'] && preg_match('/NAMA[^A-Z0-9]*[:\-]?\s*(.+)/', $line, $m)) {
                $data['nama'] = $this->fixOcrText($this->cleanText($m[1]));
            }

            // Tempat & Tanggal Lahir
            if (
                (!$data['tempat_lahir'] || !$data['tanggal_lahir']) &&
                preg_match('/LAHIR[^:]*[:\-]?\s*([A-Z\s]+),\s*(\d{2}[-\/.]\d{2}[-\/.]\d{4})/', $line, $m)
            ) {
                $data['tempat_lahir'] = $this->fixOcrText($this->cleanText($m[1]));
                $data['tanggal_lahir'] = $this->normalizeDate($this->fixOcrDigits($m[2]));
            }

            // Jenis Kelamin & Golongan Darah
            if (str_contains($line, 'KELAMIN')) {
                if (preg_match('/(LAKI-LAKI|PEREMPUAN)/', $line, $m)) {
                    $data['jenis_kelamin'] = $m[1];
                }
                if (preg_match('/GOL[^A-Z0-9]*[.:]?\s*([ABO]{1,2})/', $line, $m)) {
                    $data['golongan_darah'] = strtoupper($m[1]);
                } else {
                    $data['golongan_darah'] = '-';
                }
            }

            // Alamat
            if (!$data['alamat'] && str_contains($line, 'ALAMAT')) {
                $alamat = trim(preg_replace('/ALAMAT[^A-Z0-9]*[:\-]?\s*/', '', $line));
                for ($j = 1; $j <= 2; $j++) {
                    if (isset($lines[$i + $j]) && !preg_match('/^(RT|RW|KEL|DESA|KECAMATAN|AGAMA)/', $lines[$i + $j])) {
                        $alamat .= ' ' . trim($lines[$i + $j]);
                    }
                }
                $data['alamat'] = $this->fixOcrText($this->cleanText($alamat));
            }

            // RT / RW
            if ((!$data['rt'] || !$data['rw']) && preg_match('/RT[^0-9]*[:\-]?\s*([0-9OIB]{1,3})\s*\/\s*([0-9OIB]{1,3})/', $line, $m)) {
                $data['rt'] = str_pad($this->fixOcrDigits($m[1]), 3, '0', STR_PAD_LEFT);
                $data['rw'] = str_pad($this->fixOcrDigits($m[2]), 3, '0', STR_PAD_LEFT);
            }

            // Kelurahan / Desa
            if (!$data['kelurahan_desa'] && preg_match('/(?:KEL|DESA)[^:]*[:\-]?\s*([A-Z\s]+)/', $line, $m)) {
                $data['kelurahan_desa'] = $this->fixOcrText($this->cleanText($m[1]));
            }

            // Kecamatan
            if (!$data['kecamatan'] && str_contains($line, 'KECAMATAN')) {
                $cleaned = $this->fixOcrText($this->cleanText($line));
                $data['kecamatan'] = trim(str_replace('KECAMATAN', '', $cleaned));
            }

            // Agama
            if (!$data['agama'] && str_contains($line, 'AGAMA')) {
                $data['agama'] = $this->fixOcrText($this->cleanText(str_replace('AGAMA', '', $line)));
            }

            // Status Perkawinan
            if (!$data['status_perkawinan'] && str_contains($line, 'PERKAWINAN')) {
                $cleaned = $this->fixOcrText($this->cleanText(str_replace(['STATUS PERKAWINAN', 'PERKAWINAN'], '', $line)));
                $statusList = ['BELUM KAWIN', 'KAWIN', 'CERAI HIDUP', 'CERAI MATI'];
                foreach ($statusList as $status) {
                    if (str_contains($cleaned, $status)) {
                        $data['status_perkawinan'] = $status;
                        break;
                    }
                }
                $last_key = 'status_perkawinan';
            }

            // Pekerjaan
            if (!$data['pekerjaan']) {
                // Deteksi eksplisit jika ada keyword PEKERJAAN
                if (preg_match('/PEKERJAAN[^A-Z0-9]*[:\-]?\s*(.+)/i', $line, $m)) {
                    $value = $this->fixOcrText($this->cleanText($m[1]));
                    $data['pekerjaan'] = $this->matchDukcapilJob($value);
                    $last_key = 'pekerjaan';
                }

                // Fallback: setelah status_perkawinan
                if ($last_key === 'status_perkawinan') {
                    // Cari maksimal 3 baris berikutnya
                    for ($j = 1; $j <= 3; $j++) {
                        if (isset($lines[$i + $j])) {
                            $nextLine = $this->fixOcrText($this->cleanText($lines[$i + $j]));

                            // Filter agar tidak menangkap baris yang salah
                            if (
                                !str_contains($nextLine, ':') &&
                                !str_contains($nextLine, 'NAMA') &&
                                !str_contains($nextLine, 'NIK') &&
                                !preg_match('/\b(KAWIN|CERAI|BELUM)\b/', $nextLine) &&
                                strlen($nextLine) <= 25 &&
                                preg_match('/^[A-Z\s\/]+$/', $nextLine)
                            ) {
                                $data['pekerjaan'] = $this->matchDukcapilJob($nextLine);
                                $last_key = 'pekerjaan';
                                break;
                            }
                        }
                    }
                }

                // Fallback lain: sebelum Kewarganegaraan
                if (!$data['pekerjaan'] && str_contains($line, 'KEWARGANEGARAAN')) {
                    $prevLine = $lines[$i - 1] ?? null;
                    if ($prevLine) {
                        $prevClean = $this->fixOcrText($this->cleanText($prevLine));
                        if (
                            !str_contains($prevClean, ':') &&
                            !str_contains($prevClean, 'NAMA') &&
                            !str_contains($prevClean, 'NIK') &&
                            strlen($prevClean) <= 25 &&
                            preg_match('/^[A-Z\s\/]+$/', $prevClean)
                        ) {
                            $data['pekerjaan'] = $this->matchDukcapilJob($prevClean);
                            $last_key = 'pekerjaan';
                        }
                    }
                }

                // Last fallback: jika hasil match mengandung 'NAMA' atau 'SULISTYONO' buang
                if (
                    $data['pekerjaan'] &&
                    (
                        str_contains($data['pekerjaan'], 'NAMA') ||
                        str_contains($data['pekerjaan'], 'SULISTYONO') ||
                        str_contains($data['pekerjaan'], 'SS KEDAI')
                    )
                ) {
                    $data['pekerjaan'] = null;
                }
            }



            // Kewarganegaraan
            if (!$data['kewarganegaraan'] && str_contains($line, 'KEWARGANEGARAAN')) {
                $value = $this->fixOcrText(trim(str_replace(['KEWARGANEGARAAN', ':'], '', $line)));
                $data['kewarganegaraan'] = explode(' ', $value)[0];
            }

            // Berlaku Hingga
            if (!$data['berlaku_hingga'] && str_contains($line, 'BERLAKU')) {
                $value = strtoupper(trim(preg_replace('/BERLAKU HINGGA\s*[:=\-]+/i', '', $line)));
                $data['berlaku_hingga'] = $this->fixOcrText(explode('.', $value)[0]);
            }
        }

        // Fallback pencarian NIK
        if (!$data['nik']) {
            foreach ($lines as $line) {
                if (preg_match('/\d{16}/', $line, $m)) {
                    $data['nik'] = $m[0];
                    break;
                }
            }
        }

        return $data;
    }



    private function cleanText($text)
    {
        $text = strtoupper($text);
        $text = str_replace([':', '-', '_', '<', '>', '*', '|'], '', $text);
        $text = preg_replace('/[^A-Z0-9\/\.,: -]/', '', $text);
        $text = preg_replace('/\s+/', ' ', $text);
        return trim($text);
    }

    private function normalizeDate($date)
    {
        $date = trim(str_replace(['.', '/', ','], '-', $date));
        if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $date, $m)) {
            return "$m[3]-$m[2]-$m[1]";
        }
        return $date;
    }

    private function fixOcrDigits($text)
    {
        return strtr($text, [
            'O' => '0',
            'D' => '0',
            'Q' => '0',
            'I' => '1',
            'L' => '1',
            'Z' => '2',
            'S' => '5',
            'B' => '8',
            '|' => '1',
        ]);
    }

    // untuk teks seperti nama jenis_kelamin agama
    private function fixOcrText($text)
    {
        return strtr($text, [
            '0' => 'O',
            '1' => 'I',
            '5' => 'S',
            '8' => 'B',
        ]);
    }

    // // List pekerjaan berdasarkan dukcapil
    private function matchDukcapilJob($value)
    {
        $jobs = [
            'BELUM/TIDAK BEKERJA',
            'MENGURUS RUMAH TANGGA',
            'PELAJAR/MAHASISWA',
            'PENSIUNAN',
            'PEGAWAI NEGERI SIPIL (PNS)',
            'TENTARA NASIONAL INDONESIA (TNI)',
            'KEPOLISIAN RI (POLRI)',
            'PERDAGANGAN',
            'PETANI/PEKEBUN',
            'PETERNAK',
            'NELAYAN/PERIKANAN',
            'INDUSTRI',
            'KONSTRUKSI',
            'TRANSPORTASI',
            'KARYAWAN SWASTA',
            'KARYAWAN BUMN',
            'KARYAWAN BUMD',
            'KARYAWAN HONORER',
            'BURUH HARIAN LEPAS',
            'BURUH TANI/PERKEBUNAN',
            'BURUH NELAYAN/PERIKANAN',
            'BURUH PETERNAKAN',
            'PEMBANTU RUMAH TANGGA',
            'TUKANG CUKUR',
            'TUKANG LISTRIK',
            'TUKANG BATU',
            'TUKANG KAYU',
            'TUKANG SOL SEPATU',
            'TUKANG LAS/PANDAI BESI',
            'TUKANG JAHIT',
            'TUKANG GIGI',
            'PENATA RIAS',
            'PENATA BUSANA',
            'PENATA RAMBUT',
            'MEKANIK',
            'SENIMAN',
            'PENDETA',
            'PASTOR',
            'WARTAWAN',
            'USTADZ/MUBALIGH',
            'JURU MASAK',
            'PROMOTOR ACARA',
            'ANGGOTA DPR-RI',
            'ANGGOTA DPD',
            'ANGGOTA BPK',
            'PRESIDEN',
            'WAKIL PRESIDEN',
            'ANGGOTA MAHKAMAH KONSTITUSI',
            'ANGGOTA KABINET/KEMENTERIAN',
            'DOKTER',
            'BIDAN',
            'PERAWAT',
            'APOTEKER',
            'PSIKIATER/PSIKOLOG',
            'PENYIAR TELEVISI',
            'PENYIAR RADIO',
            'PELAUT',
            'PILOT',
            'PENGACARA',
            'NOTARIS',
            'ARSITEK',
            'AKUNTAN',
            'KONSULTAN',
            'DOSEN',
            'GURU',
            'SOPIR',
            'PEDAGANG',
            'PENGUSAHA',
            'WIRASWASTA',
            'LAINNYA'
        ];

        $value = strtoupper(trim($value));
        $value = preg_replace('/[^A-Z\/\s]/', '', $value); // Hanya huruf besar, slash dan spasi

        $bestMatch = null;
        $highestScore = 0;

        foreach ($jobs as $job) {
            similar_text($value, $job, $percent);
            if ($percent > $highestScore) {
                $highestScore = $percent;
                $bestMatch = $job;
            }

            // Kalau sudah sangat mirip, langsung return
            if ($percent >= 90) {
                return $job;
            }
        }

        return $highestScore >= 70 ? $bestMatch : $value;
    }

}
