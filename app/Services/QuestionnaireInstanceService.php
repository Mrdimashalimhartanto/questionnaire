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
        // ========== debug input ==========
        Log::debug('DEBUG createFromTemplate payload (start)', [
            'delivery_method' => $data['delivery_method'] ?? null,
            'email_to' => $data['email_to'] ?? null,
            'contact_number' => $data['contact_number'] ?? null,
            'contact_whatsapp' => $data['contact_whatsapp'] ?? null,
            'phone_number' => $data['phone_number'] ?? null,
            'recipient_name' => $data['recipient_name'] ?? null,
            'external_id' => $data['external_id'] ?? null,
            'template_id' => $data['template_id'] ?? null,
        ]);

        // =========================
        // 1) Validasi expired_in_days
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
        // 4) Buat instance
        // =========================
        $expiredAt = Carbon::now(self::TZ)->addDays($days);

        // prepare questionnaire_json: merge template json + delivery meta
        $initialJson = is_array($template->questionnaire_json) ? $template->questionnaire_json : [];

        $deliveryMetaToStore = [
            'method' => $data['delivery_method'] ?? null,
            'email_to' => $data['email_to'] ?? null,
            // prefer contact_number, fallback contact_whatsapp, fallback phone_number
            'contact_whatsapp' => $data['contact_number'] ?? $data['contact_whatsapp'] ?? $data['phone_number'] ?? null,
            'recipient_name' => $data['recipient_name'] ?? null,
        ];

        $mergedJson = array_merge($initialJson, ['delivery' => $deliveryMetaToStore]);

        $instance = QuestionnaireInstance::create([
            'template_id' => $template->questionnaire_id,
            'external_id' => $data['external_id'],
            'broker_id' => $broker->id,
            'questionnaire_name' => $template->questionnaire_name,
            'questionnaire_description' => $template->questionnaire_description,
            'questionnaire_json' => $mergedJson,
            'callback_url' => $data['callback_url'] ?? null,
            'redirect_url' => $data['redirect_url'] ?? null,
            // simpan phone_number jika ada (safe jika kolom ada)
            'phone_number' => $data['contact_number'] ?? $data['contact_whatsapp'] ?? $data['phone_number'] ?? null,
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
        // 7) Notifikasi email (COMO) — best-effort
        // =========================
        $notification = [
            'channel' => 'email_como',
            'sent' => false,
            'to' => $data['email_to'] ?? null,
            'activity_id' => null,
            'stat_code' => null,
            'remark' => null,
        ];

        if (!empty($data['email_to'])) {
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

                Log::info('✅ Email questionnaire terkirim via COMO', [
                    'email_to' => $data['email_to'],
                    'url' => $accessUrl,
                    'expired_at' => $expiredAt->toIso8601String(),
                ]);

                // simpan meta ke questionnaire_json (safe)
                try {
                    $jq = $instance->questionnaire_json ?? [];
                    $jq['send_meta']['email'] = [
                        'to' => $data['email_to'],
                        'activity_id' => $sendRes['activityId'] ?? null,
                        'stat_code' => $sendRes['statCode'] ?? null,
                        'remark' => $sendRes['remark'] ?? null,
                        'expired_at' => $expiredAt->toIso8601String(),
                    ];
                    $instance->update(['questionnaire_json' => $jq]);
                } catch (\Throwable $ignore) {
                    Log::warning('Gagal simpan send_meta.email ke questionnaire_json', ['instance_id' => $instance->id, 'err' => $ignore->getMessage()]);
                }
            } catch (\Throwable $ex) {
                Log::error('❌ Gagal kirim email via COMO', [
                    'email_to' => $data['email_to'] ?? null,
                    'url' => $accessUrl,
                    'error' => $ex->getMessage(),
                ]);
                $notification['remark'] = $ex->getMessage();
            }
        }

        // =========================
        // 8) Kirim WhatsApp (best-effort)
        //    ambil nomor dari contact_number/contact_whatsapp/phone_number/instance.json.delivery
        // =========================
        $phoneCandidate = $data['contact_number'] ?? $data['contact_whatsapp'] ?? $data['phone_number'] ?? data_get($instance->questionnaire_json, 'delivery.contact_whatsapp');

        Log::debug('DEBUG WA phone candidate', ['candidate' => $phoneCandidate]);

        if (!empty($phoneCandidate)) {
            // normalisasi via helper (with fallback)
            try {
                $normalized = \App\Helpers\PhoneHelper::normalizeInternational($phoneCandidate);
            } catch (\Throwable $e) {
                $s = preg_replace('/[^0-9]/', '', (string) $phoneCandidate);
                if (str_starts_with($s, '0')) {
                    $s = '62' . substr($s, 1);
                }
                $normalized = $s;
            }

            Log::debug('DEBUG WA normalized', ['raw' => $phoneCandidate, 'normalized' => $normalized]);

            if (!empty($normalized)) {
                try {
                    /** @var \App\Services\Whatsapp\WhatsappClient $wa */
                    $wa = app(\App\Services\Whatsapp\WhatsappClient::class);

                    $waMessage = "Halo" . (!empty($data['recipient_name']) ? " " . $data['recipient_name'] : "") .
                        ",\nSilakan mengisi Questionnaire Anda melalui link berikut:\n\n{$accessUrl}\n\nBerlaku sampai: {$expiredAt->format('d-m-Y H:i')} WIB.";

                    Log::debug('DEBUG WA sendMessage call', ['to' => $normalized, 'message_preview' => mb_strimwidth($waMessage, 0, 200, '...')]);

                    $waRes = $wa->sendMessage($normalized, $waMessage);

                    Log::debug('DEBUG WA sendMessage result', ['result' => $waRes]);

                    if (!empty($waRes['ok'])) {
                        // persist WA send_meta into questionnaire_json
                        try {
                            $jq = $instance->questionnaire_json ?? [];
                            $jq['send_meta']['wa'] = [
                                'phone' => $normalized,
                                'response' => $waRes['response'] ?? ($waRes['body'] ?? $waRes),
                                'status' => $waRes['status'] ?? null,
                                'sent_at' => now(self::TZ)->toIso8601String(),
                            ];
                            $instance->update(['questionnaire_json' => $jq]);
                        } catch (\Throwable $ignore) {
                            Log::warning('Gagal simpan send_meta.wa ke questionnaire_json', ['instance_id' => $instance->id, 'err' => $ignore->getMessage()]);
                        }

                        Log::info('✅ WA questionnaire terkirim', [
                            'phone' => $normalized,
                            'response' => $waRes,
                            'url' => $accessUrl,
                        ]);
                    } else {
                        Log::error('❌ Gagal kirim WA (provider response/ok=false)', [
                            'phone' => $normalized,
                            'result' => $waRes,
                        ]);

                        // simpan result ke questionnaire_json
                        try {
                            $jq = $instance->questionnaire_json ?? [];
                            $jq['send_meta']['wa'] = [
                                'phone' => $normalized,
                                'response' => $waRes,
                                'status' => $waRes['status'] ?? null,
                                'sent_at' => now(self::TZ)->toIso8601String(),
                            ];
                            $instance->update(['questionnaire_json' => $jq]);
                        } catch (\Throwable $ignore) {
                            Log::warning('Gagal simpan send_meta.wa (error) ke questionnaire_json', ['instance_id' => $instance->id]);
                        }
                    }
                } catch (\Throwable $ex) {
                    Log::error('❌ Exception kirim WA questionnaire', [
                        'phone' => $normalized,
                        'url' => $accessUrl,
                        'error' => $ex->getMessage(),
                    ]);

                    // simpan exception message
                    try {
                        $jq = $instance->questionnaire_json ?? [];
                        $jq['send_meta']['wa'] = [
                            'phone' => $normalized,
                            'error' => $ex->getMessage(),
                            'sent_at' => now(self::TZ)->toIso8601String(),
                        ];
                        $instance->update(['questionnaire_json' => $jq]);
                    } catch (\Throwable $ignore) {
                        Log::warning('Gagal simpan send_meta.wa (exception) ke questionnaire_json', ['instance_id' => $instance->id]);
                    }
                }
            } else {
                Log::warning('Nomor WA tidak valid setelah normalisasi', ['raw' => $phoneCandidate]);
            }
        } else {
            Log::debug('Tidak ada nomor WA untuk dikirim', ['instance_id' => $instance->id]);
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
