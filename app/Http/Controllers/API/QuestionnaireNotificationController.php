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

class QuestionnaireNotificationController extends Controller
{
    public function notifyBroker(Request $request)
    {
        $data = $request->validate([
            'qnr_id' => 'required|string',
            'reason' => 'nullable|string',
        ]);

        // ==============================
        // 1️⃣ Ambil data questionnaire
        // ==============================
        $qnr = QuestionnaireInstance::where('qnr_id', $data['qnr_id'])->first();
        if (!$qnr) {
            return response()->json(['message' => 'Questionnaire not found'], 404);
        }

        $broker = Broker::find($qnr->broker_id);
        if (!$broker) {
            return response()->json(['message' => 'Broker not found'], 404);
        }

        // ==============================
        // 2️⃣ Siapkan pesan WA
        // ==============================
        $message = sprintf(
            "Halo %s, nasabah mencoba mengakses kuesioner dengan ID %s namun masa berlaku sudah berakhir. Mohon bantu lakukan reissue jika diperlukan.\n\nLink: %s\n\nTerima kasih 🙏",
            $broker->name ?? 'Broker',
            $qnr->qnr_id,
            $qnr->public_url ?? '-'
        );

        // ==============================
        // 3️⃣ Simpan notifikasi di DB
        // ==============================
        $notif = QuestionnaireNotification::create([
            'qnr_id' => $qnr->qnr_id,
            'broker_id' => $broker->id,
            'customer_contact' => $qnr->customer_contact ?? null,
            'channel' => 'whatsapp',
            'message' => $message,
            'status' => 'pending',
        ]);

        // ==============================
        // 4️⃣ Kirim via UltraMsg (WhatsApp)
        // ==============================
        try {
            $ultramsg = config('services.ultramsg');
            $url = rtrim($ultramsg['base_url'], '/') . '/' . $ultramsg['instance_id'] . '/messages/chat';
            $token = $ultramsg['token'];

            $response = Http::asForm()
                ->withHeaders(['Content-Type' => 'application/x-www-form-urlencoded'])
                ->post($url, [
                    'token' => $token,
                    'to' => $this->normalizePhone($broker->phone),
                    'body' => $message,
                ]);

            $resJson = $response->json();
            if ($response->ok() && isset($resJson['sent']) && $resJson['sent'] === true) {
                $notif->update([
                    'status' => 'sent',
                    'notified_at' => Carbon::now(),
                    'meta' => $resJson,
                ]);

                return response()->json([
                    'message' => 'Broker notified successfully via WhatsApp',
                ]);
            }

            // fallback to COMO email
            $notif->update([
                'status' => 'failed',
                'meta' => ['ultramsg_response' => $resJson],
            ]);

            return $this->fallbackComoEmail($broker, $qnr, $notif, $message);
        } catch (\Throwable $e) {
            Log::error('Notify broker via UltraMsg failed: ' . $e->getMessage(), [
                'qnr_id' => $qnr->qnr_id,
            ]);

            $notif->update(['status' => 'failed', 'meta' => ['error' => $e->getMessage()]]);
            return $this->fallbackComoEmail($broker, $qnr, $notif, $message);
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
        if (str_starts_with($clean, '0')) {
            $clean = '62' . substr($clean, 1);
        }
        if (!str_starts_with($clean, '62')) {
            $clean = '62' . $clean;
        }
        return $clean;
    }

    // ==========================================
    // 5️⃣ Fallback: Kirim email via COMO
    // ==========================================
    private function fallbackComoEmail($broker, $qnr, $notif, $message)
    {
        try {
            $como = config('services.como');
            $bodyOrder = $como['body_params_order'] ?? [];

            $payload = [
                'api_key' => $como['api_key'],
                'from' => $como['from_email'],
                'to' => $broker->email,
                'subject' => 'Notifikasi Kuesioner Tidak Berlaku',
                'template_name' => $como['template_name'],
                'template_version' => $como['template_ver'],
            ];

            // isi p0..p5 sesuai order body_params_order
            foreach ($bodyOrder as $idx => $key) {
                $payload["p{$idx}"] = match ($key) {
                    'companyName' => $como['company_name'],
                    'subject' => 'Notifikasi Kuesioner Tidak Berlaku',
                    'questionnaireUrl' => $qnr->public_url ?? '-',
                    'createdDate' => optional($qnr->created_at)->format('d/m/Y H:i'),
                    'expiredDate' => optional($qnr->expired_at)->format('d/m/Y H:i'),
                    default => $como['company_name'],
                };
            }

            $url = rtrim($como['base_url'], '/') . $como['send_email_path'];
            $response = Http::post($url, $payload);

            if ($response->ok()) {
                $notif->update([
                    'status' => 'sent',
                    'channel' => 'email',
                    'notified_at' => Carbon::now(),
                    'meta' => $response->json(),
                ]);

                return response()->json([
                    'message' => 'Broker notified via email fallback',
                ]);
            }

            Log::warning('Fallback COMO email failed', ['response' => $response->body()]);
            $notif->update([
                'status' => 'failed',
                'meta' => ['como_response' => $response->body()],
            ]);
            return response()->json(['message' => 'Failed to notify broker'], 500);
        } catch (\Throwable $e) {
            Log::error('Fallback COMO error: ' . $e->getMessage());
            $notif->update(['status' => 'failed', 'meta' => ['error' => $e->getMessage()]]);
            return response()->json(['message' => 'Internal server error'], 500);
        }
    }
}
