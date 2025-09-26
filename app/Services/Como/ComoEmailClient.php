<?php

namespace App\Services\Como;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ComoEmailClient
{
  protected string $baseUrl;
  protected string $path;
  protected string $apiKey;
  protected string $fromEmail;
  protected string $templateName;
  protected int $templateVer;
  protected string $subjectDefault;
  protected string $companyName;

  public function __construct()
  {
    $this->baseUrl = rtrim((string) config('services.como.base_url'), '/');
    $this->path = (string) config('services.como.send_email_path');
    $this->apiKey = (string) config('services.como.api_key');
    $this->fromEmail = (string) config('services.como.from_email');
    $this->templateName = (string) config('services.como.template_name');
    $this->templateVer = (int) config('services.como.template_ver', 1);
    $this->subjectDefault = (string) config('services.como.subject_default', 'Pengisian Questionnaire');
    $this->companyName = (string) config('services.como.company_name', 'Asuransi Ciputra Indonesia');

    // Guard ENV
    foreach ([
      'baseUrl' => $this->baseUrl,
      'path' => $this->path,
      'apiKey' => $this->apiKey,
      'fromEmail' => $this->fromEmail,
      'templateName' => $this->templateName,
    ] as $k => $v) {
      if ($v === '' || $v === null) {
        throw new RuntimeException("COMO config missing: {$k}");
      }
    }
  }

  /**
   * Kirim e-mail questionnaire via COMO.
   *
   * Urutan bodyParams pada template COMO (WAJIB sama):
   *   1. companyName (header)
   *   2. subject
   *   3. questionnaireUrl
   *   4. expiredDateForComo (tanggal expired)
   *   5. companyName (footer/signature)
   */
  public function sendQuestionnaireEmail(
    string $toEmail,
    string $questionnaireUrl,
    ?string $subject = null,
    ?string $expiredDateForComo = null,
    ?string $companyNameOverride = null,
  ): array {
    $toEmail = strtolower(trim($toEmail));
    if ($toEmail === '') {
      throw new RuntimeException('COMO send failed: "toEmail" empty');
    }

    $subject = $subject ?: $this->subjectDefault;
    $companyName = $companyNameOverride ?: $this->companyName;

    // fallback expired date → default +30 hari
    $expiredDateForComo = $expiredDateForComo ?: now()->addDays(30)->format('Y-m-d');

    $fullUrl = $this->baseUrl . '/' . ltrim($this->path, '/');

    // bodyParams sesuai urutan template
    $bodyParams = [
      $companyName,         // p0
      $subject,             // p1
      $questionnaireUrl,    // p2
      $expiredDateForComo,  // p3
      $companyName,         // p4
    ];

    $payload = [
      'ext' => [
        'id' => 'questionnaire_link',
        'desc' => 'send questionnaire link',
      ],
      'payload' => [
        'from' => $this->fromEmail,
        'to' => $toEmail,
        'templateName' => $this->templateName,
        'templateVer' => $this->templateVer,
        'subjectParams' => [],
        'bodyParams' => $bodyParams,
      ],
    ];

    // log payload sebelum call
    Log::debug('COMO request payload', ['payload' => $payload]);

    $resp = Http::retry(1, 300)
      ->timeout(20)
      ->withHeaders([
        'Authorization' => 'apikey ' . $this->apiKey,
        'Accept' => 'application/json',
      ])
      ->post($fullUrl, $payload)
      ->throw();

    $json = $resp->json();
    if (!is_array($json)) {
      Log::error('COMO non-JSON response', ['body' => $resp->body()]);
      throw new RuntimeException('COMO send failed: invalid JSON response');
    }

    $statCode = data_get($json, 'data.statCode');
    $activity = data_get($json, 'data.activityId');
    $remark = data_get($json, 'data.remark') ?? data_get($json, 'message');

    if ($statCode !== '00') {
      Log::error('COMO email failed', [
        'to' => $toEmail,
        'url' => $questionnaireUrl,
        'statCode' => $statCode,
        'remark' => $remark,
        'resp_json' => $json,
        'payload' => $payload,
      ]);
      throw new RuntimeException("COMO send failed (statCode={$statCode}, remark={$remark})");
    }

    Log::info('COMO email sent', [
      'to' => $toEmail,
      'activityId' => $activity,
      'statCode' => $statCode,
      'remark' => $remark,
    ]);

    return [
      'ok' => true,
      'activityId' => $activity,
      'statCode' => $statCode,
      'remark' => $remark,
      'to' => $toEmail,
      'subject' => $subject,
      'url' => $questionnaireUrl,
      'raw' => $json,
      'bodyParams_sent' => $bodyParams, // tambahan buat debugging
    ];
  }
}
