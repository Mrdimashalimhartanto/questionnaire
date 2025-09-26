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
   * Default mapping (sesuaikan di config jika template COMO beda):
   *  p0 = companyName (header)
   *  p1 = subject
   *  p2 = questionnaireUrl
   *  p3 = createdDate (tanggal pembuatan/issued)
   *  p4 = expiredDate (tanggal expired)
   *  p5 = companyName (footer/signature)
   *
   * @param string      $toEmail
   * @param string      $questionnaireUrl
   * @param string|null $subject
   * @param string|null $createdDateForComo // e.g. Y-m-d or d/m/Y
   * @param string|null $expiredDateForComo // e.g. Y-m-d or d/m/Y
   * @param string|null $companyNameOverride
   * @return array
   */
  public function sendQuestionnaireEmail(
    string $toEmail,
    string $questionnaireUrl,
    ?string $subject = null,
    ?string $createdDateForComo = null,
    ?string $expiredDateForComo = null,
    ?string $companyNameOverride = null,
  ): array {
    $toEmail = strtolower(trim($toEmail));
    if ($toEmail === '') {
      throw new RuntimeException('COMO send failed: "toEmail" empty');
    }

    $subject = $subject ?: $this->subjectDefault;
    $companyName = $companyNameOverride ?: $this->companyName;

    // fallback tanggal jika tidak diberikan
    $createdDateForComo = $createdDateForComo ?: now()->format('Y-m-d');
    $expiredDateForComo = $expiredDateForComo ?: now()->addDays(30)->format('Y-m-d');

    $fullUrl = $this->baseUrl . '/' . ltrim($this->path, '/');

    // Ambil mapping dari config jika tersedia, kalau tidak gunakan default yang umum
    $mapping = config('services.como.body_params_order', [
      'companyName',      // p0
      'subject',          // p1
      'questionnaireUrl', // p2
      'createdDate',      // p3
      'expiredDate',      // p4
      'companyName',      // p5
    ]);

    $values = [
      'companyName' => $companyName,
      'subject' => $subject,
      'questionnaireUrl' => $questionnaireUrl,
      'createdDate' => $createdDateForComo,
      'expiredDate' => $expiredDateForComo,
    ];

    // build bodyParams sesuai mapping (isi '' jika tidak ada)
    $bodyParams = [];
    foreach ($mapping as $k) {
      $bodyParams[] = $values[$k] ?? '';
    }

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

    // log payload sebelum call untuk debugging (ubah level log sesuai kebutuhan)
    Log::debug('COMO request payload', ['payload' => $payload, 'bodyParams' => $bodyParams]);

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
      'bodyParams_sent' => $bodyParams,
    ];
  }
}
