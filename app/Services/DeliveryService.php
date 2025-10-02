<?php

namespace App\Services;

use App\Helpers\PhoneHelper;
use App\Jobs\SendDeliveryJob;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Bus\Dispatcher as BusDispatcher;
use Throwable;

class DeliveryService
{
  /**
   * Kirim link questionnaire via WhatsApp (UltraMsg).
   */
  public static function sendWhatsAppLink(string $phoneNumber, string $link, ?string $name = null): array
  {
    $attempts = 0;
    $maxAttempts = (int) config('services.ultramsg.retries', 2);
    $sleepBetween = (int) config('services.ultramsg.retry_delay', 1);
    $timeout = (int) config('services.ultramsg.timeout', 8);

    // normalisasi nomor
    $phone = PhoneHelper::normalizeInternational($phoneNumber);
    if (empty($phone)) {
      $msg = 'Nomor WhatsApp tidak valid / kosong setelah normalisasi.';
      Log::warning(__METHOD__ . ' invalid phone', ['raw' => $phoneNumber]);
      return ['success' => false, 'error' => $msg];
    }

    $message = "Halo Bapak/Ibu" . ($name ? " $name" : "") . ",\n"
      . "Silakan mengisi Questionnaire melalui link berikut:\n\n"
      . $link . "\n\nTerima kasih.";

    $instanceId = config('services.ultramsg.instance_id');
    $token = config('services.ultramsg.token');

    if (!$instanceId || !$token) {
      $msg = 'UltraMsg credentials belum dikonfigurasi.';
      Log::error(__METHOD__ . ' missing credentials', [
        'instance_id_set' => (bool) $instanceId,
        'token_set' => (bool) $token,
      ]);
      return ['success' => false, 'error' => $msg];
    }

    $url = "https://api.ultramsg.com/{$instanceId}/messages/chat";
    $maskedToken = strlen($token) > 6 ? substr($token, 0, 3) . '***' . substr($token, -3) : '***';

    $formData = [
      'token' => $token,
      'to' => $phone,
      'body' => $message,
    ];

    $lastException = null;

    while ($attempts < $maxAttempts) {
      $attempts++;

      try {
        Log::debug(__METHOD__ . ' request', [
          'attempt' => $attempts,
          'url' => $url,
          'to' => $phone,
          'token' => $maskedToken,
          'body_preview' => mb_strimwidth($message, 0, 200, '...'),
        ]);

        $response = Http::asForm()->timeout($timeout)->post($url, $formData);
        $statusCode = $response->status();
        $rawBody = $response->body();

        Log::debug(__METHOD__ . ' response raw', [
          'attempt' => $attempts,
          'status' => $statusCode,
          'body' => mb_strimwidth($rawBody, 0, 2000, '...'),
        ]);

        $json = [];
        try {
          $json = $response->json() ?? [];
        } catch (Throwable $e) {
          $json = ['_json_parse_error' => $e->getMessage()];
          Log::warning(__METHOD__ . ' json parse failed', [
            'attempt' => $attempts,
            'error' => $e->getMessage(),
          ]);
        }

        if ($response->successful()) {
          Log::info('WhatsApp berhasil dikirim via UltraMsg', [
            'phone' => $phone,
            'attempt' => $attempts,
            'status' => $statusCode,
            'resp' => $json,
          ]);

          return [
            'success' => true,
            'status' => $statusCode,
            'response' => $json,
            'attempts' => $attempts,
          ];
        }

        if ($statusCode >= 500 && $attempts < $maxAttempts) {
          Log::warning('UltraMsg 5xx, retrying', ['status' => $statusCode, 'attempt' => $attempts]);
          sleep($sleepBetween);
          continue;
        }

        Log::error('Gagal kirim WhatsApp via UltraMsg', [
          'phone' => $phone,
          'status' => $statusCode,
          'resp' => $json,
          'attempt' => $attempts,
        ]);
        return ['success' => false, 'status' => $statusCode, 'response' => $json];
      } catch (Throwable $e) {
        $lastException = $e;
        Log::error(__METHOD__ . ' exception', [
          'attempt' => $attempts,
          'phone' => $phone,
          'error' => $e->getMessage(),
        ]);

        if ($attempts < $maxAttempts) {
          sleep($sleepBetween);
          continue;
        }
      }
    }

    return [
      'success' => false,
      'error' => $lastException?->getMessage() ?? 'Unknown error while sending WhatsApp',
      'attempts' => $attempts,
    ];
  }

  /**
   * Kirim link questionnaire via Email.
   */
  public static function sendEmailLink(string $email, string $link, ?string $name = null, $record = null): array
  {
    try {
      if (config('services.como.enabled')) {
        $endpoint = rtrim(config('services.como.endpoint'), '/') . '/api/v1/send/email_2';

        $payload = [
          'to' => $email,
          'subject' => 'Link Questionnaire',
          'body' => "Halo " . ($name ?? '') . ",\n\nSilakan isi questionnaire melalui link berikut:\n\n" . $link,
        ];

        $response = Http::post($endpoint, $payload);
        $statusCode = $response->status();
        $json = $response->json() ?? [];

        if ($response->successful()) {
          Log::info('Email berhasil dikirim via COMO', ['to' => $email, 'resp' => $json]);
          return ['success' => true, 'status' => $statusCode, 'response' => $json];
        }

        Log::error('Gagal kirim Email via COMO', ['to' => $email, 'status' => $statusCode, 'resp' => $json]);
        return ['success' => false, 'status' => $statusCode, 'response' => $json];
      }

      // fallback Laravel Mail
      Mail::raw("Halo " . ($name ?? '') . ",\n\nSilakan isi questionnaire: " . $link, function ($m) use ($email) {
        $m->to($email)->subject('Link Questionnaire');
      });

      Log::info('Email terkirim via Mail::raw', ['to' => $email]);
      return ['success' => true];
    } catch (Throwable $e) {
      Log::error('Exception saat mengirim Email', ['to' => $email, 'error' => $e->getMessage()]);
      return ['success' => false, 'error' => $e->getMessage()];
    }
  }

  /**
   * Router kirim sinkron / queue.
   */
  public static function send(string $method, array $payload, bool $queue = false, ?BusDispatcher $bus = null): array
  {
    Log::debug(__METHOD__ . ' called', ['method' => $method, 'payload' => $payload, 'queue' => $queue]);

    if ($queue) {
      try {
        if ($bus) {
          $bus->dispatch(new SendDeliveryJob($method, $payload));
        } else {
          SendDeliveryJob::dispatch($method, $payload);
        }
        return ['success' => true, 'queued' => true];
      } catch (Throwable $e) {
        Log::error(__METHOD__ . ' dispatch exception', ['err' => $e->getMessage()]);
        return ['success' => false, 'error' => $e->getMessage()];
      }
    }

    // sinkron
    if ($method === 'whatsapp') {
      $phone = $payload['phone'] ?? $payload['contact_whatsapp'] ?? null;
      $link = $payload['link'] ?? null;
      $name = $payload['name'] ?? null;

      if (!$phone || !$link) {
        return ['success' => false, 'error' => 'phone and link required for whatsapp'];
      }

      return self::sendWhatsAppLink($phone, $link, $name);
    }

    if ($method === 'email') {
      $email = $payload['email'] ?? $payload['contact_email'] ?? null;
      $link = $payload['link'] ?? null;
      $name = $payload['name'] ?? null;

      if (!$email || !$link) {
        return ['success' => false, 'error' => 'email and link required for email'];
      }

      return self::sendEmailLink($email, $link, $name, $payload['record'] ?? null);
    }

    return ['success' => false, 'error' => 'Unknown delivery method: ' . $method];
  }
}
