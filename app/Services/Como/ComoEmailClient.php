<?php

namespace App\Services\Como;

use Carbon\Carbon;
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
  protected int $expectedBodyParamsCount = 6; // COMO template expects p0..p5

  public function __construct()
  {
    $this->baseUrl = rtrim((string) config('services.como.base_url', ''), '/');
    $this->path = (string) config('services.como.send_email_path', '/api/v1/send/email_2');
    $this->apiKey = (string) config('services.como.api_key', '');
    $this->fromEmail = (string) config('services.como.from_email', '');
    $this->templateName = (string) config('services.como.template_name', '');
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
   * p0 = companyName (header)
   * p1 = subject
   * p2 = questionnaireUrl
   * p3 = createdDate (d/m/Y H:i)
   * p4 = expiredDate (d/m/Y H:i)
   * p5 = companyName (footer)
   *
   * @return array
   */
  public function sendQuestionnaireEmail(
    string $toEmail,
    string $questionnaireUrl,
    ?string $subject = null,
    ?string $createdDateForComo = null,
    ?string $expiredDateForComo = null,
    ?string $companyNameOverride = null
  ): array {
    $toEmail = strtolower(trim($toEmail));
    if ($toEmail === '') {
      throw new RuntimeException('COMO send failed: "toEmail" empty');
    }

    $subject = $subject ?: $this->subjectDefault;
    $companyName = $companyNameOverride ?: $this->companyName;

    // Use Carbon default/formats; accept already formatted strings too.
    $createdDateForComo = $this->ensureDateString($createdDateForComo, now());
    $expiredDateForComo = $this->ensureDateString($expiredDateForComo, now()->addDays(30));

    // Build full URL (ensure single slash)
    $fullUrl = $this->baseUrl . '/' . ltrim($this->path, '/');

    // mapping from config (default fallback)
    $mapping = config('services.como.body_params_order', [
      'companyName',      // p0
      'subject',          // p1
      'questionnaireUrl', // p2
      'createdDate',      // p3
      'expiredDate',      // p4
      'companyName',      // p5
    ]);

    if (!is_array($mapping)) {
      Log::warning('COMO body_params_order invalid type; using default mapping.');
      $mapping = [
        'companyName',
        'subject',
        'questionnaireUrl',
        'createdDate',
        'expiredDate',
        'companyName',
      ];
    }

    // normalize mapping length
    if (count($mapping) > $this->expectedBodyParamsCount) {
      Log::warning('COMO mapping has more items than expected; truncating to expected count.', [
        'provided_count' => count($mapping),
        'expected_count' => $this->expectedBodyParamsCount,
        'mapping' => $mapping,
      ]);
      $mapping = array_values(array_slice($mapping, 0, $this->expectedBodyParamsCount));
    } elseif (count($mapping) < $this->expectedBodyParamsCount) {
      Log::warning('COMO mapping has fewer items than expected; padding with companyName.', [
        'provided_count' => count($mapping),
        'expected_count' => $this->expectedBodyParamsCount,
        'mapping' => $mapping,
      ]);
      while (count($mapping) < $this->expectedBodyParamsCount) {
        $mapping[] = 'companyName';
      }
    }

    // detect duplicates
    $duplicates = $this->findDuplicates($mapping);
    if (!empty($duplicates)) {
      Log::warning('COMO mapping contains duplicate keys.', ['duplicates' => $duplicates, 'mapping' => $mapping]);
    }

    // Prepare values keyed by logical name (use d/m/Y H:i format)
    $values = [
      'companyName' => $this->sanitizeForComo($companyName),
      'subject' => $this->sanitizeForComo($subject),
      'questionnaireUrl' => $this->sanitizeForComo($questionnaireUrl),
      'createdDate' => $this->sanitizeForComo($this->formatComoDate($createdDateForComo)),
      'expiredDate' => $this->sanitizeForComo($this->formatComoDate($expiredDateForComo)),
    ];

    // Build p0..p5 according to mapping
    $bodyParams = [];
    $keyedByIndex = [];
    for ($i = 0; $i < $this->expectedBodyParamsCount; $i++) {
      $key = $mapping[$i] ?? null;
      $val = $key ? ($values[$key] ?? '') : '';

      if ($this->containsPlaceholder((string) $val)) {
        Log::warning("COMO value contains unresolved placeholder; sanitizing", [
          'index' => $i,
          'key' => $key,
          'original' => $val,
        ]);
        if (stripos((string) $val, 'p4') !== false) {
          $val = $values['expiredDate'] ?? '';
        } else {
          $val = preg_replace('/\{\{.*?\}\}/', '', (string) $val);
        }
        $val = trim((string) $val);
      }

      $val = (string) $val;
      $bodyParams[] = $val;
      $keyedByIndex['p' . $i] = ['key' => $key, 'value' => $val];
    }

    // Logging if essential fields empty
    foreach (['questionnaireUrl', 'expiredDate', 'createdDate'] as $ek) {
      if (empty($values[$ek])) {
        Log::warning("COMO essential value empty", ['key' => $ek, 'provided' => $values[$ek] ?? null]);
      }
    }

    // final sanitize: strip accidental braces
    foreach ($bodyParams as $idx => $bp) {
      if (preg_match('/\{\{/', $bp)) {
        Log::error('COMO bodyParams still contains curly braces after sanitize', ['index' => $idx, 'value' => $bp]);
        if (strpos($bp, 'p4') !== false) {
          $bodyParams[$idx] = $values['expiredDate'] ?? $this->formatComoDate(now()->addDays(30)->toDateTimeString());
        } else {
          $bodyParams[$idx] = preg_replace('/\{\{.*?\}\}/', '', $bp);
        }
        $bodyParams[$idx] = trim((string) $bodyParams[$idx]);
        $keyedByIndex['p' . $idx]['value'] = $bodyParams[$idx];
      }
    }

    // Build final payload (COMO expects an "ext" + "payload" structure in this implementation)
    $payload = [
      'ext' => [
        'id' => 'questionnaire_link',
        'desc' => 'send questionnaire link',
      ],
      'payload' => [
        'from' => "No Reply<{$this->fromEmail}>",
        'to' => $toEmail,
        'templateName' => $this->templateName,
        'templateVer' => (string) $this->templateVer,
        'subjectParams' => [],
        'bodyParams' => $bodyParams,
      ],
    ];

    Log::debug('COMO request building', [
      'fullUrl' => $fullUrl,
      'mapping' => $mapping,
      'bodyParams_keyed' => $keyedByIndex,
      'bodyParams' => $bodyParams,
      'payload_preview' => $payload,
    ]);

    try {
      $resp = Http::retry(1, 300)
        ->timeout(20)
        ->withHeaders([
          'Authorization' => 'apikey ' . $this->apiKey,
          'Accept' => 'application/json',
          'Content-Type' => 'application/json',
        ])
        ->post($fullUrl, $payload);

      // if HTTP error (4xx/5xx) -> throw to catch below
      $resp->throw();

      $json = $resp->json();
    } catch (\Throwable $e) {
      $body = isset($resp) ? $resp->body() : null;
      Log::error('COMO request failed', [
        'exception' => (string) $e,
        'response_body' => $body,
        'payload' => $payload,
        'to' => $toEmail,
      ]);
      throw new RuntimeException('COMO send failed: ' . $e->getMessage());
    }

    if (!is_array($json)) {
      Log::error('COMO non-JSON response', ['body' => $resp->body() ?? null]);
      throw new RuntimeException('COMO send failed: invalid JSON response');
    }

    $statCode = data_get($json, 'data.statCode') ?? data_get($json, 'statCode') ?? null;
    $activity = data_get($json, 'data.activityId') ?? data_get($json, 'activityId') ?? null;
    $remark = data_get($json, 'data.remark') ?? data_get($json, 'message') ?? null;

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
      'bodyParams_keyed' => $keyedByIndex,
      'mapping_used' => $mapping,
    ];
  }

  protected function ensureDateString(?string $dateString, Carbon $fallback): string
  {
    if ($dateString && $this->looksLikeDate($dateString)) {
      return $dateString;
    }

    // return d/m/Y H:i - match earlier logs / templates
    return $fallback->format('d/m/Y H:i');
  }

  protected function looksLikeDate(string $s): bool
  {
    try {
      Carbon::parse($s);
      return true;
    } catch (\Exception $e) {
      return false;
    }
  }

  /**
   * Convert mixed value to safe string for COMO and strip accidental template braces.
   */
  protected function sanitizeForComo(mixed $v): string
  {
    if ($v instanceof \Stringable) {
      $s = (string) $v;
    } elseif (is_object($v)) {
      $s = method_exists($v, '__toString') ? (string) $v : '';
    } elseif (is_array($v)) {
      $s = json_encode($v);
    } else {
      $s = (string) $v;
    }

    $s = preg_replace('/\{\{.*?\}\}/', '', $s);

    return trim($s);
  }

  protected function containsPlaceholder(string $s): bool
  {
    return (bool) preg_match('/\{\{\s*p\d+\s*\}\}/i', $s);
  }

  protected function findDuplicates(array $arr): array
  {
    $counts = array_count_values($arr);
    $dups = [];
    foreach ($counts as $k => $c) {
      if ($c > 1)
        $dups[$k] = $c;
    }
    return $dups;
  }

  /**
   * format date used by COMO templates (consistent)
   */
  protected function formatComoDate(string $s): string
  {
    // try parse - if parse fails just return the original trimmed string
    try {
      return Carbon::parse($s)->format('d/m/Y H:i');
    } catch (\Throwable $e) {
      return trim($s);
    }
  }
}
