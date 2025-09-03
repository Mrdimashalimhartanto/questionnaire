<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use thiagoalessio\TesseractOCR\TesseractOCR;

// Intervention Image v3 (GD)
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;

class KtpOcrController extends Controller
{
    /** Batas waktu “aman” agar tidak kena 524 */
    private int $SOFT_TIME_LIMIT_SEC = 90;

    public function upload(Request $request)
    {
        // sanitizer lokal biar fungsi ini self-contained
        $utf8sanitize = function ($value) use (&$utf8sanitize) {
            if (is_array($value)) {
                foreach ($value as $k => $v)
                    $value[$k] = $utf8sanitize($v);
                return $value;
            }
            if (is_string($value)) {
                $v = @mb_convert_encoding($value, 'UTF-8', 'UTF-8');
                $v = @iconv('UTF-8', 'UTF-8//IGNORE', $v);
                $v = @preg_replace('/[^\P{C}\t\r\n]/u', '', $v); // buang kontrol non-printable
                return str_replace(["\r\n", "\r"], "\n", $v);
            }
            return $value;
        };

        $t0 = microtime(true);
        $fullPath = null;
        $processedPath = null;

        try {
            // --- 1) Validasi ---
            $request->validate([
                'ktp' => 'required|image|mimes:jpeg,jpg,png|max:4096', // 4MB
            ]);

            // Safety net di level PHP
            @ini_set('max_execution_time', (string) $this->SOFT_TIME_LIMIT_SEC);
            @set_time_limit($this->SOFT_TIME_LIMIT_SEC);

            $image = $request->file('ktp');

            // --- 2) Simpan sementara ---
            $folderPath = storage_path('app/ktp_temp');
            if (!is_dir($folderPath) && !mkdir($folderPath, 0775, true) && !is_dir($folderPath)) {
                throw new \RuntimeException("Gagal membuat folder sementara: {$folderPath}");
            }
            if (!is_writable($folderPath)) {
                throw new \RuntimeException("Folder sementara tidak writable: {$folderPath}");
            }

            $filename = (string) Str::uuid() . '.' . strtolower($image->getClientOriginalExtension() ?: 'jpg');
            $fullPath = $folderPath . DIRECTORY_SEPARATOR . $filename;
            $image->move($folderPath, $filename);
            if (!is_file($fullPath)) {
                throw new \RuntimeException("Gagal menyimpan file upload KTP.");
            }

            // --- 3) Pre-process cepat (tanpa loop pixel manual) ---
            $processedPath = $this->preprocessForOcrFast($fullPath);

            // --- 4) Resolve binary & env Tesseract ---
            $tesseractBin = $this->resolveTesseractBin();
            $tessdata = $this->resolveTessdataPrefix();
            if ($tessdata) {
                putenv("TESSDATA_PREFIX={$tessdata}");
            }
            // Pastikan PATH ada /usr/bin (hosting sering missing)
            putenv('PATH=/usr/bin:' . (getenv('PATH') ?: ''));

            // --- 5) OCR pass #1: umum (ind+eng) ---
            $ocr = (new TesseractOCR($processedPath))
                ->executable($tesseractBin)
                ->tessdataDir($tessdata ?: '')        // << penting
                ->lang('ind', 'eng')
                ->oem(1)
                ->psm(6)
                ->config('preserve_interword_spaces', '1')
                ->config('user_defined_dpi', '300');

            $rawText = $ocr->run();
            $rawText = $utf8sanitize($rawText);        // << sanitize sebelum proses lanjut
            $normText = $this->normalizeRawText($rawText);
            $parsed = $this->parseKtpText($normText);
            $parsed = $utf8sanitize($parsed);        // << sanitize hasil parse

            // --- 6) (Opsional) OCR pass #2 untuk NIK saja, jika masih belum valid ---
            $elapsed = microtime(true) - $t0;
            if (
                $elapsed < ($this->SOFT_TIME_LIMIT_SEC - 8) // masih ada budget waktu
                && (empty($parsed['nik']) || strlen(preg_replace('~\D~', '', (string) $parsed['nik'])) < 16)
            ) {
                $nikOnly = (new TesseractOCR($processedPath))
                    ->executable($tesseractBin)
                    ->tessdataDir($tessdata ?: '')
                    ->lang('eng')
                    ->oem(1)->psm(6)
                    ->config('tessedit_char_whitelist', '0123456789')
                    ->config('user_defined_dpi', '300')
                    ->run();

                $nikOnly = $utf8sanitize($nikOnly);    // << sanitize juga

                if (preg_match('~\b(\d{16,20})\b~', $nikOnly, $mm)) {
                    $n = preg_replace('~\D~', '', $mm[1]);
                    if (strlen($n) >= 16) {
                        $parsed['nik'] = substr($n, 0, 16);
                    }
                }
            }

            // --- 7) Kembalikan lebih awal kalau mendekati limit waktu ---
            $elapsed = microtime(true) - $t0;
            if ($elapsed >= $this->SOFT_TIME_LIMIT_SEC - 2) {
                Log::warning('[KTP OCR] Hampir menyentuh limit waktu, kirim respons cepat', ['elapsed' => $elapsed]);
            }

            return response()->json([
                'success' => true,
                'message' => 'OCR berhasil dijalankan.',
                'data' => $parsed,
                'normalized_text' => $normText,
                'raw_text' => $rawText,
                'elapsed' => round($elapsed, 3),
            ], 200, [], JSON_UNESCAPED_UNICODE);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors' => $e->errors(),
            ], 422, [], JSON_UNESCAPED_UNICODE);

        } catch (\Throwable $e) {
            $msg = $utf8sanitize($e->getMessage());    // << hindari Malformed UTF-8 saat error
            Log::error('[KTP OCR] ' . $msg, ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses KTP.',
                'error' => $msg,
            ], 500, [], JSON_UNESCAPED_UNICODE);

        } finally {
            // --- 8) Cleanup file sementara ---
            foreach ([$fullPath, $processedPath] as $p) {
                if ($p && is_file($p)) {
                    @unlink($p);
                }
            }
        }
    }


    /**
     * Preprocess cepat tanpa loop threshold per-pixel.
     * - Resize ke sisi terpanjang max 1800px
     * - Grayscale + sedikit contrast + sharpen
     * - Simpan PNG (lossless) untuk OCR stabil
     */
    private function preprocessForOcrFast(string $srcPath): string
    {
        $manager = new ImageManager(new GdDriver());
        $img = $manager->read($srcPath);

        // Batasi ukuran (kualitas bagus tapi tetap cepat)
        $maxSide = 1800;
        $w = $img->width();
        $h = $img->height();
        if (max($w, $h) > $maxSide) {
            $img->scale($maxSide / max($w, $h));
        }

        // Grayscale + tingkatkan kontras ringan + sharpen ringan
        $img->greyscale();
        $img->contrast(10);   // nilai kecil agar tidak “wash out”
        $img->brightness(5);  // mengangkat teks tipis
        $img->sharpen(8);     // jangan terlalu besar (noise)

        $procPath = preg_replace('/\.\w+$/', '', $srcPath) . '_proc.png';
        $img->save($procPath, 100, 'png');

        return $procPath;
    }

    private function resolveTesseractBin(): string
    {
        $currentPath = getenv('PATH') ?: '';
        if (strpos($currentPath, '/usr/bin') === false) {
            putenv('PATH=/usr/bin:' . $currentPath);
        }

        $envs = array_filter([
            env('TESSERACT_BIN'),
            getenv('TESSERACT_BIN'),
            $_SERVER['TESSERACT_BIN'] ?? null,
            env('TESSERACT_PATH'),
            getenv('TESSERACT_PATH'),
            $_SERVER['TESSERACT_PATH'] ?? null,
        ]);

        $candidates = array_merge($envs, [
            '/usr/bin/tesseract',
            '/usr/local/bin/tesseract',
            '/bin/tesseract',
        ]);

        foreach ($candidates as $bin) {
            if (is_string($bin) && is_file($bin) && is_executable($bin)) {
                return $bin;
            }
        }

        $which = @trim((string) shell_exec('which tesseract 2>/dev/null'));
        if ($which && is_file($which) && is_executable($which)) {
            return $which;
        }

        $path = getenv('PATH') ?: '';
        throw new \RuntimeException(
            "Binary 'tesseract' tidak ditemukan. Install atau set TESSERACT_BIN=/usr/bin/tesseract. PATH: {$path}"
        );
    }

    private function resolveTessdataPrefix(): ?string
    {
        $candidates = array_filter([
            env('TESSERACT_TESSDATA'),
            env('TESSDATA_PREFIX'),
            '/usr/share/tesseract-ocr/5/tessdata',
            '/usr/share/tesseract-ocr/4.00/tessdata',
            '/usr/share/tesseract-ocr/tessdata',
            '/usr/local/share/tessdata',
            '/usr/share/tessdata',
        ]);
        foreach ($candidates as $dir) {
            $dir = rtrim($dir ?? '', '/');
            if ($dir && is_dir($dir)) {
                if (is_file($dir . '/ind.traineddata') || is_file($dir . '/ind.traineddata.gz')) {
                    return $dir;
                }
                // fallback: tetap pakai meski file tidak terdeteksi (biar tidak putus di env tertentu)
                return $dir;
            }
        }
        return null;
    }

    private function normalizeRawText(string $t): string
    {
        $t = str_replace("\r", "\n", $t);
        $t = preg_replace('~[|¦]+~', ' ', $t);
        $t = preg_replace('~\h{2,}~', ' ', $t);
        $t = preg_replace('~(\s*\n){2,}~', "\n", $t);
        $t = preg_replace('~\s+([,:;/])~', '$1 ', $t);
        return trim($t);
    }

    private function utf8sanitize($value)
    {
        if (is_array($value)) {
            foreach ($value as $k => $v)
                $value[$k] = $this->utf8sanitize($v);
            return $value;
        }
        if (is_string($value)) {
            // drop/convert karakter invalid
            $v = @mb_convert_encoding($value, 'UTF-8', 'UTF-8');
            $v = @iconv('UTF-8', 'UTF-8//IGNORE', $v);
            // hapus karakter kontrol non printable (kecuali \t\r\n)
            $v = @preg_replace('/[^\P{C}\t\r\n]/u', '', $v);
            return str_replace(["\r\n", "\r"], "\n", $v);
        }
        return $value;
    }

    // ======================= Parsing =======================
    private function parseKtpText(string $text): array
    {
        // Upper + perbaiki salah OCR huruf/angka dulu
        $full = strtoupper($text);
        $fullF = $this->fixOcrText($full);

        // Normalisasi per-baris
        $lines = array_values(array_filter(array_map(function ($l) {
            $l = strtoupper(trim($l));
            $l = preg_replace('~\s*[:\-–]\s*~', ' : ', $l);   // seragamkan pemisah
            $l = preg_replace('~\s+~', ' ', $l);
            return $l;
        }, explode("\n", $fullF))));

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

        $get = fn($i, $n = 0) => $lines[$i + $n] ?? '';

        foreach ($lines as $i => $line) {
            // ===== NIK =====
            if (!$data['nik']) {
                if (
                    preg_match('~\bNIK\b.*?:\s*([0-9IOBLS ]{14,})~', $line, $m)
                    || preg_match('~\b([0-9IOBLS ]{16,})\b~', $line, $m)
                ) {
                    $nik = preg_replace('~\D~', '', $this->fixOcrDigits($m[1]));
                    if (strlen($nik) >= 16)
                        $data['nik'] = substr($nik, 0, 16);
                }
            }

            // ===== Nama =====
            if (!$data['nama'] && preg_match('~\bNAMA\b\s*:\s*(.+)$~', $line, $m)) {
                $data['nama'] = $this->cleanText($m[1]);
            }

            // ===== Tempat/Tgl Lahir =====
            if (!$data['tempat_lahir'] || !$data['tanggal_lahir']) {
                if (preg_match('~\b(TEMPAT/TGL LAHIR|TEMPAT TGL LAHIR|TPT/TGL LAHIR)\b\s*:\s*([A-Z .]+?),\s*([0-9]{2}[-/.][0-9]{2}[-/.][0-9]{4})~', $line, $m)) {
                    $data['tempat_lahir'] = $this->cleanText($m[2]);
                    $data['tanggal_lahir'] = $this->normalizeDate($this->fixOcrDigits($m[3]));
                } elseif (preg_match('~\b(TEMPAT/TGL LAHIR|TEMPAT TGL LAHIR|TPT/TGL LAHIR)\b\s*:\s*$~', $line)) {
                    if (preg_match('~^([A-Z .]+?),\s*([0-9]{2}[-/.][0-9]{2}[-/.][0-9]{4})$~', $get($i, 1), $m2)) {
                        $data['tempat_lahir'] = $this->cleanText($m2[1]);
                        $data['tanggal_lahir'] = $this->normalizeDate($this->fixOcrDigits($m2[2]));
                    }
                }
            }

            // ===== Jenis Kelamin & Gol. Darah (satu baris atau terpisah) =====
            if (!$data['jenis_kelamin'] || !$data['golongan_darah']) {
                if (preg_match('~JENIS KELAMIN\s*:\s*(LAKI[\-\s]*LAKI|PEREMPUAN).*?GOL\.?\s*DARAH\s*:\s*([ABO]{1,2})~', $line, $m)) {
                    $data['jenis_kelamin'] = (str_contains($m[1], 'PEREMPUAN') ? 'PEREMPUAN' : 'LAKI-LAKI');
                    $g = strtoupper($m[2]);
                    if ($g === 'BA')
                        $g = 'AB';
                    $data['golongan_darah'] = $g;
                }
                if (!$data['jenis_kelamin'] && preg_match('~JENIS KELAMIN\s*:\s*(LAKI[\-\s]*LAKI|PEREMPUAN|\bL\b|\bP\b)~', $line, $m)) {
                    $v = strtoupper(trim($m[1]));
                    $data['jenis_kelamin'] = in_array($v, ['L', 'LAKI LAKI', 'LAKI-LAKI'], true) ? 'LAKI-LAKI' : 'PEREMPUAN';
                }
                if (!$data['golongan_darah'] && preg_match('~GOL\.?\s*DARAH\s*:\s*([ABO]{1,2})~', $line, $m)) {
                    $g = strtoupper($m[1]);
                    if ($g === 'BA')
                        $g = 'AB';
                    $data['golongan_darah'] = $g;
                }
            }

            // ===== Alamat (multi-baris) =====
            if (!$data['alamat'] && preg_match('~^ALAMAT\s*:\s*(.*)$~', $line, $m)) {
                $alamat = $m[1];
                $k = $i + 1;
                while (isset($lines[$k]) && !preg_match('~^(RT/RW|RT|KEL/|KELURAHAN|DESA|KEC|KECAMATAN|AGAMA|STATUS|PEKERJA|KEWARGANEGARAAN|BERLAKU)~', $lines[$k])) {
                    $alamat .= ' ' . $lines[$k];
                    $k++;
                }
                $data['alamat'] = $this->cleanText($alamat);
            }

            // ===== RT/RW =====
            if (
                (!$data['rt'] || !$data['rw'])
                && preg_match('~RT\s*/\s*RW\s*:\s*([0-9OIB]{1,3})\s*/\s*([0-9OIB]{1,3})~', $line, $m)
            ) {
                $data['rt'] = str_pad($this->fixOcrDigits($m[1]), 3, '0', STR_PAD_LEFT);
                $data['rw'] = str_pad($this->fixOcrDigits($m[2]), 3, '0', STR_PAD_LEFT);
            }

            // ===== Kel/Desa a =====
            if (!$data['kelurahan_desa'] && preg_match('~\b(KEL/ ?DESA|KELURAHAN|DESA)\b\s*:\s*([A-Z0-9 .\'\-]+)~', $line, $m)) {
                $data['kelurahan_desa'] = $this->cleanText($m[2]);
            }

            // ===== Kecamatan =====
            if (!$data['kecamatan'] && preg_match('~\b(KEC\.?|KECAMATAN)\b\s*:\s*([A-Z0-9 .\'\-]+)~', $line, $m)) {
                $data['kecamatan'] = $this->cleanText($m[2]);
            }

            // ===== Agama =====
            if (!$data['agama'] && preg_match('~\bAGAMA\b\s*:\s*([A-Z ]+)~', $line, $m)) {
                $data['agama'] = $this->cleanText($m[1]);
            }

            // ===== Status Perkawinan =====
            if (!$data['status_perkawinan'] && preg_match('~\bSTATUS PERKAWINAN\b\s*:\s*([A-Z ]+)~', $line, $m)) {
                $val = $this->cleanText($m[1]);
                foreach (['BELUM KAWIN', 'KAWIN', 'CERAI HIDUP', 'CERAI MATI'] as $s) {
                    if (str_contains($val, $s)) {
                        $data['status_perkawinan'] = $s;
                        break;
                    }
                }
                if (!$data['status_perkawinan'])
                    $data['status_perkawinan'] = $val;
            }

            // ===== Pekerjaan (robust 2-baris + toleransi OCR) =====
            if (!$data['pekerjaan']) {
                $cur = $this->fixOcrText($line);
                $next = $this->fixOcrText($get($i, 1));
                $window = preg_replace('~\s+~', ' ', trim($cur . ' ' . $next));

                if (
                    preg_match('~
                P \s* E \s* K \s* E \s* R \s* J \s* [A4] \s* (?:N|H)?   # PEKERJA[N/H]
                [^:\n]* : \s*
                ([A-Z0-9/ .\-]{3,})
            ~x', $window, $m)
                ) {
                    $val = $this->cleanText($m[1]);
                    // potong jika setelah nilai ada label lain
                    $val = preg_split('~(?=\s+(KEWARGANEGARAAN|AGAMA|STATUS(?:\s+PERKAWINAN)?|BERLAKU|ALAMAT|KEL/|KELURAHAN|KEC|RT|RW)\b)~', $val)[0] ?? $val;
                    $val = preg_replace('~\b(?!TKI|TNI|PNS)[A-Z]{1,2}\b~', '', $val);
                    $val = preg_replace('~\s{2,}~', ' ', trim($val));
                    $val = trim($val, '.- ');
                    if ($val !== '')
                        $data['pekerjaan'] = $this->sanitizeJob($this->matchDukcapilJob($val));
                }
            }

            // ===== update regex Kewarganegaraan =====
            if (!$data['kewarganegaraan']) {
                if (preg_match('~\bKEWARGANEGARAAN\b[^:\n]*:\s*(?:[0-9OIB .\-]+)?\s*([A-Z]{2,3})\b~', $line, $m)) {
                    $val = strtoupper($m[1]);
                    $val = strtr($val, ['R' => 'W', 'V' => 'W', 'M' => 'W', 'WN1' => 'WNI']);
                    if (str_contains($val, 'WNI'))
                        $data['kewarganegaraan'] = 'WNI';
                    elseif (str_contains($val, 'WNA'))
                        $data['kewarganegaraan'] = 'WNA';
                }
            }

            // ===== Berlaku Hingga =====
            if (
                !$data['berlaku_hingga']
                && preg_match('~\bBERLAKU HINGGA\b\s*:\s*(SEUMUR HIDUP|[0-9]{2}[-/.][0-9]{2}[-/.][0-9]{4})~', $line, $m)
            ) {
                $val = strtoupper($m[1]);
                $data['berlaku_hingga'] = ($val === 'SEUMUR HIDUP') ? 'SEUMUR HIDUP' : $this->normalizeDate($this->fixOcrDigits($val));
            }
        }

        // ===== Fallbacks dari full text =====
        if (!$data['nik'] && preg_match('~\b([0-9IOBLS ]{16,})\b~', $fullF, $m)) {
            $nik = preg_replace('~\D~', '', $this->fixOcrDigits($m[1]));
            if (strlen($nik) >= 16)
                $data['nik'] = substr($nik, 0, 16);
        }

        if (!$data['pekerjaan']) {
            if (preg_match('~\b(PEKERJAAN|PEKERJA)\b[^:\n]*:\s*([A-Z0-9/ .\-]+?)\s*(?=(KEWARGANEGARAAN|AGAMA|STATUS(?:\s+PERKAWINAN)?|BERLAKU|ALAMAT|KEL/|KELURAHAN|KEC|RT|RW)\b|$)~', $fullF, $m)) {
                $val = $this->cleanText($m[2]);
                $val = preg_replace('~\b(?!TKI|TNI|PNS)[A-Z]{1,2}\b~', '', $val);
                $val = preg_replace('~\s{2,}~', ' ', trim($val));
                $val = trim($val, '.- ');
                if ($val !== '')
                    $data['pekerjaan'] = $this->sanitizeJob($this->matchDukcapilJob($val));
            }
        }

        if (!$data['kewarganegaraan']) {
            if (preg_match('~\bKEWARGANEGARAAN\b.*?:\s*([A-Z]{2,3})\b~', $fullF, $m)) {
                $v = strtr(strtoupper($m[1]), ['R' => 'W', 'V' => 'W', 'M' => 'W', 'WN1' => 'WNI']);
                $data['kewarganegaraan'] = str_contains($v, 'WNA') ? 'WNA' : (str_contains($v, 'WNI') ? 'WNI' : null);
            } elseif (preg_match('~\bWNI\b~', $fullF)) {
                $data['kewarganegaraan'] = 'WNI';
            }
        }

        if (!$data['golongan_darah'])
            $data['golongan_darah'] = '-';

        return $data;
    }


    private function sanitizeJob(?string $value): ?string
    {
        if (!$value) {
            return null;
        }
        $value = preg_replace('~\b(JAKARTA|AKARTA|DKI|TIMUR|BARAT|UTARA|SELATAN|PUSAT|PROVINSI|PROPINSI|KOTA|KABUPATEN|KAB\.)\b~', '', $value);
        $value = preg_replace('~\s{2,}~', ' ', trim($value));
        return $value ?: null;
    }

    private function cleanText($text)
    {
        $text = strtoupper($text);
        $text = str_replace([':', '-', '_', '<', '>', '*', '|'], '', $text);
        $text = preg_replace('~[^A-Z0-9/\.,: \-]~', '', $text);
        $text = preg_replace('~\s+~', ' ', $text);
        return trim($text);
    }

    private function normalizeDate($date)
    {
        $date = strtoupper(trim($date));

        // Buang noise kata-kata non-tanggal yg sering nyelip
        $date = preg_replace('~\b(HAL|PAN|OS|AN|NA|HN|NCE|CE)\b~', '', $date);

        // Samakan separator
        $date = str_replace(['.', '/', ','], '-', $date);

        // Ambil hanya digit dan dash, buang karakter lain
        $date = preg_replace('~[^0-9\-]~', '', $date);

        // Format dd-mm-yyyy → yyyy-mm-dd
        if (preg_match('~^(\d{2})-(\d{2})-(\d{4})$~', $date, $m)) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        // Kalau tidak match, return string asli yg sudah dibersihkan
        return trim($date);
    }


    private function fixOcrDigits($text)
    {
        return strtr($text, [
            'O' => '0',
            'D' => '0',
            'Q' => '0',
            'I' => '1',
            'L' => '1',
            '|' => '1',
            'Z' => '2',
            'S' => '5',
            'B' => '8',
        ]);
    }

    private function fixOcrText($text)
    {
        return strtr($text, [
            '0' => 'O',
            '1' => 'I',
            '3' => 'E',
            '4' => 'A', // PEKERJ4AN -> PEKERJAAN, GOL DARAH 4 -> A
            '5' => 'S',
            '6' => 'G',
            '7' => 'T',
            '8' => 'B',
        ]);
    }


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
        $value = preg_replace('~[^A-Z/\s]~', '', $value);

        $best = null;
        $hi = 0.0;
        foreach ($jobs as $job) {
            similar_text($value, $job, $pct);
            if ($pct > $hi) {
                $hi = $pct;
                $best = $job;
            }
            if ($pct >= 90) {
                return $job;
            }
        }
        return $hi >= 70 ? $best : $value;
    }
}
