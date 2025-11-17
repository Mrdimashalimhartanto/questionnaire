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
        // ✅ 1. Validasi upload
        $v = Validator::make($request->all(), [
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:6144'], // 6MB
        ], [
            'file.required' => 'File KTP wajib diunggah.',
            'file.mimes' => 'Format harus JPG/PNG/PDF.',
            'file.max' => 'Ukuran maksimal 6MB.',
        ]);

        if ($v->fails()) {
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

            // ✅ 5. SUCCESS (format sama kayak health endpoint)
            return ResponseFormatter::success(
                data: $normalized,
                message: 'OCR KTP berhasil diproses dengan Gemini.'
            );

        } catch (Exception $e) {
            // 🔴 6. INTERNAL ERROR (mis: file_read, service error, dll)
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
}
