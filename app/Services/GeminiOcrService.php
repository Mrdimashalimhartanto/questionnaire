<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Carbon\Carbon;

class GeminiOcrService
{
  protected Client $http;
  protected string $apiKey;
  protected string $model;
  protected string $endpoint;

  public function __construct()
  {
    $this->apiKey = (string) config('services.gemini.api_key'); // pastikan di config/services.php
    $this->model = (string) config('services.gemini.model');
    $this->endpoint = rtrim((string) config('services.gemini.endpoint'), '/');
    $this->http = new Client([
      'timeout' => 120,
    ]);
  }

  /**
   * Kirim gambar KTP ke Gemini & ambil JSON hasil ekstraksi.
   *
   * @param string $base64Image data base64 (tanpa prefix), mime: image/jpeg|image/png|application/pdf
   * @param string $mime
   * @return array Decoded JSON dari model (atau [] jika gagal)
   */
  public function extractKtp(string $base64Image, string $mime = 'image/jpeg'): array
  {
    // validasi input cepat
    if (empty($this->apiKey)) {
      Log::error('Gemini API key not configured');
      return [];
    }

    if (empty($base64Image) || !is_string($base64Image)) {
      Log::warning('Gemini empty base64 input');
      return [];
    }

    $allowed = ['image/jpeg', 'image/png', 'application/pdf'];
    if (!in_array($mime, $allowed)) {
      Log::warning('Gemini unsupported mime', ['mime' => $mime]);
      return [];
    }

    $url = "{$this->endpoint}/{$this->model}:generateContent"; // jangan pakai ?key=...; pakai Bearer header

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
        'temperature' => 0.0,
        'topP' => 0.1,
        'topK' => 1,
        'maxOutputTokens' => 2048,
        // NOTE: jangan pakai response_mime_type di sini (beberapa endpoint reject)
      ],
    ];

    // request
    try {
      $res = $this->http->post($url, [
        'headers' => [
          'Content-Type' => 'application/json',
          'Authorization' => 'Bearer ' . $this->apiKey,
        ],
        'json' => $payload,
      ]);
    } catch (RequestException $e) {
      $respBody = $e->hasResponse() ? (string) $e->getResponse()->getBody() : null;
      Log::error('Gemini request failed', [
        'message' => $e->getMessage(),
        'response' => $respBody,
        'request_payload_sample' => [
          // jangan log entire base64 in production — hanya panjang & mime
          'mime' => $mime,
          'base64_length' => strlen($base64Image),
        ],
      ]);
      return [];
    } catch (\Throwable $e) {
      Log::error('Gemini unknown error', ['message' => $e->getMessage()]);
      return [];
    }

    // decode API JSON
    $json = json_decode((string) $res->getBody(), true);

    if (!is_array($json)) {
      Log::warning('Gemini non-json response', ['raw' => (string) $res->getBody()]);
      return [];
    }

    // ambil teks dari response - flexible
    $text = $this->extractGeneratedText($json);

    if (!is_string($text) || trim($text) === '') {
      Log::warning('Gemini empty OCR response', ['raw' => $json]);
      return [];
    }

    // bersihkan fences / backticks
    $clean = trim($text);
    $clean = preg_replace('/^```(?:json)?\s*/i', '', $clean);
    $clean = preg_replace('/\s*```$/i', '', $clean);

    // Jika API mengembalikan beberapa blok teks, cari substring JSON pertama
    $jsonString = $this->extractJsonStringFromText($clean);

    if ($jsonString === null) {
      // terakhir coba decode langsung
      $maybe = json_decode($clean, true);
      if (is_array($maybe)) {
        $parsed = $maybe;
      } else {
        Log::warning('Gemini cannot parse JSON from text', ['text_preview' => substr($clean, 0, 512)]);
        return [];
      }
    } else {
      $parsed = json_decode($jsonString, true);
      if (!is_array($parsed)) {
        Log::warning('Gemini json substring decode failed', ['substring_preview' => substr($jsonString, 0, 512)]);
        return [];
      }
    }

    // optional: post-processing normalize fields
    $parsed = $this->postProcessParsedKtp($parsed, $clean);

    return $parsed;
  }

  /**
   * Extract generated text from various possible response shapes.
   *
   * @param array $json
   * @return string|null
   */
  protected function extractGeneratedText(array $json): ?string
  {
    // 1) candidates.0.content (string or array)
    $v = data_get($json, 'candidates.0.content');
    if (is_string($v) && trim($v) !== '') {
      return $v;
    }

    // 2) candidates.0.content.parts.*.text
    $parts = data_get($json, 'candidates.0.content.parts');
    if (is_array($parts)) {
      // concat semua text parts
      $texts = [];
      foreach ($parts as $p) {
        if (isset($p['text']) && is_string($p['text']))
          $texts[] = $p['text'];
      }
      if (!empty($texts))
        return implode("\n", $texts);
    }

    // 3) output.text atau text
    if ($t = data_get($json, 'output.text')) {
      return is_array($t) ? implode("\n", $t) : (string) $t;
    }
    if ($t = data_get($json, 'text')) {
      return is_array($t) ? implode("\n", $t) : (string) $t;
    }

    // 4) choices[0].text (older formats)
    if ($t = data_get($json, 'choices.0.text')) {
      return $t;
    }

    // fallback: flatten json values and return first long string
    $flat = json_encode($json);
    return is_string($flat) ? $flat : null;
  }

  /**
   * Try extract JSON substring from a text block.
   *
   * @param string $text
   * @return string|null JSON substring or null
   */
  protected function extractJsonStringFromText(string $text): ?string
  {
    // cari blok yang dimulai { dan berakhir } terbesar
    $first = strpos($text, '{');
    $last = strrpos($text, '}');
    if ($first === false || $last === false || $last <= $first) {
      return null;
    }
    $candidate = substr($text, $first, $last - $first + 1);

    // cek valid JSON cepat
    json_decode($candidate);
    if (json_last_error() === JSON_ERROR_NONE) {
      return $candidate;
    }

    // jika tidak valid, coba cari JSON array [... ]
    $firstA = strpos($text, '[');
    $lastA = strrpos($text, ']');
    if ($firstA !== false && $lastA !== false && $lastA > $firstA) {
      $candidateA = substr($text, $firstA, $lastA - $firstA + 1);
      json_decode($candidateA);
      if (json_last_error() === JSON_ERROR_NONE) {
        return $candidateA;
      }
    }

    return null;
  }

  /**
   * Post-process parsed KTP: normalize tanggal, NIK, RT/RW, uppercase, etc.
   *
   * @param array $parsed
   * @param string|null $rawTextForRtRw
   * @return array
   */
  protected function postProcessParsedKtp(array $parsed, ?string $rawTextForRtRw = null): array
  {
    // ensure keys exist
    $fields = [
      'nik',
      'nama',
      'tempat_lahir',
      'tanggal_lahir',
      'jenis_kelamin',
      'gol_darah',
      'alamat',
      'rt',
      'rw',
      'kelurahan',
      'kecamatan',
      'agama',
      'status_perkawinan',
      'pekerjaan',
      'kewarganegaraan',
      'berlaku_hingga'
    ];
    $out = [];
    foreach ($fields as $f) {
      $out[$f] = array_key_exists($f, $parsed) ? $this->cleanText($parsed[$f]) : null;
    }

    // fix nik digits
    $out['nik'] = $this->fixNik($out['nik']);

    // parse RT/RW from alamat jika kosong
    if ((empty($out['rt']) || empty($out['rw'])) && $rawTextForRtRw) {
      [$r, $w] = $this->parseRtRw($out['rt'], $out['rw'], $rawTextForRtRw);
      $out['rt'] = $r ?: $out['rt'];
      $out['rw'] = $w ?: $out['rw'];
    } else {
      // normalisasi numeric strings
      $out['rt'] = $this->fixDigits($out['rt']);
      $out['rw'] = $this->fixDigits($out['rw']);
    }

    // tanggal normalisasi
    $out['tanggal_lahir'] = $this->normalizeTanggal($out['tanggal_lahir']);

    // uppercase certain fields
    $out['jenis_kelamin'] = $this->upperOrNull($out['jenis_kelamin']);
    $out['gol_darah'] = $this->upperOrNull($out['gol_darah']);

    // normalize berlaku_hingga (ex: "SEUMUR HIDUP")
    if ($out['berlaku_hingga']) {
      $bh = $out['berlaku_hingga'];
      if (stripos($bh, 'SEUMUR') !== false)
        $out['berlaku_hingga'] = 'SEUMUR HIDUP';
      else
        $out['berlaku_hingga'] = $this->normalizeTanggal($bh) ?: $bh;
    }

    return $out;
  }

  /** Utility functions (ke-keep dari kode lo, sedikit disesuaikan) */

  public static function fixDigits(?string $s): ?string
  {
    if ($s === null)
      return null;
    $map = ['O' => '0', 'o' => '0', 'I' => '1', 'l' => '1', 'B' => '8', 'S' => '5'];
    $s2 = strtr($s, $map);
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
    $rtn = [$rt ? self::fixDigits($rt) : null, $rw ? self::fixDigits($rw) : null];
    if ((!$rtn[0] || !$rtn[1]) && $alamatLine) {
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
    if (stripos($s, 'SEUMUR') !== false)
      return 'SEUMUR HIDUP';
    try {
      $dt = Carbon::parse($s);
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
