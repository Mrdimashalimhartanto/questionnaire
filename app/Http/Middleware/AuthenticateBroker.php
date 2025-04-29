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
    public function handle(Request $request, Closure $next)
    {
        $apiKey = $request->header('X-Api-Key');
        $secretKey = $request->header('X-Secret-Key');
        
        if (!$apiKey || !$secretKey) {
            return response()->json(['message' => 'API Key and Secret Key are required'], 401);
        }
        

        $broker = Broker::where('api_key', $apiKey)
            ->where('secret_key', $secretKey)
            ->first();

        if (!$broker) {
            return response()->json(['message' => 'Invalid API credentials'], 401);
        }

        $request->merge(['broker' => $broker]); // Inject broker ke request
        return $next($request);
    }
}
