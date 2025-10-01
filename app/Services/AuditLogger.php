<?php

namespace App\Services;

use App\Models\QuestionnaireAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

class AuditLogger
{
  /**
   * Log an attempt
   *
   * @param string $qnrId
   * @param string $attemptType 'access'|'submit'|'callback'
   * @param array $options keys: user_id, broker_id, status, reason, payload, route, ip, user_agent
   * @param Request|array|null $request Optional Request instance OR array containing ip/user_agent
   * @return QuestionnaireAuditLog|null
   */
  public static function log(string $qnrId, string $attemptType, array $options = [], $request = null)
  {
    try {
      // ip / user agent dari Request atau array
      $ip = null;
      $ua = null;
      if ($request instanceof Request) {
        $ip = $request->ip();
        $ua = $request->userAgent();
      } elseif (is_array($request)) {
        $ip = $request['ip'] ?? null;
        $ua = $request['user_agent'] ?? null;
      }
      $ip = $ip ?? ($options['ip'] ?? null);
      $ua = $ua ?? ($options['user_agent'] ?? null);

      // sanitize payload
      $payload = $options['payload'] ?? null;
      if (is_array($payload)) {
        $payload = Arr::except($payload, [
          'password',
          'password_confirmation',
          'ktp_image',
          'file',
          'full_nik',
          'nik',
          'base64'
        ]);
      }

      // stringify & limit size
      $payloadToStore = null;
      if (!is_null($payload)) {
        if (is_string($payload)) {
          $payloadToStore = mb_substr($payload, 0, 10000);
        } else {
          $json = json_encode($payload);
          $payloadToStore = mb_substr($json, 0, 10000);
        }
      }

      // prepare record data
      $data = [
        'qnr_id' => $qnrId,
        'user_id' => $options['user_id'] ?? null,
        'broker_id' => $options['broker_id'] ?? null,
        'attempt_type' => $attemptType,
        'status' => $options['status'] ?? 'blocked',
        'reason' => $options['reason'] ?? null,
        'ip' => $ip,
        'user_agent' => $ua,
        'payload' => $payloadToStore,
        'route' => $options['route'] ?? null,
      ];

      // dedupe: jika ada record mirip dalam window, return existing
      $dedupeSeconds = $options['dedupe_seconds'] ?? 5;
      if ($dedupeSeconds > 0) {
        $query = QuestionnaireAuditLog::where('qnr_id', $qnrId)
          ->where('attempt_type', $attemptType)
          ->where('status', $data['status'])
          ->where('ip', $ip)
          ->where('route', $data['route'] ?? null);

        if ($payloadToStore !== null) {
          $query->where('payload', $payloadToStore);
        } else {
          $query->whereNull('payload');
        }

        $recent = $query->where('created_at', '>=', now()->subSeconds($dedupeSeconds))->first();
        if ($recent) {
          return $recent;
        }
      }

      return QuestionnaireAuditLog::create($data);
    } catch (\Throwable $e) {
      Log::warning('AuditLogger failed: ' . $e->getMessage(), ['qnr_id' => $qnrId, 'attempt_type' => $attemptType]);
      return null;
    }
  }
}
