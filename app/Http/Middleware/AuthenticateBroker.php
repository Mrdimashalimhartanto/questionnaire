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
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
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

        // ✅ Cari broker berdasarkan email
        /** @var \App\Models\Broker|null $broker */
        $broker = Broker::where('email', $username)->first();

        // ❌ Kalau username/password salah
        if (!$broker || !Hash::check($password, (string) $broker->password)) {
            return response()->json([
                'meta' => [
                    'code' => 401,
                    'status' => 'fail',
                    'message' => 'Unauthorized',
                ],
                'errors' => [
                    'credentials' => ['Email atau password Basic Auth tidak sesuai.'],
                ]
            ], 401)->header('WWW-Authenticate', 'Basic realm="Broker API"');
        }

        // ✅ Inject broker ke request & user resolver
        $request->merge(['broker' => $broker]);
        $request->setUserResolver(fn() => $broker);

        return $next($request);
    }
}