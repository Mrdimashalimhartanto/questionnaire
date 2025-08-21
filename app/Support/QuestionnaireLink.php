<?php
// app/Support/QuestionnaireLink.php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class QuestionnaireLink
{
  /** Format QNR-00001, 5+ digit */
  public static function nextQnrId(): string
  {
    $last = DB::table('broker_questionnaires')
      ->whereNotNull('qnr_id')
      ->orderByDesc('id')
      ->value('qnr_id'); // contoh: QNR-00417

    if (!$last || !preg_match('/^QNR-(\d{5,})$/', $last, $m)) {
      return 'QNR-00001';
    }

    $n = (int) $m[1] + 1;
    return sprintf('QNR-%05d', $n);
  }

  /** Bangun URL frontend: {FRONTEND_URL}/questionnaire/{token} */
  public static function buildFrontendUrl(string $token): string
  {
    $base = rtrim((string) config('app.frontend_url', env('FRONTEND_URL')), '/');
    // penting: tambahkan segment /questionnaire/
    return $base . '/questionnaire/' . ltrim($token, '/');
  }
}
