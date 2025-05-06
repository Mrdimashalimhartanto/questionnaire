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

        // ✅ Validasi jika header tidak dikirim
        if (!$apiKey || !$secretKey) {
            return response()->json([
                'message' => 'API Key and Secret Key are required',
                'code' => 401
            ], 401);
        }

        // ✅ Cari broker berdasarkan API key dan secret key
        $broker = Broker::where('api_key', $apiKey)
            ->where('secret_key', $secretKey)
            ->first();

        // ❌ Jika tidak ditemukan, balikin error
        if (!$broker) {
            return response()->json([
                'message' => 'Invalid API credentials',
                'code' => 401
            ], 401);
        }

        // ✅ Jika valid, inject data broker ke request
        $request->merge(['broker' => $broker]);

        return $next($request);
    }
}
