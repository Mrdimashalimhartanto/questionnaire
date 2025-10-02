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
   * Send WhatsApp message containing the questionnaire link via UltraMsg.
   *
   * Improved version:
   * - tolerant number normalization (via PhoneHelper)
   * - small retry loop for transient failures
   * - detailed logging (raw response body + headers)
   * - masked token in logs to avoid leaking credentials
   *
   * @param string $phoneNumber E.g. '0812...', '+62812...', '62812...'
   * @param string $link
   * @param string|null $name
   * @return array
   */
  public static function sendWhatsAppLink(string $phoneNumber, string $link, ?string $name = null): array
  {
    $attempts = 0;
    $maxAttempts = (int) config('services.ultramsg.retries', 2); // default 2 attempts
    $sleepBetween = (int) config('services.ultramsg.retry_delay', 1); // seconds
    $timeout = (int) config('services.ultramsg.timeout', 8); // seconds for HTTP client

    // normalize and validate number
    $phone = PhoneHelper::normalizeInternational($phoneNumber);
    if (empty($phone)) {
      $msg = 'Nomor WhatsApp tidak valid atau kosong setelah normalisasi.';
      Log::warning('DeliveryService.sendWhatsAppLink invalid phone', ['raw' => $phoneNumber]);
      return ['success' => false, 'error' => $msg];
    }

    $message = "Halo Bapak / Ibu" . ($name ? " $name" : "") . ",\nSilakan mengisi Questionnaire Anda melalui link berikut:\n\n" . $link . "\n\nTerima kasih.";

    $instanceId = config('services.ultramsg.instance_id');
    $token = config('services.ultramsg.token');

    if (!$instanceId || !$token) {
      $msg = 'UltraMsg credentials belum dikonfigurasi.';
      Log::error('DeliveryService.sendWhatsAppLink missing credentials', [
        'instance_id' => $instanceId ? 'set' : null,
        'token_set' => $token ? true : false,
      ]);
      return ['success' => false, 'error' => $msg];
    }

    $url = "https://api.ultramsg.com/{$instanceId}/messages/chat";

    // mask token for logs
    $maskedToken = strlen($token) > 6 ? substr($token, 0, 3) . '***' . substr($token, -3) : '***';

    // prepare payload
    $formData = [
      'token' => $token,
      'to' => $phone,
      'body' => $message,
    ];

    // small retry loop for transient failures
    $lastException = null;
    while ($attempts <= $maxAttempts) {
      $attempts++;

      try {
        Log::debug('DeliveryService.sendWhatsAppLink request', [
          'attempt' => $attempts,
          'url' => $url,
          'to' => $phone,
          'token' => $maskedToken,
          // do not log the whole body in production if sensitive; here it's okay because message is not secret
          'body_preview' => strlen($message) > 200 ? substr($message, 0, 200) . '...' : $message,
        ]);

        $response = Http::asForm()
          ->timeout($timeout)
          ->post($url, $formData);

        $statusCode = $response->status();
        $rawBody = $response->body();
        $headers = method_exists($response, 'headers') ? $response->headers() : null;

        // log raw response for debugging (helpful when remote returns non-json)
        Log::debug('DeliveryService.sendWhatsAppLink response raw', [
          'attempt' => $attempts,
          'status' => $statusCode,
          'headers' => $headers,
          'body' => strlen($rawBody) > 2000 ? substr($rawBody, 0, 2000) . '...' : $rawBody,
        ]);

        // try parse json safely
        try {
          $json = $response->json() ?? [];
        } catch (Throwable $e) {
          Log::warning('DeliveryService.sendWhatsAppLink response json parse failed', [
            'attempt' => $attempts,
            'error' => $e->getMessage(),
            'body' => $rawBody,
          ]);
          $json = ['_json_parse_error' => $e->getMessage()];
        }

        if ($response->successful()) {
          Log::info('WhatsApp berhasil dikirim via UltraMsg', [
            'phone' => $phone,
            'attempts' => $attempts,
            'status' => $statusCode,
            'response' => $json,
          ]);

          return [
            'success' => true,
            'status' => $statusCode,
            'response' => $json,
            'attempts' => $attempts,
          ];
        }

        // Non-success status => do not retry indefinitely; optionally retry on 5xx
        if ($statusCode >= 500 && $attempts <= $maxAttempts) {
          Log::warning('UltraMsg server error, will retry', [
            'phone' => $phone,
            'status' => $statusCode,
            'attempt' => $attempts,
            'response' => $json,
          ]);
          sleep($sleepBetween);
          continue;
        }

        // For 4xx (client errors) we stop and return the response
        Log::error('Gagal kirim WhatsApp via UltraMsg', [
          'phone' => $phone,
          'status' => $statusCode,
          'response' => $json,
          'attempts' => $attempts,
        ]);

        return [
          'success' => false,
          'status' => $statusCode,
          'response' => $json,
          'attempts' => $attempts,
        ];
      } catch (Throwable $e) {
        $lastException = $e;
        Log::error('DeliveryService.sendWhatsAppLink exception', [
          'attempt' => $attempts,
          'phone' => $phone,
          'error' => $e->getMessage(),
        ]);

        // retry on network/timeout up to maxAttempts
        if ($attempts <= $maxAttempts) {
          sleep($sleepBetween);
          continue;
        }

        break;
      }
    }

    // if we reach here, attempts exhausted or unrecoverable error
    $errMsg = $lastException ? $lastException->getMessage() : 'Unknown error while sending WhatsApp';
    Log::error('DeliveryService.sendWhatsAppLink failed after attempts', [
      'phone' => $phone,
      'attempts' => $attempts,
      'error' => $errMsg,
    ]);

    return [
      'success' => false,
      'error' => $errMsg,
      'attempts' => $attempts,
    ];
  }

  /**
   * Send email containing the questionnaire link.
   * (unchanged aside from consistent return shapes)
   */
  public static function sendEmailLink(string $email, string $link, ?string $name = null, $record = null): array
  {
    try {
      if (config('services.como.enabled')) {
        $endpoint = rtrim(config('services.como.endpoint'), '/') . '/api/v1/send/email_2';

        $payload = [
          'to' => $email,
          'subject' => 'Link Questionnaire',
          'body' => "Halo " . ($name ?? '') . ",\n\nSilakan isi questionnaire Anda melalui link berikut:\n\n" . $link . "\n\nTerima kasih.",
        ];

        $response = Http::post($endpoint, $payload);

        $statusCode = $response->status();
        $json = $response->json() ?? [];

        if ($response->successful()) {
          Log::info('Email berhasil dikirim via COMO', ['to' => $email, 'status' => $statusCode, 'response' => $json]);
          return ['success' => true, 'status' => $statusCode, 'response' => $json];
        }

        Log::error('Gagal kirim Email via COMO', ['to' => $email, 'status' => $statusCode, 'response' => $json]);
        return ['success' => false, 'status' => $statusCode, 'response' => $json];
      }

      // Fallback: Laravel Mail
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
   * Simple router to call send methods or queue them.
   */
  public static function send(string $method, array $payload, bool $queue = false, ?BusDispatcher $bus = null): array
  {
    if ($queue) {
      try {
        if ($bus) {
          $bus->dispatch(new SendDeliveryJob($method, $payload));
          return ['success' => true, 'queued' => true];
        }

        if (class_exists(SendDeliveryJob::class)) {
          SendDeliveryJob::dispatch($method, $payload);
          return ['success' => true, 'queued' => true];
        }

        return ['success' => false, 'error' => 'Queue requested but no dispatcher/job available.'];
      } catch (Throwable $e) {
        Log::error('Exception saat dispatch job', ['err' => $e->getMessage()]);
        return ['success' => false, 'error' => $e->getMessage()];
      }
    }

    // synchronous
    if ($method === 'whatsapp') {
      $phone = $payload['phone'] ?? $payload['contact_whatsapp'] ?? null;
      $link = $payload['link'] ?? null;
      $name = $payload['name'] ?? null;

      if (!$phone || !$link) {
        return ['success' => false, 'error' => 'phone and link are required for whatsapp'];
      }

      return self::sendWhatsAppLink($phone, $link, $name);
    }

    if ($method === 'email') {
      $email = $payload['email'] ?? $payload['contact_email'] ?? null;
      $link = $payload['link'] ?? null;
      $name = $payload['name'] ?? null;

      if (!$email || !$link) {
        return ['success' => false, 'error' => 'email and link are required for email'];
      }

      return self::sendEmailLink($email, $link, $name, $payload['record'] ?? null);
    }

    return ['success' => false, 'error' => 'Unknown delivery method: ' . $method];
  }
}
