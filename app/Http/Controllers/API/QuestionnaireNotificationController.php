<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\QuestionnaireInstance;
use App\Models\QuestionnaireNotification;
use App\Models\Broker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Throwable;

class QuestionnaireNotificationController extends Controller
{
    public function notifyBroker(Request $request)
    {
        $notif = null;

        try {
            $data = $request->validate([
                'qnr_id' => 'required|string',
                'reason' => 'nullable|string',
            ]);

            $incomingQnrId = $data['qnr_id'];

            // Ambil questionnaire + eager load relasi broker & brokerQuestionnaire
            $qnr = QuestionnaireInstance::with(['broker', 'brokerQuestionnaire'])
                ->where('qnr_id', $incomingQnrId)
                ->first();

            if (!$qnr) {
                $decrypted = $this->tryDecryptQnrId($incomingQnrId);
                if ($decrypted) {
                    Log::info('Decrypted incoming qnr_id for lookup', [
                        'incoming' => $incomingQnrId,
                        'decrypted' => $decrypted
                    ]);
                    $qnr = QuestionnaireInstance::with(['broker', 'brokerQuestionnaire'])
                        ->where('qnr_id', $decrypted)
                        ->first();
                }
            }

            if (!$qnr) {
                return response()->json(['message' => 'Questionnaire not found'], 404);
            }

            $broker = $qnr->broker ?? Broker::find($qnr->broker_id);
            if (!$broker) {
                return response()->json(['message' => 'Broker not found'], 404);
            }

            // Resolve questionnaire URL (prefer brokerQuestionnaire.questionnaire_url)
            $resolvedUrl = $this->resolveQuestionnaireUrl($qnr);

            // Pesan ke broker (gunakan resolvedUrl)
            $message = "Halo " . ($broker->name ?? 'Broker') .
                ", nasabah mencoba mengakses kuesioner dengan ID {$qnr->qnr_id} namun masa berlaku sudah berakhir. " .
                "Mohon bantu lakukan reissue jika diperlukan. Link: " . ($resolvedUrl ?: '-');

            // Simpan notifikasi awal (sertakan url di meta untuk audit)
            $notif = QuestionnaireNotification::create([
                'qnr_id' => $qnr->qnr_id,
                'broker_id' => $broker->id ?? null,
                'customer_contact' => $qnr->customer_contact ?? null,
                'channel' => 'pending',
                'message' => $message,
                'status' => 'pending',
                'meta' => ['questionnaire_url_sent' => $resolvedUrl],
            ]);

            $ultramsg = config('services.ultramsg', []);
            $como = config('services.como', []);

            // Validasi config Ultramsg
            if (empty($ultramsg['base_url']) || empty($ultramsg['instance_id']) || empty($ultramsg['token'])) {
                Log::warning('Ultramsg config missing or incomplete', ['ultramsg' => $ultramsg]);
                return $this->fallbackComoEmail($broker, $qnr, $notif, $message, 'Ultramsg config missing', $resolvedUrl);
            }

            // Normalisasi nomor HP broker
            $to = $this->normalizePhone($broker->phone ?? null);
            if (!$to) {
                Log::warning('Broker phone empty or invalid', ['broker_id' => $broker->id ?? null]);
                return $this->fallbackComoEmail($broker, $qnr, $notif, $message, 'Broker phone empty', $resolvedUrl);
            }

            // Kirim via Ultramsg
            $url = rtrim($ultramsg['base_url'], '/') . '/' . $ultramsg['instance_id'] . '/messages/chat';

            try {
                $response = Http::asForm()->timeout(15)->post($url, [
                    'token' => $ultramsg['token'],
                    'to' => $to,
                    'body' => $message,
                ]);
            } catch (Throwable $e) {
                Log::warning('Ultramsg request exception, falling back', [
                    'err' => $e->getMessage(),
                    'qnr' => $qnr->qnr_id
                ]);
                $notif->update(['status' => 'failed', 'meta' => array_merge($notif->meta ?? [], ['ultramsg_error' => $e->getMessage()])]);
                return $this->fallbackComoEmail($broker, $qnr, $notif, $message, 'Ultramsg request exception', $resolvedUrl);
            }

            $resBody = $this->safeJson($response);

            if ($response->ok()) {
                $notif->update([
                    'status' => 'sent',
                    'channel' => 'whatsapp',
                    'meta' => array_merge($notif->meta ?? [], ['ultramsg_response' => $resBody]),
                    'notified_at' => Carbon::now(),
                ]);

                return response()->json([
                    'message' => 'Broker notified successfully via WhatsApp',
                    'meta' => $resBody,
                ], 200);
            }

            // Ultramsg gagal -> fallback COMO
            Log::warning('Ultramsg responded non-ok', [
                'status' => $response->status(),
                'body' => $resBody,
                'qnr' => $qnr->qnr_id,
                'broker_id' => $broker->id ?? null,
            ]);

            $notif->update([
                'status' => 'failed',
                'meta' => array_merge($notif->meta ?? [], ['ultramsg_response' => $resBody]),
            ]);

            return $this->fallbackComoEmail($broker, $qnr, $notif, $message, 'Ultramsg non-ok', $resolvedUrl);
        } catch (Throwable $e) {
            Log::error('Notify broker exception: ' . $e->getMessage(), [
                'exception' => $e,
                'qnr' => $request->input('qnr_id'),
            ]);

            if ($notif instanceof QuestionnaireNotification) {
                $notif->update([
                    'status' => 'failed',
                    'meta' => array_merge($notif->meta ?? [], ['error' => $e->getMessage()]),
                ]);
            }

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Explicit endpoint: Notify broker via COMO email only.
     * Uses existing fallbackComoEmail() helper for the actual send + audit.
     */
    public function notifyBrokerEmail(Request $request)
    {
        $notif = null;

        try {
            $data = $request->validate([
                'qnr_id' => 'required|string',
                'reason' => 'nullable|string',
            ]);

            $incomingQnrId = $data['qnr_id'];
            $reason = $data['reason'] ?? 'expired';

            // Ambil questionnaire + eager load relasi broker & brokerQuestionnaire
            $qnr = QuestionnaireInstance::with(['broker', 'brokerQuestionnaire'])
                ->where('qnr_id', $incomingQnrId)
                ->first();

            if (!$qnr) {
                $decrypted = $this->tryDecryptQnrId($incomingQnrId);
                if ($decrypted) {
                    Log::info('Decrypted incoming qnr_id for lookup (notifyBrokerEmail)', [
                        'incoming' => $incomingQnrId,
                        'decrypted' => $decrypted
                    ]);
                    $qnr = QuestionnaireInstance::with(['broker', 'brokerQuestionnaire'])
                        ->where('qnr_id', $decrypted)
                        ->first();
                }
            }

            if (!$qnr) {
                return response()->json(['message' => 'Questionnaire not found'], 404);
            }

            $broker = $qnr->broker ?? Broker::find($qnr->broker_id);
            if (!$broker) {
                return response()->json(['message' => 'Broker not found'], 404);
            }

            // Resolve questionnaire URL (prefer brokerQuestionnaire.questionnaire_url)
            $resolvedUrl = $this->resolveQuestionnaireUrl($qnr);

            // Susun pesan (untuk audit / body)
            $message = "Halo " . ($broker->name ?? 'Broker') .
                ", nasabah mencoba mengakses kuesioner dengan ID {$qnr->qnr_id} namun masa berlaku sudah berakhir. " .
                "Mohon bantu lakukan reissue jika diperlukan. Link: " . ($resolvedUrl ?: '-');

            // Simpan notifikasi awal (sertakan url di meta untuk audit)
            $notif = QuestionnaireNotification::create([
                'qnr_id' => $qnr->qnr_id,
                'broker_id' => $broker->id ?? null,
                'customer_contact' => $qnr->customer_contact ?? null,
                'channel' => 'email',
                'message' => $message,
                'status' => 'pending',
                'meta' => ['questionnaire_url_sent' => $resolvedUrl],
            ]);

            // Gunakan fallbackComoEmail helper untuk kirim via COMO
            return $this->fallbackComoEmail($broker, $qnr, $notif, $message, 'explicit_email_request', $resolvedUrl);
        } catch (Throwable $e) {
            Log::error('notifyBrokerEmail exception: ' . $e->getMessage(), [
                'exception' => $e,
                'qnr' => $request->input('qnr_id'),
            ]);

            if ($notif instanceof QuestionnaireNotification) {
                $notif->update([
                    'status' => 'failed',
                    'meta' => array_merge($notif->meta ?? [], ['error' => $e->getMessage()]),
                ]);
            }

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Resolve questionnaire URL with priority:
     * 1. brokerQuestionnaire.questionnaire_url
     * 2. questionnaire.questionnaire_url (field on qnr)
     * 3. questionnaire.questionnaireUrl (camelCase accessor)
     * 4. Generated URL using APP config base
     */
    private function resolveQuestionnaireUrl($qnr): ?string
    {
        // 1) brokerQuestionnaire relation (Filament menunjukkan ini)
        if (!empty($qnr->brokerQuestionnaire?->questionnaire_url)) {
            return $qnr->brokerQuestionnaire->questionnaire_url;
        }

        // 2) direct field on qnr
        if (!empty($qnr->questionnaire_url)) {
            return $qnr->questionnaire_url;
        }

        // 3) possible camelCase accessor or alternate field names
        if (!empty($qnr->questionnaireUrl)) {
            return $qnr->questionnaireUrl;
        }
        if (!empty($qnr->url_questionnaire)) {
            return $qnr->url_questionnaire;
        }

        // 4) fallback generate from base config + qnr_id
        $base = config('app.questionnaire_base_url')
            ?? env('APP_QUESTIONNAIRE_BASE_URL')
            ?? 'https://questionnaire-facinsurance.ciputralife.com/questionnaire';

        if (!empty($qnr->qnr_id)) {
            return rtrim($base, '/') . '/' . ltrim($qnr->qnr_id, '/');
        }

        return null;
    }

    // ==========================================
    // Helper: decrypt qnr_id terenkripsi
    // ==========================================
    private function tryDecryptQnrId(string $encrypted): ?string
    {
        $key = env('AES_SECRET_KEY');
        $iv = env('AES_SECRET_IV');

        if (empty($key) || empty($iv)) {
            Log::warning('AES key/iv missing on server env');
            return null;
        }

        try {
            $base64 = str_replace(['_', '-'], ['+', '/'], $encrypted);
            $pad = 4 - (strlen($base64) % 4);
            if ($pad > 0 && $pad < 4) {
                $base64 .= str_repeat('=', $pad);
            }

            $ciphertext = base64_decode($base64, true);
            if ($ciphertext === false) {
                return null;
            }

            $method = strlen($key) === 32 ? 'AES-256-CBC' : 'AES-128-CBC';
            $decrypted = openssl_decrypt($ciphertext, $method, $key, OPENSSL_RAW_DATA, $iv);

            return $decrypted ?: null;
        } catch (Throwable $e) {
            Log::warning('Exception during tryDecryptQnrId', ['err' => $e->getMessage()]);
            return null;
        }
    }

    // ==========================================
    // Helper: Normalisasi nomor HP broker
    // ==========================================
    private function normalizePhone(?string $phone): ?string
    {
        if (!$phone)
            return null;

        $clean = preg_replace('/[^0-9]/', '', $phone);
        if ($clean === '')
            return null;

        if (str_starts_with($clean, '0')) {
            $clean = '62' . substr($clean, 1);
        }
        if (!str_starts_with($clean, '62')) {
            $clean = '62' . $clean;
        }
        return $clean;
    }

    // ==========================================
    // Helper: Parsing JSON aman
    // ==========================================
    private function safeJson($response)
    {
        try {
            return $response->json();
        } catch (Throwable $e) {
            try {
                return ['raw' => (string) $response->body()];
            } catch (Throwable $e2) {
                return ['raw' => 'unable_to_parse_body'];
            }
        }
    }

    /**
     * Fallback ke COMO email.
     * Now receives $resolvedUrl so we send the same link.
     */
    private function fallbackComoEmail($broker, $qnr, $notif, $message, $reason = null, $resolvedUrl = null)
    {
        try {
            $como = config('services.como', []);

            if (empty($como['base_url']) || empty($como['api_key'])) {
                Log::warning('COMO config missing', ['como' => $como, 'reason' => $reason]);
                $notif?->update([
                    'status' => 'failed',
                    'meta' => array_merge($notif->meta ?? [], ['reason' => 'como config missing'])
                ]);
                return response()->json(['message' => 'Notification failed: COMO config missing'], 500);
            }

            $toEmail = $broker->email ?? null;
            if (!$toEmail) {
                Log::warning('Broker email missing for fallback', ['broker_id' => $broker->id ?? null]);
                $notif?->update([
                    'status' => 'failed',
                    'meta' => array_merge($notif->meta ?? [], ['reason' => 'broker email missing'])
                ]);
                return response()->json(['message' => 'Broker has no email for fallback notification'], 500);
            }

            // ---------- Normalize $qnr (support string, array, object/model) ----------
            $qnrModel = null;
            $qnrId = null;

            if (is_string($qnr) && !empty($qnr)) {
                // passed qnr_id directly
                $qnrId = $qnr;
                $qnrModel = QuestionnaireInstance::where('qnr_id', $qnrId)->first();
            } elseif (is_array($qnr)) {
                // payload could be ['qnr_id' => '...'] or ['qnr' => ['qnr_id' => '...']] etc.
                if (!empty($qnr['qnr_id'])) {
                    $qnrId = $qnr['qnr_id'];
                } elseif (!empty($qnr['id'])) {
                    $qnrId = $qnr['id'];
                } elseif (!empty($qnr['qnr']) && is_array($qnr['qnr']) && !empty($qnr['qnr']['qnr_id'])) {
                    $qnrId = $qnr['qnr']['qnr_id'];
                }

                if (!empty($qnrId)) {
                    $qnrModel = QuestionnaireInstance::where('qnr_id', $qnrId)->first();
                }
            } elseif (is_object($qnr)) {
                // already a model or object-like
                $qnrModel = $qnr;
                $qnrId = $qnrModel->qnr_id ?? $qnrModel->id ?? null;
            }

            // final fallback: try to extract qnr_id from notif meta or message if still missing
            $qnrId = $qnrId ?? ($notif->meta['qnr_id'] ?? null) ?? null;

            if (empty($qnrId)) {
                Log::warning('No questionnaire identifier available for fallbackComoEmail', ['qnr' => $qnr]);
            }

            // build resolvedUrl using model when possible, otherwise by id
            if (empty($resolvedUrl)) {
                if (!empty($qnrModel)) {
                    $resolvedUrl = $this->resolveQuestionnaireUrl($qnrModel);
                } elseif (!empty($qnrId)) {
                    $resolvedUrl = $this->resolveQuestionnaireUrl($qnrId);
                } else {
                    $resolvedUrl = '-';
                }
            }

            // Susun payload values (safe defaults)
            $params = $como['body_params_order'] ?? [];
            $paramValues = [
                'companyName' => $como['company_name'] ?? 'Asuransi Ciputra Indonesia',
                'subject' => $como['subject_default'] ?? 'Pengisian Questionnaire',
                'questionnaireUrl' => $resolvedUrl ?? '-',
                'createdDate' => $qnrModel ? optional($qnrModel->created_at)->format('d/m/Y H:i') : '-',
                'expiredDate' => $qnrModel ? optional($qnrModel->expired_at)->format('d/m/Y H:i') : '-',
            ];

            $payload = [
                'api_key' => $como['api_key'],
                'from' => $como['from_email'] ?? 'no-reply@ciputra-ins.co.id',
                'to' => $toEmail,
                'subject' => $como['subject_default'] ?? 'Pengisian Questionnaire',
                'template_name' => $como['template_name'] ?? 'questionnaire_template',
                'template_version' => $como['template_ver'] ?? 1,
            ];

            foreach (range(0, 5) as $i) {
                $key = $params[$i] ?? null;
                $payload["p{$i}"] = $key && isset($paramValues[$key]) ? $paramValues[$key] : '';
            }

            $url = rtrim($como['base_url'], '/') . ($como['send_email_path'] ?? '/api/v1/send/email_2');

            $payloadPreview = $payload;
            if (isset($payloadPreview['api_key'])) {
                $payloadPreview['api_key'] = '***REDACTED***';
            }

            Log::info('Sending COMO email (preview)', [
                'to' => $toEmail,
                'url' => $url,
                'payload_preview' => $payloadPreview,
                'qnr_id' => $qnrId,
                'qnr_type' => gettype($qnr),
            ]);

            try {
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $como['api_key'],
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ])->timeout(30)->post($url, $payload);
            } catch (Throwable $e) {
                Log::warning('COMO request exception', [
                    'err' => $e->getMessage(),
                    'qnr_id' => $qnrId,
                    'to' => $toEmail,
                ]);
                $notif?->update([
                    'status' => 'failed',
                    'meta' => array_merge($notif->meta ?? [], ['como_error' => $e->getMessage()]),
                ]);
                return response()->json(['message' => 'Failed to notify broker (both providers)', 'reason' => 'como_exception', 'error' => $e->getMessage()], 500);
            }

            // parse response safely
            try {
                $resBody = $response->json();
            } catch (Throwable $e) {
                $resBody = ['raw' => (string) $response->body()];
            }

            Log::info('COMO response (preview)', [
                'status' => $response->status(),
                'body_preview' => is_string($resBody) ? substr($resBody, 0, 1000) : $resBody,
                'qnr_id' => $qnrId,
                'to' => $toEmail,
            ]);

            if ($response->ok()) {
                $notif?->update([
                    'status' => 'sent',
                    'channel' => 'email',
                    'notified_at' => Carbon::now(),
                    'meta' => array_merge($notif->meta ?? [], ['como_response' => $resBody, 'como_status' => $response->status()]),
                ]);

                Log::info('COMO email sent successfully', ['to' => $toEmail, 'qnr_id' => $qnrId]);
                return response()->json([
                    'message' => 'Broker notified via COMO email fallback',
                    'meta' => $resBody,
                ], 200);
            }

            // non-ok
            Log::warning('Fallback COMO email failed', [
                'status' => $response->status(),
                'body' => $resBody,
                'payload_preview' => $payloadPreview,
                'qnr_id' => $qnrId,
            ]);

            $notif?->update([
                'status' => 'failed',
                'meta' => array_merge($notif->meta ?? [], ['como_response' => $resBody, 'como_status' => $response->status()]),
            ]);

            return response()->json([
                'message' => 'Failed to notify broker (both providers)',
                'como_status' => $response->status(),
                'como_response' => $resBody,
            ], 500);
        } catch (Throwable $e) {
            Log::error('Fallback COMO error: ' . $e->getMessage(), ['exception' => $e, 'qnr_id' => $qnrId ?? null]);
            $notif?->update(['status' => 'failed', 'meta' => array_merge($notif->meta ?? [], ['error' => $e->getMessage()])]);
            return response()->json(['message' => 'Internal server error', 'error' => $e->getMessage()], 500);
        }
    }

}
