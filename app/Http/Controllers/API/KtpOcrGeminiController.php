<?php

namespace App\Http\Controllers\API;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Services\GeminiOcrService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Exception;

class KtpOcrGeminiController extends Controller
{
    public function extract(Request $request)
    {
        // ✅ 1. Validasi upload file
        $v = Validator::make($request->all(), [
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:6144'], // 6MB
        ], [
            'file.required' => 'File KTP wajib diunggah.',
            'file.mimes' => 'Format harus JPG/PNG/PDF.',
            'file.max' => 'Ukuran maksimal 6MB.',
        ]);

        if ($v->fails()) {
            // Struktur sama dengan endpoint lain (health) -> pakai ResponseFormatter
            return ResponseFormatter::validationError(
                errors: $v->errors()->toArray(),
                message: 'Validation error'
            );
        }

        try {
            // ✅ 2. Ambil file & buat base64
            $file = $request->file('file');
            $mime = $file->getMimeType();

            $raw = file_get_contents($file->getRealPath());
            $b64 = base64_encode($raw);

            // ✅ 3. Panggil Gemini OCR
            $service = new GeminiOcrService();
            $rawData = $service->extractKtp($b64, $mime);

            if (empty($rawData)) {
                // 502 = upstream (Gemini) tidak balikin data
                return ResponseFormatter::customError(
                    errorCode: 'OCR_UPSTREAM_NO_DATA',
                    message: 'Gemini OCR tidak mengembalikan data.',
                    httpCode: 502,
                    data: null
                );
            }

            // ✅ 4. Normalisasi & pembersihan
            $nik = GeminiOcrService::fixNik(data_get($rawData, 'nik'));
            $nama = GeminiOcrService::cleanText(data_get($rawData, 'nama'));
            $tempatLahir = GeminiOcrService::cleanText(data_get($rawData, 'tempat_lahir'));
            $tanggalLahir = GeminiOcrService::normalizeTanggal(data_get($rawData, 'tanggal_lahir'));
            $jk = data_get($rawData, 'jenis_kelamin');
            $gol = data_get($rawData, 'gol_darah');
            $alamat = GeminiOcrService::cleanText(data_get($rawData, 'alamat'));
            $rt = GeminiOcrService::fixDigits(data_get($rawData, 'rt'));
            $rw = GeminiOcrService::fixDigits(data_get($rawData, 'rw'));

            [$rt, $rw] = GeminiOcrService::parseRtRw($rt, $rw, $alamat);

            $kelurahan = GeminiOcrService::upperOrNull(data_get($rawData, 'kelurahan'));
            $kecamatan = GeminiOcrService::upperOrNull(data_get($rawData, 'kecamatan'));
            $agama = GeminiOcrService::upperOrNull(data_get($rawData, 'agama'));
            $statusNikah = GeminiOcrService::upperOrNull(data_get($rawData, 'status_perkawinan'));
            $pekerjaan = GeminiOcrService::upperOrNull(data_get($rawData, 'pekerjaan'));
            $wn = GeminiOcrService::upperOrNull(data_get($rawData, 'kewarganegaraan'));
            $berlakuHingga = data_get($rawData, 'berlaku_hingga');

            $berlakuHingga = $berlakuHingga
                ? (stripos($berlakuHingga, 'SEUMUR') !== false
                    ? 'SEUMUR HIDUP'
                    : (GeminiOcrService::normalizeTanggal($berlakuHingga) ?? $berlakuHingga))
                : null;

            $normalized = [
                'nik' => $nik,
                'nama' => $nama,
                'tempat_lahir' => $tempatLahir,
                'tanggal_lahir' => $tanggalLahir,
                'jenis_kelamin' => $jk ? mb_strtoupper($jk) : null,
                'gol_darah' => $gol ? mb_strtoupper($gol) : null,
                'alamat' => $alamat,
                'rt' => $rt,
                'rw' => $rw,
                'kelurahan' => $kelurahan,
                'kecamatan' => $kecamatan,
                'agama' => $agama,
                'status_perkawinan' => $statusNikah,
                'pekerjaan' => $pekerjaan,
                'kewarganegaraan' => $wn,
                'berlaku_hingga' => $berlakuHingga,
                'raw_model' => $rawData, // opsional, bisa dihapus kalau sensitif
            ];

            // ✅ 5. Validasi hasil OCR KTP
            $ocrErrors = $this->buildKtpOcrValidationErrors($normalized);

            // Kalau semua field penting kosong / invalid → anggap KTP tidak sesuai / tidak terbaca
            if (!empty($ocrErrors)) {
                return ResponseFormatter::validationError(
                    errors: $ocrErrors,
                    message: 'Data KTP tidak sesuai / tidak terbaca dengan baik. Silakan upload foto KTP yang lebih jelas.'
                );
            }

            // ✅ 6. SUCCESS (format sama kayak health endpoint)
            return ResponseFormatter::success(
                data: $normalized,
                message: 'OCR KTP berhasil diproses dengan Gemini.'
            );

        } catch (\Throwable $e) {
            // 🔴 7. INTERNAL ERROR (mis: file_read, service error, dll)
            Log::error('KTP_OCR_EXTRACT_ERROR', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return ResponseFormatter::internalError(
                'Gagal memproses OCR KTP',
                ['exception' => $e->getMessage()]
            );
        }
    }

    /**
     * Build error list kalau hasil OCR KTP tidak sesuai / tidak valid.
     *
     * Return array dengan format:
     * [
     *   'nik' => ['NIK tidak terbaca atau tidak 16 digit.'],
     *   'nama' => ['Nama tidak terbaca.'],
     *   ...
     * ]
     */
    private function buildKtpOcrValidationErrors(array $data): array
    {
        $errors = [];

        // 🔎 1. Cek apakah hampir semua field kosong -> KTP tidak terbaca sama sekali
        $importantKeys = [
            'nik',
            'nama',
            'tempat_lahir',
            'tanggal_lahir',
            'alamat',
            'kelurahan',
            'kecamatan',
            'kewarganegaraan',
        ];

        $filledCount = 0;
        foreach ($importantKeys as $key) {
            if (!empty($data[$key])) {
                $filledCount++;
            }
        }

        if ($filledCount === 0) {
            $errors['ktp'][] = 'Data KTP tidak terbaca. Mohon upload foto KTP yang lebih jelas.';
            return $errors; // nggak usah cek detail lain
        }

        // 🔎 2. Validasi per field penting
        // NIK wajib 16 digit angka
        if (empty($data['nik']) || !preg_match('/^\d{16}$/', $data['nik'])) {
            $errors['nik'][] = 'NIK tidak terbaca atau tidak 16 digit.';
        }

        // Nama minimal 3 karakter
        if (empty($data['nama']) || mb_strlen($data['nama']) < 3) {
            $errors['nama'][] = 'Nama tidak terbaca dengan jelas.';
        }

        // Tempat lahir & tanggal lahir wajib ada
        if (empty($data['tempat_lahir'])) {
            $errors['tempat_lahir'][] = 'Tempat lahir tidak terbaca.';
        }

        if (empty($data['tanggal_lahir'])) {
            $errors['tanggal_lahir'][] = 'Tanggal lahir tidak terbaca / tidak bisa dinormalisasi.';
        }

        // Alamat minimal beberapa karakter
        if (empty($data['alamat']) || mb_strlen($data['alamat']) < 5) {
            $errors['alamat'][] = 'Alamat tidak terbaca dengan jelas.';
        }

        // RT/RW kalau ada, harus angka 1–3 digit
        if (!empty($data['rt']) && !preg_match('/^\d{1,3}$/', $data['rt'])) {
            $errors['rt'][] = 'RT tidak valid.';
        }

        if (!empty($data['rw']) && !preg_match('/^\d{1,3}$/', $data['rw'])) {
            $errors['rw'][] = 'RW tidak valid.';
        }

        // Kelurahan & Kecamatan sebaiknya ada
        if (empty($data['kelurahan'])) {
            $errors['kelurahan'][] = 'Kelurahan tidak terbaca.';
        }

        if (empty($data['kecamatan'])) {
            $errors['kecamatan'][] = 'Kecamatan tidak terbaca.';
        }

        // Kewarganegaraan kalau ada, idealnya WNI / WNA
        if (!empty($data['kewarganegaraan'])) {
            $wn = mb_strtoupper($data['kewarganegaraan']);
            if (!in_array($wn, ['WNI', 'WNA'])) {
                $errors['kewarganegaraan'][] = 'Kewarganegaraan tidak terbaca dengan benar (bukan WNI/WNA).';
            }
        }

        return $errors;
    }
}
