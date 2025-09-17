<?php

namespace App\Http\Middleware;

use App\Models\Broker;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateBroker
{
    /**
     * Handle an incoming request.
     *
     * Header yang dipakai:
     * - X-Api-Key: string (unik per broker)
     * - X-Secret-Key: string (plain saat kirim; disarankan disimpan hashed di DB)
     */
    public function handle(Request $request, Closure $next): Response
    {
        $apiKey = null;
        $secretKey = null;

        // ambil fixed basic dari .env
        $fixedUser = (string) env('QUESTIONNAIRE_BASIC_USER', '');
        $fixedPass = (string) env('QUESTIONNAIRE_BASIC_PASS', '');

        // ============================
        // 1) cek Authorization: Basic
        // ============================
        if ($auth = $request->header('Authorization')) {
            if (str_starts_with($auth, 'Basic ')) {
                $decoded = base64_decode(substr($auth, 6), true);

                if (!$decoded || !str_contains($decoded, ':')) {
                    return response()->json([
                        'meta' => ['code' => 400, 'status' => 'fail', 'message' => 'Malformed Basic Auth header.'],
                        'errors' => [
                            'authorization' => ['Gunakan "Basic base64(apiKey:secretKey)" atau Basic fixed dari env.'],
                        ],
                    ], 400);
                }

                [$u, $p] = explode(':', $decoded, 2);

                // 1) Basic fixed (env)
                if ($fixedUser !== '' && hash_equals($fixedUser, $u) && hash_equals($fixedPass, $p)) {
                    // valid → biarkan apiKey/secretKey diambil dari header
                } else {
                    // 2) Basic apiKey:secretKey langsung
                    $apiKey = trim($u);
                    $secretKey = (string) $p;
                }
            }
        }

        // ==============================
        // 2) fallback ke header manual
        // ==============================
        if ($apiKey === null || $secretKey === null || $apiKey === '' || $secretKey === '') {
            $apiKey = trim((string) $request->header('X-Api-Key', $apiKey ?? ''));
            $secretKey = (string) $request->header('X-Secret-Key', $secretKey ?? '');
        }

        if ($apiKey === '' || $secretKey === '') {
            return response()->json([
                'meta' => ['code' => 401, 'status' => 'fail', 'message' => 'API credentials are required.'],
                'errors' => [
                    'headers' => [
                        'Wajib kirim Authorization Basic (fixed/env atau apiKey:secretKey) ATAU header X-Api-Key & X-Secret-Key.',
                    ],
                ],
            ], 401);
        }

        // ======================
        // 3) validasi ke broker
        // ======================
        $broker = Broker::where('api_key', $apiKey)->first();
        if (!$broker) {
            return response()->json([
                'meta' => ['code' => 401, 'status' => 'fail', 'message' => 'Unauthorized'],
                'errors' => ['credentials' => ['Api Key tidak dikenal.']],
            ], 401);
        }

        if (property_exists($broker, 'is_active') && (int) $broker->is_active !== 1) {
            return response()->json([
                'meta' => ['code' => 403, 'status' => 'fail', 'message' => 'Broker is inactive.'],
                'errors' => ['broker' => ['Status broker tidak aktif.']],
            ], 403);
        }
        if (property_exists($broker, 'revoked_at') && !is_null($broker->revoked_at)) {
            return response()->json([
                'meta' => ['code' => 403, 'status' => 'fail', 'message' => 'API credentials revoked.'],
                'errors' => ['broker' => ['Kredensial broker sudah dicabut.']],
            ], 403);
        }

        // cek secretKey
        $dbSecret = (string) ($broker->secret_key ?? '');
        $secretOk = $dbSecret !== ''
            ? (Hash::needsRehash($dbSecret)
                ? hash_equals($dbSecret, $secretKey)
                : Hash::check($secretKey, $dbSecret))
            : false;

        if (!$secretOk) {
            return response()->json([
                'meta' => ['code' => 401, 'status' => 'fail', 'message' => 'Unauthorized'],
                'errors' => ['credentials' => ['Secret Key tidak sesuai.']],
            ], 401);
        }

        // inject broker
        $request->merge(['broker' => $broker]);
        $request->setUserResolver(fn () => $broker);

        return $next($request);
    }
}