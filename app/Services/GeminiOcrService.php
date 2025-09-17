<?php

namespace App\Services;

use GuzzleHttp\Client;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class GeminiOcrService
{
  protected Client $http;
  protected string $apiKey;
  protected string $model;
  protected string $endpoint;

  public function __construct()
  {
    $this->apiKey = (string) config('services.gemini.api_key');
    $this->model = (string) config('services.gemini.model');
    $this->endpoint = rtrim((string) config('services.gemini.endpoint'), '/');
    $this->http = new Client([
      'timeout' => 60,
    ]);
  }

  /**
   * Kirim gambar KTP ke Gemini & ambil JSON hasil ekstraksi.
   *
   * @param string $base64Image data base64 (tanpa prefix), mime: image/jpeg|image/png|application/pdf
   * @param string $mime
   * @return array Decoded JSON dari model
   */
  public function extractKtp(string $base64Image, string $mime = 'image/jpeg'): array
  {
    $url = "{$this->endpoint}/{$this->model}:generateContent?key={$this->apiKey}";

    // Prompt instruksi ketat + schema
    $instruction = <<<PROMPT
Anda adalah engine OCR yang mengekstrak data dari KTP Indonesia.
Aturan penting:
- Baca hanya teks yang tercetak pada KTP (abaikan watermark / background).
- Kembalikan *hanya* JSON valid sesuai schema di bawah. Jangan menambahkan teks lain.
- Format tanggal ISO: YYYY-MM-DD.
- Nik harus 16 digit.
- RT/RW bisa muncul "RT/RW 001/002" atau "RT 001 RW 002".
- Jika nilai tidak terbaca, isi null (jangan string kosong).
- Golongan darah opsional (A/B/AB/O) atau null.

Schema yang WAJIB dikembalikan persis:
{
  "nik": string|null,
  "nama": string|null,
  "tempat_lahir": string|null,
  "tanggal_lahir": string|null,
  "jenis_kelamin": "LAKI-LAKI"|"PEREMPUAN"|null,
  "gol_darah": "A"|"B"|"AB"|"O"|null,
  "alamat": string|null,
  "rt": string|null,
  "rw": string|null,
  "kelurahan": string|null,
  "kecamatan": string|null,
  "agama": string|null,
  "status_perkawinan": string|null,
  "pekerjaan": string|null,
  "kewarganegaraan": string|null,
  "berlaku_hingga": string|null
}

Pastikan pemetaan label umum KTP Indonesia:
- "NIK" -> nik
- "Nama" -> nama
- "Tempat/Tgl Lahir" -> tempat_lahir & tanggal_lahir
- "Jenis Kelamin" -> jenis_kelamin
- "Gol. Darah" -> gol_darah
- "Alamat" -> alamat
- "RT/RW" -> rt & rw
- "Kel/Desa" / "Kelurahan" -> kelurahan
- "Kecamatan" -> kecamatan
- "Agama" -> agama
- "Status Perkawinan" -> status_perkawinan
- "Pekerjaan" -> pekerjaan
- "Kewarganegaraan" -> kewarganegaraan
- "Berlaku Hingga" -> berlaku_hingga (bisa "SEUMUR HIDUP" -> gunakan string "SEUMUR HIDUP")

Kembalikan hanya JSON yang valid.
PROMPT;

    $payload = [
      'contents' => [
        [
          'role' => 'user',
          'parts' => [
            ['text' => $instruction],
            [
              'inline_data' => [
                'mime_type' => $mime,
                'data' => $base64Image,
              ]
            ],
          ],
        ]
      ],
      'generationConfig' => [
        'temperature' => 0,
        'topP' => 0.1,
        'topK' => 1,
        'maxOutputTokens' => 2048,
        // Minta langsung JSON murni:
        'response_mime_type' => 'application/json',
      ],
      // Safety default (opsional)
    ];

    $res = $this->http->post($url, [
      'headers' => [
        'Content-Type' => 'application/json',
      ],
      'json' => $payload,
    ]);

    $json = json_decode((string) $res->getBody(), true);

    // Ambil teks JSON dari kandidat pertama
    $text = data_get($json, 'candidates.0.content.parts.0.text');

    if (!is_string($text) || trim($text) === '') {
      Log::warning('Gemini empty OCR response', ['raw' => $json]);
      return [];
    }

    // Response MIME JSON biasanya sudah JSON string
    // Namun tetap guard bila text mengandung backticks/formatting.
    $clean = trim($text);
    $clean = preg_replace('/^```json\s*|\s*```$/', '', $clean); // buang fence kalau ada

    $data = json_decode($clean, true);
    return is_array($data) ? $data : [];
  }

  /** Utility */
  public static function fixDigits(?string $s): ?string
  {
    if ($s === null)
      return null;
    // Normalisasi: ganti O->0, l->1, I->1, B->8, S->5 (hati-hati)
    $map = ['O' => '0', 'o' => '0', 'I' => '1', 'l' => '1', 'B' => '8', 'S' => '5'];
    $s2 = strtr($s, $map);
    // Ambil hanya digit
    $digits = preg_replace('/\D+/', '', $s2 ?? '');
    return $digits === '' ? null : $digits;
  }

  public static function fixNik(?string $nik): ?string
  {
    $d = self::fixDigits($nik);
    if ($d && strlen($d) === 16)
      return $d;
    return $d ?: null;
  }

  public static function parseRtRw(?string $rt, ?string $rw, ?string $alamatLine = null): array
  {
    $rtn = [$rt, $rw];
    if ((!$rt || !$rw) && $alamatLine) {
      // Coba cari pola "RT/RW 001/002" atau "RT 001 RW 002"
      if (preg_match('/RT\/?RW\s*([0-9OIl]{1,3})\s*\/\s*([0-9OIl]{1,3})/i', $alamatLine, $m)) {
        $rtn = [self::fixDigits($m[1]), self::fixDigits($m[2])];
      } elseif (preg_match('/RT\s*([0-9OIl]{1,3})\D+RW\s*([0-9OIl]{1,3})/i', $alamatLine, $m)) {
        $rtn = [self::fixDigits($m[1]), self::fixDigits($m[2])];
      }
    }
    return $rtn;
  }

  public static function normalizeTanggal(?string $s): ?string
  {
    if (!$s)
      return null;
    $s = trim($s);
    // handle "SEUMUR HIDUP"
    if (stripos($s, 'SEUMUR') !== false)
      return 'SEUMUR HIDUP';

    // Terima format umum: dd-mm-yyyy, dd/mm/yyyy, d mmm yyyy, etc.
    try {
      $dt = \Carbon\Carbon::parse($s);
      return $dt->format('Y-m-d');
    } catch (\Throwable $e) {
      return null;
    }
  }

  public static function upperOrNull(?string $s): ?string
  {
    $s = is_string($s) ? trim($s) : null;
    return $s === null || $s === '' ? null : mb_strtoupper($s);
  }

  public static function cleanText(?string $s): ?string
  {
    if ($s === null)
      return null;
    $s = trim(preg_replace('/\s+/', ' ', $s));
    return $s === '' ? null : $s;
  }
}
