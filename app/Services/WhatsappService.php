<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class WhatsappService
{
  protected $baseUrl;
  protected $instanceId;
  protected $token;

  public function __construct()
  {
    $this->baseUrl = config('services.ultramsg.base_url');
    $this->instanceId = config('services.ultramsg.instance_id');
    $this->token = config('services.ultramsg.token');
  }

  /**
   * Kirim pesan WhatsApp via UltraMsg
   *
   * @param string $to Nomor penerima (format internasional tanpa +, misal 628123456789)
   * @param string $message Pesan yang dikirim
   * @return array Response dari UltraMsg
   */
  public function sendMessage(string $to, string $message): array
  {
    $url = "{$this->baseUrl}/{$this->instanceId}/messages/chat";

    $response = Http::post($url, [
      'token' => $this->token,
      'to' => $to,
      'body' => $message,
    ]);

    return $response->json();
  }

  /**
   * Kirim link questionnaire
   *
   * @param string $to Nomor WhatsApp penerima
   * @param string $questionnaireLink Link questionnaire
   * @param string|null $customMessage Pesan tambahan opsional
   * @return array
   */
  public function sendQuestionnaire(string $to, string $questionnaireLink, ?string $customMessage = null): array
  {
    $message = $customMessage ?? "Halo! Silakan isi questionnaire berikut: $questionnaireLink";
    return $this->sendMessage($to, $message);
  }
}
