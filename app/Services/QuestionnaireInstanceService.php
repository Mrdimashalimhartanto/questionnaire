<?php

namespace App\Services;

use App\Models\BrokerQuestionnaire;
use App\Models\Questionnaire;
use App\Models\QuestionnaireInstance;
use App\Helpers\MaskHelper;
use App\Helpers\QuestionnaireHelper;
use App\Helpers\LogHelper;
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
            'phone_number' => $data['phone_number'],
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

        // Send WhatsApp
        try {
            $whatsappResponse = QuestionnaireHelper::sendWhatsAppLink(
                phoneNumber: $data['phone_number'],
                link: $accessUrl,
                name: $template->questionnaire_name
            );

            Log::info('✅ WhatsApp berhasil dikirim via UltraMsg', [
                'phone' => $data['phone_number'],
                'link' => $accessUrl,
                'response' => $whatsappResponse
            ]);
        } catch (\Throwable $waEx) {
            Log::error('❌ Gagal kirim WhatsApp via UltraMsg', [
                'phone' => $data['phone_number'],
                'link' => $accessUrl,
                'error' => $waEx->getMessage()
            ]);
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
        ];
    }
}
