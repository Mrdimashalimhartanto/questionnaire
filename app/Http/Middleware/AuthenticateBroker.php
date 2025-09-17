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
        // --- Ambil header kunci ---
        $apiKey = trim((string) $request->header('X-Api-Key', ''));
        $secretKey = (string) $request->header('X-Secret-Key', '');

        // --- Wajib ada keduanya ---
        if ($apiKey === '' || $secretKey === '') {
            return response()->json([
                'meta' => [
                    'code' => 401,
                    'status' => 'fail',
                    'message' => 'API credentials are required.',
                ],
                'errors' => [
                    'headers' => [
                        'Header X-Api-Key dan X-Secret-Key wajib dikirim.',
                    ],
                ],
            ], 401);
        }

        // --- Cari broker by api_key ---
        /** @var \App\Models\Broker|null $broker */
        $broker = Broker::query()
            ->where('api_key', $apiKey)
            ->first();

        if (!$broker) {
            return response()->json([
                'meta' => [
                    'code' => 401,
                    'status' => 'fail',
                    'message' => 'Unauthorized',
                ],
                'errors' => [
                    'credentials' => ['Api Key tidak dikenal.'],
                ],
            ], 401);
        }

        // --- Cek status aktif (opsional, sesuaikan kolom Anda) ---
        if (property_exists($broker, 'is_active') && (int) $broker->is_active !== 1) {
            return response()->json([
                'meta' => [
                    'code' => 403,
                    'status' => 'fail',
                    'message' => 'Broker is inactive.',
                ],
                'errors' => [
                    'broker' => ['Status broker tidak aktif.'],
                ],
            ], 403);
        }

        if (property_exists($broker, 'revoked_at') && !is_null($broker->revoked_at)) {
            return response()->json([
                'meta' => [
                    'code' => 403,
                    'status' => 'fail',
                    'message' => 'API credentials revoked.',
                ],
                'errors' => [
                    'broker' => ['Kredensial broker sudah dicabut.'],
                ],
            ], 403);
        }

        // --- Validasi secret key ---
        // Rekomendasi: simpan secret_key hashed di DB (mis. bcrypt).
        // Jika Anda simpan plain, ganti ke perbandingan ===.
        $dbSecret = (string) ($broker->secret_key ?? '');

        $secretOk = $dbSecret !== ''
            ? (Hash::needsRehash($dbSecret) ? hash_equals($dbSecret, $secretKey) : Hash::check($secretKey, $dbSecret))
            : false;

        // Catatan:
        // - Jika Anda PASTI simpan hashed: cukup pakai Hash::check($secretKey, $dbSecret)
        // - Jika Anda PASTI simpan plain: gunakan hash_equals($dbSecret, $secretKey)

        if (!$secretOk) {
            return response()->json([
                'meta' => [
                    'code' => 401,
                    'status' => 'fail',
                    'message' => 'Unauthorized',
                ],
                'errors' => [
                    'credentials' => ['Secret Key tidak sesuai.'],
                ],
            ], 401);
        }

        // --- Inject broker ke request & user resolver ---
        $request->merge(['broker' => $broker]);
        $request->setUserResolver(fn() => $broker);

        return $next($request);
    }
}