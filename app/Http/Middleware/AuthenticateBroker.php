<?php

namespace App\Http\Middleware;

use App\Models\Broker;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateBroker
{
    public function handle(Request $request, Closure $next): Response
    {
        $auth = $request->header('Authorization');

        // ✅ Harus ada Authorization: Basic ...
        if (!$auth || !str_starts_with($auth, 'Basic ')) {
            return response()->json([
                'meta' => [
                    'code' => 401,
                    'status' => 'fail',
                    'message' => 'Basic Auth credentials are required.',
                ],
                'errors' => [
                    'authorization' => ['Authorization header dengan Basic Auth wajib dikirim.'],
                ]
            ], 401)->header('WWW-Authenticate', 'Basic realm="Broker API"');
        }

        // ✅ Decode "Basic base64(username:password)"
        $decoded = base64_decode(substr($auth, 6), true);
        if (!$decoded || !str_contains($decoded, ':')) {
            return response()->json([
                'meta' => [
                    'code' => 400,
                    'status' => 'fail',
                    'message' => 'Malformed Basic Auth header.',
                ],
                'errors' => [
                    'authorization' => ['Format Authorization tidak valid. Harus "Basic base64(username:password)".'],
                ]
            ], 400);
        }

        [$username, $password] = explode(':', $decoded, 2);

        // ✅ Override username jadi fixed email
        $fixedEmail = 'facinsurances@testing.com';
        if ($username !== $fixedEmail) {
            return response()->json([
                'meta' => [
                    'code' => 401,
                    'status' => 'fail',
                    'message' => 'Unauthorized',
                ],
                'errors' => [
                    'credentials' => ['Username Basic Auth harus pakai email fixed.'],
                ]
            ], 401);
        }

        // ✅ Cari user fixed (misalnya disimpan di brokers table juga)
        $fixedUser = Broker::where('email', $fixedEmail)->first();
        if (!$fixedUser || !Hash::check($password, (string) $fixedUser->password)) {
            return response()->json([
                'meta' => [
                    'code' => 401,
                    'status' => 'fail',
                    'message' => 'Unauthorized',
                ],
                'errors' => [
                    'credentials' => ['Email fixed atau password Basic Auth tidak sesuai.'],
                ]
            ], 401);
        }

        // =======================
        // 🔑 Validasi pakai Headers
        // =======================
        $apiKey = $request->header('X-Api-Key');
        $secretKey = $request->header('X-Secret-Key');

        if (!$apiKey || !$secretKey) {
            return response()->json([
                'meta' => [
                    'code' => 401,
                    'status' => 'fail',
                    'message' => 'X-Api-Key & X-Secret-Key wajib dikirim.',
                ]
            ], 401);
        }

        /** @var \App\Models\Broker|null $broker */
        $broker = Broker::where('api_key', $apiKey)
            ->where('secret_key', $secretKey)
            ->first();

        if (!$broker) {
            return response()->json([
                'meta' => [
                    'code' => 401,
                    'status' => 'fail',
                    'message' => 'Unauthorized',
                ],
                'errors' => [
                    'credentials' => ['Api Key atau Secret Key tidak valid.'],
                ]
            ], 401);
        }

        // ✅ Inject broker ke request
        $request->merge(['broker' => $broker]);
        $request->setUserResolver(fn() => $broker);

        return $next($request);
    }
}
