<?php

namespace App\Http\Controllers\Api\V1;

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

            $qnr = QuestionnaireInstance::where('qnr_id', $data['qnr_id'])->first();
            if (!$qnr) {
                return response()->json(['message' => 'Questionnaire not found'], 404);
            }

            $broker = $qnr->broker ?? Broker::find($qnr->broker_id);
            if (!$broker) {
                return response()->json(['message' => 'Broker not found'], 404);
            }

            $message = "Halo " . ($broker->name ?? 'Broker') . ", nasabah mencoba mengakses kuesioner dengan ID {$qnr->qnr_id} namun masa berlaku sudah berakhir. Mohon bantu lakukan reissue jika diperlukan. Link: " . ($qnr->public_url ?? '-');

            // create notification record (initial)
            $notif = QuestionnaireNotification::create([
                'qnr_id' => $qnr->qnr_id,
                'broker_id' => $broker->id ?? null,
                'customer_contact' => $qnr->customer_contact ?? null,
                'channel' => 'pending',
                'message' => $message,
                'status' => 'pending',
                'meta' => null,
            ]);

            // load services config
            $ultramsg = config('services.ultramsg', []);
            $como = config('services.como', []);

            // Validate UltraMsg config
            if (empty($ultramsg['base_url']) || empty($ultramsg['instance_id']) || empty($ultramsg['token'])) {
                Log::warning('Ultramsg config missing or incomplete', ['ultramsg' => $ultramsg]);
                return $this->fallbackComoEmail($broker, $qnr, $notif, $message, 'Ultramsg config missing');
            }

            // Normalize phone
            $to = $this->normalizePhone($broker->phone ?? null);
            if (!$to) {
                Log::warning('Broker phone empty or invalid', ['broker_id' => $broker->id ?? null, 'phone' => $broker->phone ?? null]);
                return $this->fallbackComoEmail($broker, $qnr, $notif, $message, 'Broker phone empty');
            }

            // Build UltraMsg URL
            $url = rtrim($ultramsg['base_url'], '/') . '/' . $ultramsg['instance_id'] . '/messages/chat';

            // Send to UltraMsg (form-encoded)
            $response = Http::asForm()->timeout(15)->post($url, [
                'token' => $ultramsg['token'],
                'to' => $to,
                'body' => $message,
            ]);

            // parse response safely
            $resBody = null;
            try {
                $resBody = $response->json();
            } catch (Throwable $e) {
                $resBody = ['raw' => $response->body()];
            }

            if ($response->ok()) {
                $notif->update([
                    'status' => 'sent',
                    'channel' => 'whatsapp',
                    'meta' => $resBody,
                    'notified_at' => Carbon::now(),
                ]);

                return response()->json([
                    'message' => 'Broker notified successfully via WhatsApp',
                    'meta' => $resBody,
                ], 200);
            }

            // UltraMsg returned non-ok
            Log::warning('Ultramsg responded non-ok', [
                'status' => $response->status(),
                'body' => $resBody,
                'qnr' => $qnr->qnr_id,
                'broker_id' => $broker->id ?? null,
            ]);

            $notif->update([
                'status' => 'failed',
                'meta' => ['ultramsg_response' => $resBody],
            ]);

            // fallback to COMO email
            return $this->fallbackComoEmail($broker, $qnr, $notif, $message, 'Ultramsg non-ok');
        } catch (Throwable $e) {
            Log::error('Notify broker exception: ' . $e->getMessage(), [
                'exception' => $e,
                'qnr' => $request->input('qnr_id'),
            ]);

            if ($notif instanceof QuestionnaireNotification) {
                try {
                    $notif->update([
                        'status' => 'failed',
                        'meta' => array_merge($notif->meta ?? [], ['error' => $e->getMessage()]),
                    ]);
                } catch (Throwable $_) {
                    // ignore update failure
                }
            }

            $msg = config('app.debug') ? $e->getMessage() : 'Internal server error';
            return response()->json(['message' => $msg], 500);
        }
    }

    // ==========================================
    // Helper: Normalisasi nomor WA (62 format)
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
    // Fallback: Kirim email via COMO
    // ==========================================
    private function fallbackComoEmail($broker, $qnr, $notif, $message, $reason = null)
    {
        try {
            $como = config('services.como', []);

            // basic validation
            if (empty($como['base_url']) || empty($como['api_key'])) {
                Log::warning('COMO config missing', ['como' => $como, 'reason' => $reason]);
                if ($notif instanceof QuestionnaireNotification) {
                    $notif->update(['status' => 'failed', 'meta' => ['reason' => $reason, 'como' => $como]]);
                }
                return response()->json(['message' => 'Notification failed: provider config missing'], 500);
            }

            // ensure broker has email
            $toEmail = $broker->email ?? null;
            if (!$toEmail) {
                Log::warning('Broker email missing for fallback', ['broker_id' => $broker->id ?? null]);
                if ($notif instanceof QuestionnaireNotification) {
                    $notif->update(['status' => 'failed', 'meta' => ['reason' => $reason, 'error' => 'broker email missing']]);
                }
                return response()->json(['message' => 'Broker has no email for fallback notification'], 500);
            }

            $bodyOrder = $como['body_params_order'] ?? [];

            $payload = [
                'api_key' => $como['api_key'],
                'from' => $como['from_email'] ?? null,
                'to' => $toEmail,
                'subject' => $como['subject_default'] ?? 'Notifikasi Kuesioner',
                'template_name' => $como['template_name'] ?? null,
                'template_version' => $como['template_ver'] ?? null,
            ];

            // fill p0..pN according to mapping (safe fallback)
            foreach ($bodyOrder as $idx => $key) {
                $payload["p{$idx}"] = match ($key) {
                    'companyName' => $como['company_name'] ?? '',
                    'subject' => $payload['subject'],
                    'questionnaireUrl' => $qnr->public_url ?? '-',
                    'createdDate' => optional($qnr->created_at)->format('d/m/Y H:i'),
                    'expiredDate' => optional($qnr->expired_at)->format('d/m/Y H:i'),
                    default => ($como['company_name'] ?? ''),
                };
            }

            $url = rtrim($como['base_url'], '/') . ($como['send_email_path'] ?? '/api/v1/send/email_2');

            $response = Http::post($url, $payload);

            $resBody = null;
            try {
                $resBody = $response->json();
            } catch (Throwable $e) {
                $resBody = ['raw' => $response->body()];
            }

            if ($response->ok()) {
                if ($notif instanceof QuestionnaireNotification) {
                    $notif->update([
                        'status' => 'sent',
                        'channel' => 'email',
                        'notified_at' => Carbon::now(),
                        'meta' => $resBody,
                    ]);
                }

                return response()->json(['message' => 'Broker notified via email fallback', 'meta' => $resBody], 200);
            }

            Log::warning('Fallback COMO email failed', ['status' => $response->status(), 'body' => $resBody]);
            if ($notif instanceof QuestionnaireNotification) {
                $notif->update(['status' => 'failed', 'meta' => ['como_response' => $resBody]]);
            }

            return response()->json(['message' => 'Failed to notify broker (both providers)'], 500);
        } catch (Throwable $e) {
            Log::error('Fallback COMO error: ' . $e->getMessage(), ['exception' => $e]);

            if ($notif instanceof QuestionnaireNotification) {
                try {
                    $notif->update(['status' => 'failed', 'meta' => ['error' => $e->getMessage()]]);
                } catch (Throwable $_) {
                    // ignore
                }
            }

            return response()->json(['message' => config('app.debug') ? $e->getMessage() : 'Internal server error'], 500);
        }
    }
}
