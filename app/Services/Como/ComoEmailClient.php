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
   *   4. expiredDateForComo (tanggal expired yang di-render di e-mail)
   *   5. companyName (footer/signature)
   *
   * @param  string      $toEmail
   * @param  string      $questionnaireUrl
   * @param  string|null $subject
   * @param  string|null $expiredDateForComo  // format sesuai template, contoh "Y-m-d" atau "d/m/Y"
   * @param  string|null $companyNameOverride // opsional override nama perusahaan
   * @return array
   */
  public function sendQuestionnaireEmail(
    string $toEmail,
    string $questionnaireUrl,
    ?string $subject = null,
    ?string $expiredDateForComo = null,
    ?string $companyNameOverride = null,
  ): array {
    // --- guard & normalisasi input
    $toEmail = strtolower(trim($toEmail));
    if ($toEmail === '') {
      throw new RuntimeException('COMO send failed: "toEmail" empty');
    }

    $subject = $subject ?: $this->subjectDefault;
    $companyName = $companyNameOverride ?: $this->companyName;

    // Jika tanggal expired tidak diberikan, fallback ke hari ini (tetap boleh di-override dari service)
    $expiredDateForComo = $expiredDateForComo ?: now()->format('Y-m-d');

    $fullUrl = $this->baseUrl . '/' . ltrim($this->path, '/');

    // --- bodyParams HARUS match urutan template COMO
    $bodyParams = [
      $companyName,           // 1 header/nama perusahaan
      $subject,               // 2 judul/subject di body
      $questionnaireUrl,      // 3 link questionnaire
      $expiredDateForComo,    // 4 TANGGAL EXPIRED (ikut API)
      $companyName,           // 5 footer/signature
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
        'subjectParams' => [],         // kalau nanti subjek butuh param
        'bodyParams' => $bodyParams,
      ],
    ];

    // --- call COMO
    $resp = Http::retry(1, 300)
      ->timeout(20)
      ->withHeaders([
        // penting: "apikey " (lowercase + spasi) sesuai gateway COMO
        'Authorization' => 'apikey ' . $this->apiKey,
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

    // COMO kadang 200 walau gagal → cek statCode bisnis
    if ($statCode !== '00') {
      Log::error('COMO email failed', [
        'to' => $toEmail,
        'url' => $questionnaireUrl,
        'statCode' => $statCode,
        'remark' => $remark,
        'resp_json' => $json,
        'payload' => $payload,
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

    // --- response ke caller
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
