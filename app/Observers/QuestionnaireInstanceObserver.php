<?php

namespace App\Observers;

use App\Models\QuestionnaireInstance;
use Carbon\Carbon;

class QuestionnaireInstanceObserver
{
  /**
   * Saat model diambil (retrieved dari DB)
   */
  public function retrieved(QuestionnaireInstance $instance): void
  {
    $this->checkAndExpire($instance);
  }

  /**
   * Saat model disimpan / diupdate
   */
  public function saving(QuestionnaireInstance $instance): void
  {
    $this->checkAndExpire($instance);
  }

  private function checkAndExpire(QuestionnaireInstance $instance): void
  {
    if (
      $instance->status !== 'expired' &&
      $instance->expired_at &&
      Carbon::now()->greaterThan($instance->expired_at)
    ) {
      $instance->status = 'expired';
      $instance->saveQuietly(); // biar gak trigger infinite loop
    }
  }
}
