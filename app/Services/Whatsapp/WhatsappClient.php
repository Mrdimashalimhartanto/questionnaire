<?php

namespace App\Services\Whatsapp;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsappClient
{
  private string $apiUrl;
  private string $apiToken;
  private string $sender; // nomor pengirim / id pengirim

  /**
   * Konstruktor
   */
  public function __construct()
  {
    // Ambil dari .env
    $baseUrl = env('ULTRAMSG_BASE_URL'); // https://api.ultramsg.com
    $instanceId = env('ULTRAMSG_INSTANCE_ID'); // instance ID, misal instance126246
    $this->apiToken = env('ULTRAMSG_TOKEN'); // token API Ultramsg
    $this->sender = env('WHATSAPP_SENDER', ''); // nomor pengirim optional, default kosong

    // Set API URL sesuai Ultramsg
    $this->apiUrl = rtrim($baseUrl, '/') . '/' . $instanceId . '/messages';
  }

  /**
   * Kirim pesan WhatsApp
   *
   * @param string $to Nomor tujuan, harus lengkap +62xxx
   * @param string $message Isi pesan
   * @return array Hasil pengiriman ['ok' => bool, 'error' => string|null, 'messageId' => string|null]
   */
  public function sendMessage(string $to, string $message): array
  {
    try {
      $payload = [
        'token' => $this->apiToken,
        'to' => $to,
        'body' => $message,
      ];

      // Sertakan sender jika ada
      if (!empty($this->sender)) {
        $payload['from'] = $this->sender;
      }

      $response = Http::post($this->apiUrl, $payload);
      $body = $response->json();

      if ($response->successful() && ($body['ok'] ?? false)) {
        return [
          'ok' => true,
          'messageId' => $body['id'] ?? null,
          'error' => null,
        ];
      }

      return [
        'ok' => false,
        'messageId' => $body['id'] ?? null,
        'error' => $body['error'] ?? 'Unknown error',
      ];
    } catch (\Throwable $ex) {
      Log::error('❌ Gagal kirim WhatsApp', [
        'to' => $to,
        'message' => $message,
        'error' => $ex->getMessage(),
      ]);

      return [
        'ok' => false,
        'messageId' => null,
        'error' => $ex->getMessage(),
      ];
    }
  }
}
