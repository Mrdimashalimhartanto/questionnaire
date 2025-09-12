<?php

namespace App\Http\Middleware;

use App\Models\Broker;
use Closure;
use Illuminate\Http\Request;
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
        // ✅ Ambil dari Header
        $apiKey = $request->header('X-Api-Key');
        $secretKey = $request->header('X-Secret-Key');

        // dd($apiKey);

        // ✅ Validasi jika header tidak dikirim
        if (!$apiKey || !$secretKey) {
            return response()->json([
                'code' => 401,
                'status' => 'Unauthorized',
                'message' => 'API Key and Secret Key are required',
            ], 401);
        }

        // ✅ Cari broker berdasarkan API key dan secret key
        $broker = Broker::where('api_key', $apiKey)
            ->where('secret_key', $secretKey)
            ->first();

        // ❌ Jika tidak ditemukan, balikin error
        if (!$broker) {
            return response()->json([
                'code' => 403,
                'message' => 'API Key or secret key is invalid',
            ], 403);
        }

        // ✅ FIXED: inject broker ke request dengan benar
        $request->merge(['broker' => $broker]);
        $request->setUserResolver(fn() => $broker);

        return $next($request);
    }
}