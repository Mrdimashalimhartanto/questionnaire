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
        try {
            $data = $request->validate(['qnr_id' => 'required|string', 'reason' => 'nullable|string']);
            $qnr = QuestionnaireInstance::where('qnr_id', $data['qnr_id'])->first();
            if (!$qnr)
                return response()->json(['message' => 'Questionnaire not found'], 404);

            $broker = Broker::find($qnr->broker_id);
            if (!$broker)
                return response()->json(['message' => 'Broker not found'], 404);

            $message = "Halo ... ID {$qnr->qnr_id} ...";
            $notif = QuestionnaireNotification::create([/*...*/]);

            $ultramsg = config('services.ultramsg', []);
            if (empty($ultramsg['base_url']) || empty($ultramsg['instance_id']) || empty($ultramsg['token'])) {
                Log::warning('Ultramsg config missing', ['ultramsg' => $ultramsg]);
                return $this->fallbackComoEmail($broker, $qnr, $notif, $message);
            }

            $to = $this->normalizePhone($broker->phone);
            if (!$to) {
                Log::warning('Broker phone empty', ['broker_id' => $broker->id]);
                return $this->fallbackComoEmail($broker, $qnr, $notif, $message);
            }

            $url = rtrim($ultramsg['base_url'], '/') . '/' . $ultramsg['instance_id'] . '/messages/chat';
            $response = Http::asForm()->timeout(15)->post($url, ['token' => $ultramsg['token'], 'to' => $to, 'body' => $message]);

            $resJson = null;
            try {
                $resJson = $response->json();
            } catch (\Throwable $e) {
                $resJson = ['raw' => $response->body()];
            }

            if ($response->ok()) {
                $notif->update(['status' => 'sent', 'meta' => $resJson, 'notified_at' => now()]);
                return response()->json(['message' => 'Broker notified successfully via WhatsApp', 'meta' => $resJson]);
            }

            Log::warning('Ultramsg non-ok', ['status' => $response->status(), 'body' => $resJson]);
            $notif->update(['status' => 'failed', 'meta' => ['ultramsg_response' => $resJson]]);
            return $this->fallbackComoEmail($broker, $qnr, $notif, $message);
        } catch (\Throwable $e) {
            Log::error('Notify broker exception: ' . $e->getMessage(), ['exception' => $e, 'qnr' => $request->input('qnr_id')]);
            return response()->json(['message' => config('app.debug') ? $e->getMessage() : 'Internal server error'], 500);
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
