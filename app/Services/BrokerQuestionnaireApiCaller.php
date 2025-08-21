<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BrokerQuestionnaireApiCaller
{
  public static function createQuestionnaire(array $payload, string $apiKey, string $secretKey): array
  {
    try {
      $url = config('app.url') . '/api/v1/questionnaire/create';

      $response = Http::timeout(10)->withHeaders([
        'api_key' => $apiKey,
        'secret_key' => $secretKey,
      ])->post($url, $payload);

      if ($response->successful()) {
        return $response->json();
      }

      Log::error('Create questionnaire failed', [
        'status' => $response->status(),
        'body' => $response->body(),
      ]);

      return [
        'status' => 'error',
        'message' => 'Gagal membuat questionnaire: ' . $response->body(),
      ];
    } catch (\Throwable $e) {
      Log::error('Exception saat create questionnaire: ' . $e->getMessage());

      return [
        'status' => 'error',
        'message' => 'Exception: ' . $e->getMessage(),
      ];
    }
  }
}