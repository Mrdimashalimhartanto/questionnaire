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

  public function sendQuestionnaireEmail(string $toEmail, string $questionnaireUrl, ?string $subject = null): array
  {
    // --- guard & normalisasi input
    $toEmail = strtolower(trim($toEmail));
    if ($toEmail === '') {
      throw new RuntimeException('COMO send failed: "toEmail" empty');
    }
    $subject = $subject ?: $this->subjectDefault;
    $fullUrl = $this->baseUrl . '/' . ltrim($this->path, '/');

    // --- bodyParams harus match urutan template COMO
    $bodyParams = [
      $this->companyName,            // 1 header/nama perusahaan
      $subject,                      // 2 judul/subject di body
      $questionnaireUrl,             // 3 link questionnaire
      now()->format('Y-m-d'),        // 4 tanggal
      $this->companyName,            // 5 footer/signature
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
        'subjectParams' => [],          // siapkan jika nanti template butuh
        'bodyParams' => $bodyParams, // urutan WAJIB sesuai template COMO
      ],
    ];

    // --- call COMO
    $resp = Http::retry(2, 300)               // retry ringan
      ->timeout(20)
      ->withHeaders([
        'Authorization' => 'apikey ' . $this->apiKey,   // penting: "apikey " (lowercase + spasi)
        'Accept' => 'application/json',
      ])
      ->post($fullUrl, $payload)
      ->throw(); // throw jika 4xx/5xx

    // --- parsing & validasi business response
    $json = $resp->json();
    if (!is_array($json)) {
      Log::error('COMO non-JSON response', ['body' => $resp->body()]);
      throw new RuntimeException('COMO send failed: invalid JSON response');
    }

    $statCode = data_get($json, 'data.statCode');
    $activity = data_get($json, 'data.activityId');
    $remark = data_get($json, 'data.remark') ?? data_get($json, 'message');

    // COMO kadang 200 walau gagal → cek statCode
    if ($statCode !== '00') {
      Log::error('COMO email failed', [
        'to' => $toEmail,
        'url' => $questionnaireUrl,
        'statCode' => $statCode,
        'remark' => $remark,
        'resp_json' => $json,
      ]);
      throw new RuntimeException('COMO send failed (statCode=' . ($statCode ?? 'null') . ', remark=' . ($remark ?? 'null') . ')');
    }

    // --- success log
    Log::info('COMO email sent', [
      'to' => $toEmail,
      'activityId' => $activity,
      'statCode' => $statCode,
      'remark' => $remark,
    ]);

    // --- kembalikan info lengkap (dipakai controller untuk blok "notification")
    return [
      'ok' => true,
      'activityId' => $activity,
      'statCode' => $statCode,
      'remark' => $remark,
      'to' => $toEmail,
      'subject' => $subject,
      'url' => $questionnaireUrl,
      'raw' => $json,
    ];
  }
}
