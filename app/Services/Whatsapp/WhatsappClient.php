<?php

namespace App\Services\Whatsapp;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsappClient
{
  protected string $baseUrl;
  protected string $instanceId;
  protected string $token;

  public function __construct()
  {
    // Ambil dari .env
    $this->baseUrl = env('ULTRAMSG_BASE_URL', 'https://api.ultramsg.com');
    $this->instanceId = env('ULTRAMSG_INSTANCE_ID');
    $this->token = env('ULTRAMSG_TOKEN');

    if (empty($this->instanceId) || empty($this->token)) {
      throw new \Exception("⚠️ ULTRAMSG_INSTANCE_ID / ULTRAMSG_TOKEN belum diset di .env");
    }
  }

  /**
   * Kirim pesan teks ke nomor WhatsApp
   *
   * @param string $to      Nomor WA tujuan (format internasional, misal: 6281234567890)
   * @param string $message Pesan teks
   * @return array response dari UltraMsg
   */
  public function sendMessage(string $to, string $message): array
  {
    $endpoint = "{$this->baseUrl}/{$this->instanceId}/messages/chat";

    try {
      $response = Http::asForm()->post($endpoint, [
        'token' => $this->token,
        'to' => $to,
        'body' => $message,
      ]);

      if (!$response->successful()) {
        Log::error('❌ Gagal kirim WA (HTTP error)', [
          'to' => $to,
          'status' => $response->status(),
          'body' => $response->body(),
        ]);
        return [
          'ok' => false,
          'status' => $response->status(),
          'body' => $response->body(),
        ];
      }

      $json = $response->json();

      Log::info('✅ WA terkirim', [
        'to' => $to,
        'response' => $json,
      ]);

      return [
        'ok' => true,
        'response' => $json,
      ];
    } catch (\Throwable $ex) {
      Log::error('❌ Exception kirim WA', [
        'to' => $to,
        'error' => $ex->getMessage(),
      ]);

      return [
        'ok' => false,
        'error' => $ex->getMessage(),
      ];
    }
  }
}
