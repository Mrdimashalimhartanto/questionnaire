<?php
// app/Services/BrokerQuestionnaireCreateService.php

namespace App\Services;

use App\Models\Broker;
use App\Models\BrokerQuestionnaire;
use App\Models\Questionnaire;
use App\Models\QuestionnaireInstance;
use App\Helpers\MaskHelper;
use App\Services\Como\ComoEmailClient;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class BrokerQuestionnaireCreateService
{
  /**
   * Dipakai dari Filament Broker panel (tanpa ubah service lama).
   *
   * $data minimal:
   * - external_id, template_id, callback_url, redirect_url, expired_in_days, email_to
   * - optional: questionnaire_name/description (kalau tidak diisi -> ambil dari template)
   *
   * Return: array seperti contohmu (ada blok notification).
   */
  public function createViaPanel(array $data, Broker $broker): array
  {
    $template = Questionnaire::where('questionnaire_id', $data['template_id'] ?? null)->firstOrFail();

    // Cek duplikasi/answered seperti service lama, tapi tidak menyentuh implementasinya
    $existing = QuestionnaireInstance::where('external_id', $data['external_id'])->get();

    $alreadyAnswered = $existing->contains(function ($instance) use ($broker) {
      return ($instance->broker_id === null || (int) $instance->broker_id === (int) $broker->id)
        && (bool) $instance->is_answered === true;
    });
    if ($alreadyAnswered) {
      throw new Exception('External ID ini sudah digunakan dan questionnaire-nya sudah dijawab.');
    }

    $hasDuplicate = $existing->contains(
      fn($instance) => ($instance->broker_id === null || (int) $instance->broker_id === (int) $broker->id)
    );
    if ($hasDuplicate) {
      throw new Exception('External ID sudah pernah digunakan untuk pembuatan questionnaire.');
    }

    $expiredDays = (int) ($data['expired_in_days'] ?? 7);
    $frontendUrl = env('FRONTEND_URL');
    if (empty($frontendUrl)) {
      throw new Exception('FRONTEND_URL tidak ditemukan di .env');
    }

    return DB::transaction(function () use ($data, $broker, $template, $expiredDays, $frontendUrl) {

      // 1) Buat instance (ikut pola field service lama)
      $instance = QuestionnaireInstance::create([
        'template_id' => $template->questionnaire_id,
        'external_id' => $data['external_id'],
        'broker_id' => $broker->id,
        'questionnaire_name' => $data['questionnaire_name'] ?? $template->questionnaire_name,
        'questionnaire_description' => $data['questionnaire_description'] ?? $template->questionnaire_description,
        'questionnaire_json' => $template->questionnaire_json,
        'callback_url' => $data['callback_url'] ?? null,
        'redirect_url' => $data['redirect_url'] ?? null,
        'phone_number' => $data['phone_number'] ?? null,
        'is_answered' => false,
        'expired_at' => now()->addDays($expiredDays),
      ]);

      if (empty($instance->qnr_id)) {
        throw new Exception('QNR ID kosong setelah create instance.');
      }

      // 2) Bangun URL dengan MaskHelper (sesuai service lama)
      $maskedQnrId = MaskHelper::encodeQnrId($instance->qnr_id);
      $accessUrl = rtrim($frontendUrl, '/') . '/questionnaire/' . $maskedQnrId;

      // 3) Mirror ke broker_questionnaires
      BrokerQuestionnaire::create([
        'qnr_id' => $instance->qnr_id,
        'broker_id' => $broker->id,
        'external_id' => $data['external_id'],
        'question_template_code' => $template->questionnaire_id,
        'questionnaire_url' => $accessUrl,
        'callback_url' => $data['callback_url'] ?? null,
        'redirect_url' => $data['redirect_url'] ?? null,
      ]);

      // 4) Kirim email COMO (opsional, tapi disarankan)
      $notification = [
        'channel' => 'email_como',
        'sent' => false,
        'to' => $data['email_to'] ?? null,
        'activity_id' => null,
        'stat_code' => null,
        'remark' => null,
      ];

      try {
        if (!empty($data['email_to'])) {
          /** @var ComoEmailClient $como */
          $como = app(ComoEmailClient::class);
          $sendRes = $como->sendQuestionnaireEmail(
            toEmail: $data['email_to'],
            questionnaireUrl: $accessUrl,
            subject: 'Pengisian Questionnaire'
          );

          $notification = [
            'channel' => 'email_como',
            'sent' => (bool) ($sendRes['ok'] ?? true),
            'to' => $data['email_to'],
            'activity_id' => $sendRes['activityId'] ?? null,
            'stat_code' => $sendRes['statCode'] ?? '00',
            'remark' => $sendRes['remark'] ?? 'OK',
          ];

          // Simpan jejak bila kolomnya ada
          try {
            $instance->update([
              'send_channel' => 'email_como',
              'send_meta' => [
                'email_to' => $data['email_to'],
                'como_activity_id' => $sendRes['activityId'] ?? null,
                'stat_code' => $sendRes['statCode'] ?? null,
                'remark' => $sendRes['remark'] ?? null,
              ],
            ]);
          } catch (\Throwable $ignore) {
          }
        }
      } catch (\Throwable $ex) {
        Log::error('Gagal kirim email via COMO (non-blocking)', [
          'email_to' => $data['email_to'] ?? null,
          'url' => $accessUrl,
          'error' => $ex->getMessage(),
        ]);
        $notification['remark'] = $ex->getMessage();
      }

      // 5) Response sesuai contoh
      return [
        'id' => $instance->id,
        'external_id' => $data['external_id'],
        'qnr_id' => $instance->qnr_id,
        'broker_id' => $broker->id,
        'question_template_code' => $template->questionnaire_id,
        'questionnaire_url' => $accessUrl,
        'callback_url' => $data['callback_url'] ?? null,
        'redirect_url' => $data['redirect_url'] ?? null,
        'expired_at' => $instance->expired_at->toDateTimeString(),
        'notification' => $notification,
      ];
    });
  }
}
