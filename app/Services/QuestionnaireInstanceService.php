<?php

namespace App\Services;

use App\Models\BrokerQuestionnaire;
use App\Models\Questionnaire;
use App\Models\QuestionnaireInstance;
use App\Helpers\MaskHelper;
use App\Helpers\QuestionnaireHelper;
use App\Helpers\LogHelper;
use App\Services\Como\ComoEmailClient;
use App\Services\Whatsapp\WhatsappClient; // <--- tambahin client WA
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Carbon;

class QuestionnaireInstanceService
{
    /** Maksimum hari kadaluwarsa yang diizinkan */
    private const MAX_EXPIRED_DAYS = 365;

    /** TZ operasional (samakan dengan UI/DB) */
    private const TZ = 'Asia/Jakarta';

    public function createFromTemplate(array $data, $broker)
    {
        // =========================
        // 1) Validasi defensif expired_in_days
        // =========================
        $days = $this->validateExpiredDays($data);

        // =========================
        // 2) Ambil template
        // =========================
        $template = Questionnaire::where('questionnaire_id', $data['template_id'])->firstOrFail();

        // =========================
        // 3) Cek external_id per broker
        // =========================
        $existingInstances = QuestionnaireInstance::where('external_id', $data['external_id'])->get();

        $alreadyAnswered = $existingInstances->contains(function ($instance) use ($broker) {
            return ($instance->broker_id === null || (int) $instance->broker_id === (int) $broker->id)
                && $instance->is_answered === true;
        });

        if ($alreadyAnswered) {
            throw new Exception("External ID ini sudah digunakan dan questionnaire-nya sudah dijawab.");
        }

        $hasDuplicate = $existingInstances->contains(
            fn($instance) => ($instance->broker_id === null || (int) $instance->broker_id === (int) $broker->id)
        );

        if ($hasDuplicate) {
            throw new Exception("External ID sudah pernah digunakan untuk pembuatan questionnaire.");
        }

        // =========================
        // 4) Create instance (pakai $days yang sudah tervalidasi)
        // =========================
        $expiredAt = Carbon::now(self::TZ)->addDays($days);

        $instance = QuestionnaireInstance::create([
            'template_id' => $template->questionnaire_id,
            'external_id' => $data['external_id'],
            'broker_id' => $broker->id,
            'questionnaire_name' => $template->questionnaire_name,
            'questionnaire_description' => $template->questionnaire_description,
            'questionnaire_json' => $template->questionnaire_json,
            'callback_url' => $data['callback_url'] ?? null,
            'redirect_url' => $data['redirect_url'] ?? null,
            'phone_number' => $data['phone_number'] ?? null, // <--- simpan WA jika ada
            'is_answered' => false,
            'expired_at' => $expiredAt,
        ]);

        if (empty($instance->qnr_id)) {
            throw new Exception("QNR ID kosong setelah create instance.");
        }

        // =========================
        // 5) Build URL akses
        // =========================
        $maskedQnrId = MaskHelper::encodeQnrId($instance->qnr_id);
        $frontendUrl = env('FRONTEND_URL');
        if (empty($frontendUrl)) {
            throw new Exception("FRONTEND_URL tidak ditemukan di .env");
        }
        $accessUrl = "{$frontendUrl}/questionnaire/{$maskedQnrId}";

        // =========================
        // 6) Catat ke BrokerQuestionnaire
        // =========================
        BrokerQuestionnaire::create([
            'qnr_id' => $instance->qnr_id,
            'broker_id' => $broker->id,
            'external_id' => $data['external_id'],
            'question_template_code' => $template->questionnaire_id,
            'questionnaire_url' => $accessUrl,
            'callback_url' => $data['callback_url'] ?? null,
            'redirect_url' => $data['redirect_url'] ?? null,
        ]);

        // =========================
        // 7) Kirim EMAIL via COMO (best-effort)
        // =========================
        $notification = [
            'channel' => 'email_como',
            'sent' => false,
            'to' => $data['email_to'] ?? null,
            'activity_id' => null,
            'stat_code' => null,
            'remark' => null,
        ];

        try {
            /** @var ComoEmailClient $como */
            $como = app(ComoEmailClient::class);

            $expiredDateForComo = $expiredAt->format('Y-m-d');

            $sendRes = $como->sendQuestionnaireEmail(
                toEmail: $data['email_to'],
                questionnaireUrl: $accessUrl,
                subject: 'Pengisian Questionnaire',
                expiredDateForComo: $expiredDateForComo
            );

            $notification = [
                'channel' => 'email_como',
                'sent' => (bool) ($sendRes['ok'] ?? true),
                'to' => $data['email_to'],
                'activity_id' => $sendRes['activityId'] ?? null,
                'stat_code' => $sendRes['statCode'] ?? '00',
                'remark' => $sendRes['remark'] ?? 'OK',
            ];

            try {
                $instance->update([
                    'send_channel' => 'email_como',
                    'send_meta' => [
                        'email_to' => $data['email_to'],
                        'como_activity_id' => $sendRes['activityId'] ?? null,
                        'stat_code' => $sendRes['statCode'] ?? null,
                        'remark' => $sendRes['remark'] ?? null,
                        'expired_at' => $expiredAt->toIso8601String(),
                    ],
                ]);
            } catch (\Throwable $ignore) {
                Log::warning('send_channel/send_meta tidak tersimpan.', [
                    'instance_id' => $instance->id,
                    'error' => $ignore->getMessage(),
                ]);
            }

            Log::info('✅ Email questionnaire terkirim via COMO', [
                'email_to' => $data['email_to'],
                'questionnaire' => $template->questionnaire_name,
                'url' => $accessUrl,
                'expired_at' => $expiredAt->toIso8601String(),
                'como_activity_id' => $sendRes['activityId'] ?? null,
                'stat_code' => $sendRes['statCode'] ?? null,
                'remark' => $sendRes['remark'] ?? null,
            ]);
        } catch (\Throwable $ex) {
            Log::error('❌ Gagal kirim email via COMO', [
                'email_to' => $data['email_to'] ?? null,
                'url' => $accessUrl,
                'error' => $ex->getMessage(),
            ]);
            $notification['remark'] = $ex->getMessage();
        }

        // =========================
        // 8) Kirim WhatsApp jika phone_number ada (best-effort)
        // =========================
        if (!empty($data['phone_number'])) {
            Log::debug('📱 Phone number diterima', ['phone' => $data['phone_number']]);

            try {
                /** @var WhatsappClient $wa */
                $wa = app(WhatsappClient::class);

                $waMessage = "Halo, berikut link pengisian questionnaire Anda:\n\n{$accessUrl}\n\nBerlaku sampai: {$expiredAt->format('d-m-Y H:i')} WIB.";

                $waRes = $wa->sendMessage(
                    to: $data['phone_number'],
                    message: $waMessage
                );

                Log::info('✅ WA questionnaire terkirim', [
                    'phone' => $data['phone_number'],
                    'response' => $waRes,
                    'url' => $accessUrl,
                ]);

                // update instance dengan meta WA
                $sendMeta = $instance->send_meta ?? [];
                $sendMeta['wa'] = [
                    'phone' => $data['phone_number'],
                    'response' => $waRes,
                ];

                $instance->update([
                    'wa_sent_at' => now(self::TZ),
                    'send_channel' => 'whatsapp',
                    'send_meta' => $sendMeta,
                ]);
            } catch (\Throwable $ex) {
                Log::error('❌ Gagal kirim WA questionnaire', [
                    'phone' => $data['phone_number'],
                    'url' => $accessUrl,
                    'error' => $ex->getMessage(),
                ]);
            }
        }

        // =========================
        // 9) Return hasil
        // =========================
        return [
            'id' => $instance->id,
            'external_id' => $data['external_id'],
            'qnr_id' => $instance->qnr_id,
            'broker_id' => $broker->id,
            'question_template_code' => $template->questionnaire_id,
            'questionnaire_url' => $accessUrl,
            'callback_url' => $data['callback_url'] ?? null,
            'redirect_url' => $data['redirect_url'] ?? null,
            'expired_at' => $instance->expired_at->timezone(self::TZ)->toDateTimeString(),
            'notification' => $notification,
        ];
    }

    private function validateExpiredDays(array $data): int
    {
        $raw = $data['expired_in_days'] ?? null;

        if ($raw === null || $raw === '') {
            throw ValidationException::withMessages([
                'expired_in_days' => ['Masa berlaku (hari) wajib diisi.'],
            ]);
        }

        if (!is_numeric($raw)) {
            throw ValidationException::withMessages([
                'expired_in_days' => ['Masa berlaku (hari) harus berupa angka bulat.'],
            ]);
        }

        $days = (int) $raw;

        if ($days < 1) {
            throw ValidationException::withMessages([
                'expired_in_days' => ['Masa berlaku (hari) minimal 1 (tidak boleh 0).'],
            ]);
        }

        if ($days > self::MAX_EXPIRED_DAYS) {
            throw ValidationException::withMessages([
                'expired_in_days' => ["Masa berlaku (hari) maksimal " . self::MAX_EXPIRED_DAYS . " hari."],
            ]);
        }

        return $days;
    }
}
