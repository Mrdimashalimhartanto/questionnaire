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
  public static function sendWhatsAppLink(string $phoneNumber, string $link, ?string $name = null)
  {
    try {
      $phone = PhoneHelper::normalizeInternational($phoneNumber);


      $message = "Halo Bapak / Ibu" . ($name ? " $name" : "") . ",\nSilakan mengisi Questionnaire Anda melalui link berikut:\n\n" . $link . "\n\nTerima kasih.";


      $instanceId = config('services.ultramsg.instance_id');
      $token = config('services.ultramsg.token');


      if (!$instanceId || !$token) {
        $msg = 'UltraMsg credentials belum dikonfigurasi.';
        Log::error($msg, ['instance_id' => $instanceId ? 'set' : null]);
        return ['success' => false, 'error' => $msg];
      }


      $url = "https://api.ultramsg.com/{$instanceId}/messages/chat";


      // UltraMsg expects form data
      $response = Http::asForm()->post($url, [
        'token' => $token,
        'to' => $phone,
        'body' => $message,
      ]);


      $statusCode = $response->status();
      $json = $response->json() ?? [];


      if ($response->successful()) {
        Log::info('WhatsApp berhasil dikirim via UltraMsg', [
          'phone' => $phone,
          'status' => $statusCode,
          'response' => $json,
        ]);


        return [
          'success' => true,
          'status' => $statusCode,
          'response' => $json,
        ];
      }


      Log::error('Gagal kirim WhatsApp via UltraMsg', [
        'phone' => $phone,
        'status' => $statusCode,
        'response' => $json,
      ]);


      return [
        'success' => false,
        'status' => $statusCode,
        'response' => $json,
      ];
    } catch (Throwable $e) {
      Log::error('Exception saat mengirim Whatsapp', [
        'phone' => $phoneNumber,
        'link' => $link,
        'error' => $e->getMessage(),
      ]);

      return [
        'success' => false,
        'error' => $e->getMessage(),
      ];
    }
  }


  public static function sendEmailLink(string $email, string $link, ?string $name = null, $record = null)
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

  public static function send(string $method, array $payload, bool $queue = false, ?BusDispatcher $bus = null): array
  {
    // simple router
    if ($queue) {
      // if queue requested but no job class provided, attempt to dispatch via bus if available
      try {
        if ($bus) {
          // You can implement a Job class and dispatch here. This is a placeholder -- recommend creating app/Jobs/SendDeliveryJob
          $bus->dispatch(new SendDeliveryJob($method, $payload));
          return ['success' => true, 'queued' => true];
        }


        // fallback: try static dispatch on job class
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