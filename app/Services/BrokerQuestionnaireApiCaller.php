<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class BrokerQuestionnaireApiCaller
{
  protected string $baseUrl;

  public function __construct()
  {
    // Base URL backend
    $this->baseUrl = config('app.url'); // atau langsung hardcode jika mau
  }

  /**
   * Create new questionnaire
   *
   * @param array $payload
   * @return array
   * @throws Throwable
   */
  public function createQuestionnaire(array $payload): array
  {
    $url = $this->baseUrl . '/api/v1/questionnaire/create';

    try {
      $response = Http::timeout(10)->post($url, $payload);

      if ($response->successful()) {
        return $response->json();
      }

      Log::error('Create questionnaire failed', [
        'url' => $url,
        'status' => $response->status(),
        'body' => $response->body(),
      ]);

      throw new \RuntimeException('Gagal membuat questionnaire: ' . $response->body());
    } catch (Throwable $e) {
      Log::error('Exception saat create questionnaire: ' . $e->getMessage(), [
        'payload' => $payload,
      ]);
      throw $e;
    }
  }

  /**
   * Reissue existing questionnaire
   *
   * @param string $qnrId
   * @param int $daysValid
   * @param bool $copyAnswers
   * @return array
   * @throws Throwable
   */
  public function reissue(string $qnrId, int $daysValid = 7, bool $copyAnswers = false): array
  {
    $url = $this->baseUrl . '/api/v1/questionnaires/' . urlencode($qnrId) . '/reissue';

    $payload = [
      'days_valid' => $daysValid,
      'copy_answers' => $copyAnswers,
    ];

    try {
      $response = Http::timeout(10)->post($url, $payload);

      if ($response->successful()) {
        return $response->json();
      }

      Log::error('Reissue failed', [
        'url' => $url,
        'qnr_id' => $qnrId,
        'status' => $response->status(),
        'body' => $response->body(),
      ]);

      throw new \RuntimeException('Reissue request failed: ' . $response->body());
    } catch (Throwable $e) {
      Log::error('Exception saat reissue questionnaire: ' . $e->getMessage(), [
        'qnr_id' => $qnrId,
        'payload' => $payload,
      ]);
      throw $e;
    }
  }
}
