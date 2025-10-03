<?php

namespace App\Services\Whatsapp;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsappClient
{
  private string $apiUrl;
  private string $apiToken;
  private string $sender; // optional sender id/number

  public function __construct()
  {
    $baseUrl = config('services.ultramsg.base_url', env('ULTRAMSG_BASE_URL'));
    $instanceId = config('services.ultramsg.instance_id', env('ULTRAMSG_INSTANCE_ID'));
    $this->apiToken = config('services.ultramsg.token', env('ULTRAMSG_TOKEN'));
    $this->sender = config('services.ultramsg.sender', env('WHATSAPP_SENDER', ''));

    // endpoint yang direkomendasikan docs untuk chat text adalah /{instance_id}/messages/chat
    $baseUrl = rtrim((string) $baseUrl, '/');
    $instanceId = trim((string) $instanceId);

    $this->apiUrl = $baseUrl . '/' . $instanceId . '/messages/chat';
  }

  /**
   * Kirim pesan WhatsApp via UltraMsg
   *
   * @param string $to Nomor tujuan (boleh format lokal seperti 0812..., atau internasional 62812...)
   * @param string $message Isi pesan
   * @return array ['ok' => bool, 'messageId' => ?string, 'status_code' => int|null, 'response' => array|null, 'error' => ?string]
   */
  public function sendMessage(string $to, string $message): array
  {
    // Normalisasi nomor: ambil hanya digit
    $number = preg_replace('/[^0-9]/', '', (string) $to);

    // Jika kosong setelah normalisasi => error
    if (empty($number)) {
      $err = 'Nomor tujuan kosong atau tidak valid after strip non-digits';
      Log::error('WhatsappClient validation error', ['to_raw' => $to, 'error' => $err]);
      return $this->formatError(null, $err);
    }

    // Jika mulai dengan 0 -> ubah jadi 62...
    if (str_starts_with($number, '0')) {
      $number = '62' . substr($number, 1);
    }

    // Jika belum diawali 62, tambahkan 62
    if (!str_starts_with($number, '62')) {
      $number = '62' . $number;
    }

    // Validasi panjang nomor (RFC recommends max 15 digits for international numbers)
    $len = strlen($number);
    if ($len < 9 || $len > 15) { // minimal 9 (62 + minimal 7-8 digits), maximal 15
      $err = "Nomor tidak valid (panjang $len digit) after normalization: {$number}";
      Log::error('WhatsappClient invalid phone length', ['to' => $to, 'normalized' => $number, 'error' => $err]);
      return $this->formatError($number, $err);
    }

    // Prepare payload sesuai docs UltraMsg (body fields: token, to, body)
    $payload = [
      'token' => $this->apiToken,
      'to' => $number,
      'body' => (string) $message,
    ];

    // include from/sender jika diset (opsional)
    if (!empty($this->sender)) {
      $payload['from'] = $this->sender;
    }

    try {
      // Pakai asForm() supaya request dikirim sebagai application/x-www-form-urlencoded
      $response = Http::asForm()->post($this->apiUrl, $payload);

      $status = $response->status();
      $body = $response->json();

      // Logging ringkas untuk debug (jangan log message penuh di prod jika sensitif)
      Log::info('WhatsappClient request', [
        'url' => $this->apiUrl,
        'to' => $number,
        'status' => $status,
        'response_snippet' => is_array($body) ? array_slice($body, 0, 10) : (string) $body,
      ]);

      // Handling response: UltraMsg biasanya mengembalikan struktur dengan keterangan sent/ok/id atau error.
      // Kita jadi toleran: cek beberapa kemungkinan kunci.
      $ok = false;
      $messageId = null;
      $error = null;

      if (is_array($body)) {
        // contoh respons sukses bisa mengandung 'sent' => 'true' atau 'sent' => true, atau 'id' / 'message'
        if (
          (isset($body['sent']) && ($body['sent'] === true || $body['sent'] === 'true')) ||
          (isset($body['sent']) && ($body['sent'] === 'ok' || $body['sent'] === 'OK')) ||
          (isset($body['message']) && (strtolower((string) $body['message']) === 'ok' || strtolower((string) $body['message']) === 'sent'))
        ) {
          $ok = true;
        }

        // id / message id common keys
        if (isset($body['id'])) {
          $messageId = $body['id'];
        } elseif (isset($body['msgId'])) {
          $messageId = $body['msgId'];
        } elseif (isset($body['messageId'])) {
          $messageId = $body['messageId'];
        }

        // error keys
        if (isset($body['error'])) {
          $error = is_string($body['error']) ? $body['error'] : json_encode($body['error']);
        } elseif (isset($body['message']) && strtolower((string) $body['message']) !== 'ok') {
          // jika message ada dan bukan ok, treat as error message
          $error = (string) $body['message'];
        }
      } else {
        // Jika body bukan array, treat as raw error
        $error = (string) $body;
      }

      if ($ok) {
        return [
          'ok' => true,
          'messageId' => $messageId,
          'status_code' => $status,
          'response' => $body,
          'error' => null,
        ];
      }

      // Tidak ok -> return error dengan isi respons untuk debug
      $errMsg = $error ?? 'Unknown error from UltraMsg';
      Log::error('❌ WhatsApp failed (UltraMsg)', [
        'to' => $number,
        'http_status' => $status,
        'response' => $body,
      ]);

      return [
        'ok' => false,
        'messageId' => $messageId,
        'status_code' => $status,
        'response' => $body,
        'error' => $errMsg,
      ];
    } catch (\Throwable $ex) {
      Log::error('❌ Exception when sending WhatsApp', [
        'to' => $number,
        'exception' => $ex->getMessage(),
      ]);

      return $this->formatError($number, $ex->getMessage());
    }
  }

  /**
   * Helper untuk format error response konsisten
   */
  private function formatError(?string $number, string $err): array
  {
    return [
      'ok' => false,
      'messageId' => null,
      'status_code' => null,
      'response' => null,
      'error' => $err,
    ];
  }
}
