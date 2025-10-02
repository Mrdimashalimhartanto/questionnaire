<?php

namespace App\Services\Whatsapp;

use App\Helpers\PhoneHelper;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsappClient
{
  protected string $baseUrl;
  protected ?string $instanceId;
  protected ?string $token;
  protected int $timeout;
  protected int $retries;
  protected int $retryDelay;

  public function __construct()
  {
    // Ambil dari .env / config
    $this->baseUrl = env('ULTRAMSG_BASE_URL', 'https://api.ultramsg.com');
    $this->instanceId = env('ULTRAMSG_INSTANCE_ID');
    $this->token = env('ULTRAMSG_TOKEN');
    $this->timeout = (int) config('services.ultramsg.timeout', 8);
    $this->retries = (int) config('services.ultramsg.retries', 1); // jumlah retry tambahan
    $this->retryDelay = (int) config('services.ultramsg.retry_delay', 1);
    // NOTE: tidak melempar exception di constructor supaya app(...) aman
  }

  /**
   * Kirim pesan teks ke nomor WhatsApp
   *
   * @param string $to      Nomor WA tujuan (bebas: 0812..., +6281..., 6281...)
   * @param string $message Pesan teks
   * @return array
   *   - ok: bool
   *   - status: http status code or null
   *   - response: parsed json (if any)
   *   - body: raw body (if any)
   *   - error: error message (if any)
   */
  public function sendMessage(string $to, string $message): array
  {
    // cek credential
    if (empty($this->instanceId) || empty($this->token)) {
      Log::error('WhatsappClient missing credentials', [
        'instance_set' => (bool) $this->instanceId,
        'token_set' => (bool) $this->token,
      ]);
      return ['ok' => false, 'error' => 'missing_credentials'];
    }

    // normalisasi nomor (pakai helper jika tersedia)
    try {
      $normalized = PhoneHelper::normalizeInternational($to);
    } catch (Throwable $e) {
      // fallback simple normalizing
      $s = preg_replace('/[^0-9]/', '', $to);
      if (str_starts_with($s, '0'))
        $s = '62' . substr($s, 1);
      $normalized = $s;
    }

    if (empty($normalized)) {
      Log::warning('WhatsappClient: nomor tidak valid setelah normalisasi', ['raw' => $to]);
      return ['ok' => false, 'error' => 'invalid_phone'];
    }

    $endpoint = rtrim($this->baseUrl, '/') . '/' . trim($this->instanceId, '/') . '/messages/chat';

    // mask token for logs
    $maskedToken = strlen((string) $this->token) > 6 ? substr($this->token, 0, 3) . '***' . substr($this->token, -3) : '***';

    Log::debug('WhatsappClient.sendMessage start', [
      'to_raw' => $to,
      'to' => $normalized,
      'endpoint' => $endpoint,
      'token' => $maskedToken,
      'message_preview' => mb_strimwidth($message, 0, 200, '...'),
    ]);

    $attempt = 0;
    $lastException = null;

    while ($attempt <= $this->retries) {
      $attempt++;

      try {
        $response = Http::asForm()
          ->timeout($this->timeout)
          ->post($endpoint, [
            'token' => $this->token,
            'to' => $normalized,
            'body' => $message,
          ]);

        $status = $response->status();
        $body = $response->body();

        Log::debug('WhatsappClient.http_result', [
          'attempt' => $attempt,
          'status' => $status,
          'body_preview' => mb_strimwidth($body, 0, 2000, '...'),
        ]);

        // coba parse json kalau bisa
        $json = null;
        try {
          $json = $response->json();
        } catch (Throwable $ex) {
          // ignore parse error, tetap return body
        }

        if ($response->successful()) {
          Log::info('WhatsappClient: message sent', [
            'to' => $normalized,
            'status' => $status,
            'response' => $json,
            'attempt' => $attempt,
          ]);

          return ['ok' => true, 'status' => $status, 'response' => $json, 'body' => $body];
        }

        // jika 5xx, boleh retry
        if ($status >= 500 && $attempt <= $this->retries) {
          Log::warning('WhatsappClient: provider 5xx, retrying', ['status' => $status, 'attempt' => $attempt]);
          sleep($this->retryDelay);
          continue;
        }

        // 4xx atau non-retryable
        Log::error('WhatsappClient: provider returned error', [
          'to' => $normalized,
          'status' => $status,
          'body' => $body,
        ]);

        return ['ok' => false, 'status' => $status, 'body' => $body, 'response' => $json];
      } catch (Throwable $ex) {
        $lastException = $ex;
        Log::error('WhatsappClient exception on send', [
          'attempt' => $attempt,
          'error' => $ex->getMessage(),
        ]);

        if ($attempt <= $this->retries) {
          sleep($this->retryDelay);
          continue;
        }

        return ['ok' => false, 'error' => $ex->getMessage()];
      }
    }

    // kalau sampai sini, gagal total
    return ['ok' => false, 'error' => $lastException?->getMessage() ?? 'unknown'];
  }
}
