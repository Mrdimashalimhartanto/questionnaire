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

            // Cari questionnaire
            $qnr = QuestionnaireInstance::where('qnr_id', $incomingQnrId)->first();

            if (!$qnr) {
                $decrypted = $this->tryDecryptQnrId($incomingQnrId);
                if ($decrypted) {
                    Log::info('Decrypted incoming qnr_id for lookup', ['incoming' => $incomingQnrId, 'decrypted' => $decrypted]);
                    $qnr = QuestionnaireInstance::where('qnr_id', $decrypted)->first();
                }
            }

            if (!$qnr) {
                return response()->json(['message' => 'Questionnaire not found'], 404);
            }

            $broker = $qnr->broker ?? Broker::find($qnr->broker_id);
            if (!$broker) {
                return response()->json(['message' => 'Broker not found'], 404);
            }

            // Pesan yang dikirim ke broker
            $message = "Halo " . ($broker->name ?? 'Broker') .
                ", nasabah mencoba mengakses kuesioner dengan ID {$qnr->qnr_id} namun masa berlaku sudah berakhir. " .
                "Mohon bantu lakukan reissue jika diperlukan. Link: " . ($qnr->public_url ?? '-');

            // Catat notifikasi awal
            $notif = QuestionnaireNotification::create([
                'qnr_id' => $qnr->qnr_id,
                'broker_id' => $broker->id ?? null,
                'customer_contact' => $qnr->customer_contact ?? null,
                'channel' => 'pending',
                'message' => $message,
                'status' => 'pending',
                'meta' => null,
            ]);

            $ultramsg = config('services.ultramsg', []);
            $como = config('services.como', []);

            // Validasi config Ultramsg
            if (empty($ultramsg['base_url']) || empty($ultramsg['instance_id']) || empty($ultramsg['token'])) {
                Log::warning('Ultramsg config missing or incomplete', ['ultramsg' => $ultramsg]);
                return $this->fallbackComoEmail($broker, $qnr, $notif, $message, 'Ultramsg config missing');
            }

            // Normalisasi nomor telepon
            $to = $this->normalizePhone($broker->phone ?? null);
            if (!$to) {
                Log::warning('Broker phone empty or invalid', ['broker_id' => $broker->id ?? null, 'phone' => $broker->phone ?? null]);
                return $this->fallbackComoEmail($broker, $qnr, $notif, $message, 'Broker phone empty');
            }

            // Kirim via Ultramsg
            $url = rtrim($ultramsg['base_url'], '/') . '/' . $ultramsg['instance_id'] . '/messages/chat';

            $response = Http::asForm()->timeout(15)->post($url, [
                'token' => $ultramsg['token'],
                'to' => $to,
                'body' => $message,
            ]);

            $resBody = $this->safeJson($response);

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

            // Ultramsg gagal -> fallback ke COMO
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

            return $this->fallbackComoEmail($broker, $qnr, $notif, $message, 'Ultramsg non-ok');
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

    // ==========================================
    // Helper untuk decrypt qnr_id terenkripsi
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
            return ['raw' => $response->body()];
        }
    }

    // ==========================================
    // Fallback ke COMO (tanpa Authorization)
    // ==========================================
    private function fallbackComoEmail($broker, $qnr, $notif, $message, $reason = null)
    {
        try {
            $como = config('services.como', []);

            if (empty($como['base_url']) || empty($como['api_key'])) {
                Log::warning('COMO config missing', ['como' => $como, 'reason' => $reason]);
                $notif?->update(['status' => 'failed', 'meta' => ['reason' => 'como config missing']]);
                return response()->json(['message' => 'Notification failed: COMO config missing'], 500);
            }

            $toEmail = $broker->email ?? null;
            if (!$toEmail) {
                Log::warning('Broker email missing for fallback', ['broker_id' => $broker->id ?? null]);
                $notif?->update(['status' => 'failed', 'meta' => ['reason' => 'broker email missing']]);
                return response()->json(['message' => 'Broker has no email for fallback notification'], 500);
            }

            // Susun payload sesuai urutan body_params_order (p0..p5)
            $params = $como['body_params_order'] ?? [];
            $paramValues = [
                'companyName' => $como['company_name'] ?? 'Asuransi Ciputra Indonesia',
                'subject' => $como['subject_default'] ?? 'Pengisian Questionnaire',
                'questionnaireUrl' => $qnr->public_url ?? '-',
                'createdDate' => optional($qnr->created_at)->format('d/m/Y H:i'),
                'expiredDate' => optional($qnr->expired_at)->format('d/m/Y H:i'),
            ];

            // Map p0..p5 secara dinamis
            $payload = [
                'api_key' => $como['api_key'],
                'from' => $como['from_email'] ?? 'no-reply@ciputra-ins.co.id',
                'to' => $toEmail,
                'subject' => $como['subject_default'] ?? 'Pengisian Questionnaire',
                'template_name' => $como['template_name'] ?? 'questionnaire_template',
                'template_version' => $como['template_ver'] ?? 1,
            ];

            // isi p0..p5 sesuai order
            foreach (range(0, 5) as $i) {
                $key = $params[$i] ?? null;
                $payload["p{$i}"] = $key && isset($paramValues[$key]) ? $paramValues[$key] : '';
            }

            $url = rtrim($como['base_url'], '/') . ($como['send_email_path'] ?? '/api/v1/send/email_2');

            // Kirim request tanpa Authorization
            $response = Http::timeout(15)
                ->asForm() // COMO biasanya terima x-www-form-urlencoded
                ->post($url, $payload);

            $resBody = $this->safeJson($response);

            if ($response->ok()) {
                $notif?->update([
                    'status' => 'sent',
                    'channel' => 'email',
                    'notified_at' => Carbon::now(),
                    'meta' => $resBody,
                ]);

                Log::info('COMO email sent successfully', ['to' => $toEmail, 'response' => $resBody]);
                return response()->json([
                    'message' => 'Broker notified via COMO email fallback',
                    'meta' => $resBody,
                ], 200);
            }

            // Kalau gagal
            Log::warning('Fallback COMO email failed', [
                'status' => $response->status(),
                'body' => $resBody,
                'payload' => $payload,
            ]);

            $notif?->update(['status' => 'failed', 'meta' => ['como_response' => $resBody]]);
            return response()->json(['message' => 'Failed to notify broker (both providers)'], 500);

        } catch (Throwable $e) {
            Log::error('Fallback COMO error: ' . $e->getMessage(), ['exception' => $e]);
            $notif?->update(['status' => 'failed', 'meta' => ['error' => $e->getMessage()]]);
            return response()->json(['message' => 'Internal server error'], 500);
        }
    }
}
