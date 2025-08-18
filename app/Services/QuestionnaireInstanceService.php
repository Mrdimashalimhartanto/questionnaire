<?php

namespace App\Services;

use App\Models\BrokerQuestionnaire;
use App\Models\Questionnaire;
use App\Models\QuestionnaireInstance;
use App\Helpers\MaskHelper;
use App\Helpers\QuestionnaireHelper;
use App\Helpers\LogHelper;
use App\Services\Como\ComoEmailClient;
use Exception;
use Illuminate\Support\Facades\Log;

class QuestionnaireInstanceService
{
    public function createFromTemplate(array $data, $broker)
    {
        $template = Questionnaire::where('questionnaire_id', $data['template_id'])->firstOrFail();

        $existingInstances = QuestionnaireInstance::where('external_id', $data['external_id'])->get();

        $alreadyAnswered = $existingInstances->contains(function ($instance) use ($broker) {
            return ($instance->broker_id === null || $instance->broker_id == $broker->id)
                && $instance->is_answered === true;
        });

        if ($alreadyAnswered) {
            throw new Exception("External ID ini sudah digunakan dan questionnaire-nya sudah dijawab.");
        }

        $hasDuplicate = $existingInstances->contains(fn($instance) => ($instance->broker_id === null || $instance->broker_id == $broker->id));

        if ($hasDuplicate) {
            throw new Exception("External ID sudah pernah digunakan untuk pembuatan questionnaire.");
        }

        $expiredInDays = $data['expired_in_days'] ?? 7;
        $instance = QuestionnaireInstance::create([
            'template_id' => $template->questionnaire_id,
            'external_id' => $data['external_id'],
            'broker_id' => $broker->id,
            'questionnaire_name' => $template->questionnaire_name,
            'questionnaire_description' => $template->questionnaire_description,
            'questionnaire_json' => $template->questionnaire_json,
            'callback_url' => $data['callback_url'] ?? null,
            'redirect_url' => $data['redirect_url'] ?? null,
            'phone_number' => null,
            'is_answered' => false,
            'expired_at' => now()->addDays($expiredInDays),
        ]);

        if (empty($instance->qnr_id)) {
            throw new Exception("QNR ID kosong setelah create instance.");
        }

        $maskedQnrId = MaskHelper::encodeQnrId($instance->qnr_id);
        $frontendUrl = env('FRONTEND_URL');
        if (empty($frontendUrl)) {
            throw new Exception("FRONTEND_URL tidak ditemukan di .env");
        }

        $accessUrl = "{$frontendUrl}/questionnaire/{$maskedQnrId}";

        BrokerQuestionnaire::create([
            'qnr_id' => $instance->qnr_id,
            'broker_id' => $broker->id,
            'external_id' => $data['external_id'],
            'question_template_code' => $template->questionnaire_id,
            'questionnaire_url' => $accessUrl,
            'callback_url' => $data['callback_url'] ?? null,
            'redirect_url' => $data['redirect_url'] ?? null,
        ]);

        /**
         * =========================
         * Kirim EMAIL via COMO
         * =========================
         * Expect input baru: $data['email_to'] (sudah divalidasi di FormRequest).
         * Header Authorization: apikey <token> di-handle oleh ComoEmailClient.
         * Body params mengikuti template COMO kamu (sudah diset di service).
         */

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

            $sendRes = $como->sendQuestionnaireEmail(
                toEmail: $data['email_to'],
                questionnaireUrl: $accessUrl,
                subject: 'Pengisian Questionnaire' // opsional
            );

            // susun info untuk dikembalikan ke controller
            $notification = [
                'channel' => 'email_como',
                'sent' => (bool) ($sendRes['ok'] ?? true),
                'to' => $data['email_to'],
                'activity_id' => $sendRes['activityId'] ?? null,
                'stat_code' => $sendRes['statCode'] ?? '00',
                'remark' => $sendRes['remark'] ?? 'OK',
            ];

            // simpan jejak (jika kolom tersedia)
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
                Log::warning('send_channel/send_meta tidak tersimpan (kolom mungkin tidak ada).', [
                    'instance_id' => $instance->id,
                    'error' => $ignore->getMessage(),
                ]);
            }

            Log::info('✅ Email questionnaire terkirim via COMO', [
                'email_to' => $data['email_to'],
                'questionnaire' => $template->questionnaire_name,
                'url' => $accessUrl,
                'como_activity_id' => $sendRes['activityId'] ?? null,
                'stat_code' => $sendRes['statCode'] ?? null,
                'remark' => $sendRes['remark'] ?? null,
            ]);
        } catch (\Throwable $ex) {
            // Jangan gagalkan pembuatan instance hanya karena email gagal.
            Log::error('❌ Gagal kirim email via COMO', [
                'email_to' => $data['email_to'] ?? null,
                'url' => $accessUrl,
                'error' => $ex->getMessage(),
            ]);
            $notification['remark'] = $ex->getMessage();
        }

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

            // >>>>> blok baru supaya terlihat di response API
            'notification' => $notification,
        ];

        // Send WhatsApp
        // try {
        //     $whatsappResponse = QuestionnaireHelper::sendWhatsAppLink(
        //         phoneNumber: $data['phone_number'],
        //         link: $accessUrl,
        //         name: $template->questionnaire_name
        //     );

        //     Log::info('✅ WhatsApp berhasil dikirim via UltraMsg', [
        //         'phone' => $data['phone_number'],
        //         'link' => $accessUrl,
        //         'response' => $whatsappResponse
        //     ]);
        // } catch (\Throwable $waEx) {
        //     Log::error('❌ Gagal kirim WhatsApp via UltraMsg', [
        //         'phone' => $data['phone_number'],
        //         'link' => $accessUrl,
        //         'error' => $waEx->getMessage()
        //     ]);
        // }

        // return [
        //     'id' => $instance->id,
        //     'external_id' => $data['external_id'],
        //     'qnr_id' => $instance->qnr_id,
        //     'broker_id' => $broker->id,
        //     'question_template_code' => $template->questionnaire_id,
        //     'questionnaire_url' => $accessUrl,
        //     'callback_url' => $data['callback_url'] ?? null,
        //     'redirect_url' => $data['redirect_url'] ?? null,
        //     'expired_at' => $instance->expired_at->toDateTimeString(),
        // ];
    }
}
