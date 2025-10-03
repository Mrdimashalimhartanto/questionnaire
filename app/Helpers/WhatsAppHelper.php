<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppHelper
{
  /**
   * Kirim pesan WhatsApp via UltraMsg
   *
   * @param string $phone Nomor tujuan dalam format internasional (contoh: 628123456789)
   * @param string $message Pesan teks yang dikirim
   * @param string|null $instanceId Instance ID Ultramsg
   * @param string|null $token Token Ultramsg
   * @return array|null Response JSON atau null jika gagal
   */
  public static function sendMessage(
    string $phone,
    string $message,
    ?string $instanceId = null,
    ?string $token = null
  ): ?array {
    $instanceId = $instanceId ?? config('services.ultramsg.instance_id');
    $token = $token ?? config('services.ultramsg.token');

    if (empty($instanceId) || empty($token)) {
      Log::error('[WhatsAppHelper] Ultramsg credentials missing');
      return null;
    }

    $url = "https://api.ultramsg.com/{$instanceId}/messages/chat";

    try {
      $response = Http::asForm()->post($url, [
        'token' => $token,
        'to' => $phone,
        'body' => $message,
      ]);

      $result = $response->json();

      if (isset($result['success']) && $result['success'] == 1) {
        Log::info("[WhatsAppHelper] Pesan terkirim ke {$phone}");
      } else {
        Log::warning("[WhatsAppHelper] Gagal kirim pesan ke {$phone}", $result);
      }

      return $result;
    } catch (\Throwable $e) {
      Log::error("[WhatsAppHelper] Error kirim WhatsApp: " . $e->getMessage());
      return null;
    }
  }

  /**
   * Helper untuk generate pesan WhatsApp untuk questionnaire
   *
   * @param string $recipientName
   * @param string $questionnaireLink
   * @return string
   */
  public static function generateQuestionnaireMessage(string $recipientName, string $questionnaireLink): string
  {
    $name = $recipientName ?: 'Bapak/Ibu';
    return "Halo {$name},\n\n"
      . "Silakan mengisi questionnaire kami melalui link berikut:\n"
      . "{$questionnaireLink}\n\n"
      . "Terima kasih atas partisipasinya!";
  }
}
