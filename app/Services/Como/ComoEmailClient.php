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
   * p0 = companyName (header)
   * p1 = subject
   * p2 = questionnaireUrl
   * p3 = createdDate (Y-m-d by default)
   * p4 = expiredDate (Y-m-d by default)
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

    $fullUrl = $this->baseUrl . '/' . ltrim($this->path, '/');

    // Ambil mapping dari config jika tersedia
    $mapping = config('services.como.body_params_order', [
      'companyName',      // p0
      'subject',          // p1
      'questionnaireUrl', // p2
      'createdDate',      // p3
      'expiredDate',      // p4
      'companyName',      // p5
    ]);

    // Normalize mapping: ensure it's an array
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

    // If mapping too long => slice to expected count. If too short => pad with empty/default keys.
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
      // pad with companyName to avoid missing entries
      while (count($mapping) < $this->expectedBodyParamsCount) {
        $mapping[] = 'companyName';
      }
    }

    // Log duplicate keys in mapping (helps detect double expiredDate)
    $duplicates = $this->findDuplicates($mapping);
    if (!empty($duplicates)) {
      Log::warning('COMO mapping contains duplicate keys.', ['duplicates' => $duplicates, 'mapping' => $mapping]);
    }

    // Prepare values keyed by logical name (sanitize each)
    $values = [
      'companyName' => $this->sanitizeForComo($companyName),
      'subject' => $this->sanitizeForComo($subject),
      'questionnaireUrl' => $this->sanitizeForComo($questionnaireUrl),
      'createdDate' => $this->sanitizeForComo($createdDateForComo),
      'expiredDate' => $this->sanitizeForComo($expiredDateForComo),
    ];

    // Build bodyParams following mapping and pad/truncate to expected count
    $bodyParams = [];
    $keyedByIndex = []; // for debug: p-index => key => value
    for ($i = 0; $i < $this->expectedBodyParamsCount; $i++) {
      $key = $mapping[$i] ?? null;
      $val = $key ? ($values[$key] ?? '') : '';

      // final safeguard: if value still contains a placeholder like {{p4}}, replace or strip
      if ($this->containsPlaceholder($val)) {
        Log::warning("COMO value contains unresolved placeholder; sanitizing", [
          'index' => $i,
          'key' => $key,
          'original' => $val,
        ]);
        if (stripos($val, 'p4') !== false) {
          // force expiredDate value
          $val = $values['expiredDate'] ?? '';
        } else {
          // remove any {{...}} leftover
          $val = preg_replace('/\{\{.*?\}\}/', '', $val);
        }
        $val = trim((string) $val);
      }

      // ensure string type
      $val = (string) $val;

      $bodyParams[] = $val;
      $keyedByIndex['p' . $i] = [
        'key' => $key,
        'value' => $val,
      ];
    }

    // If any important expected field is empty, log warning (helps detect missing p4)
    $essential_keys = ['questionnaireUrl', 'expiredDate', 'createdDate'];
    foreach ($essential_keys as $ek) {
      if (empty($values[$ek])) {
        Log::warning("COMO essential value empty", ['key' => $ek, 'provided' => $values[$ek] ?? null]);
      }
    }

    // final assert: no bodyParams should contain '{{'
    foreach ($bodyParams as $idx => $bp) {
      if (preg_match('/\{\{/', $bp)) {
        Log::error('COMO bodyParams still contains curly braces after sanitize', ['index' => $idx, 'value' => $bp]);
        // replace with explicit expiredDate fallback if p4 or else remove braces
        if (strpos($bp, 'p4') !== false) {
          $bodyParams[$idx] = $values['expiredDate'] ?? $this->sanitizeForComo(now()->addDays(30)->format('Y-m-d'));
        } else {
          $bodyParams[$idx] = preg_replace('/\{\{.*?\}\}/', '', $bp);
        }
        $bodyParams[$idx] = trim((string) $bodyParams[$idx]);
        $keyedByIndex['p' . $idx]['value'] = $bodyParams[$idx];
      }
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
        'subjectParams' => [], // keep for compatibility
        'bodyParams' => $bodyParams,
      ],
    ];

    // debug log: mapping -> p-index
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
        ])
        ->post($fullUrl, $payload);

      // throw if network or 5xx
      $resp->throw();

      $json = $resp->json();
    } catch (\Throwable $e) {
      // Log full error & body if any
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
      Log::error('COMO non-JSON response', ['body' => $resp->body()]);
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

    // return Y-m-d (change format if COMO expects other format)
    return $fallback->format('Y-m-d');
  }

  protected function looksLikeDate(string $s): bool
  {
    // very permissive: try parse with Carbon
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
      // arrays unlikely here, but convert to compact JSON to avoid placeholders
      $s = json_encode($v);
    } else {
      $s = (string) $v;
    }

    // remove accidental template snippets like {{p4}} or any {{...}}
    $s = preg_replace('/\{\{.*?\}\}/', '', $s);

    // normalize whitespace and trim
    return trim($s);
  }

  /**
   * Detect whether a string still contains placeholder-like patterns {{p0}}, {{ p4 }}, etc.
   */
  protected function containsPlaceholder(string $s): bool
  {
    return (bool) preg_match('/\{\{\s*p\d+\s*\}\}/i', $s);
  }

  /**
   * Find duplicate values in mapping array
   */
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
}
