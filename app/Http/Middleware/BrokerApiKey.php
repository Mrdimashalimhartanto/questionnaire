<?php

namespace App\Http\Middleware;

use App\Models\Broker;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BrokerApiKey
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $apiKey = $request->header('api_key') ?? $request->header('X-Api-Key');
        $secret = $request->header('secret_key') ?? $request->header('X-Secret-Key');

        if (!$apiKey || !$secret) {
            return response()->json(['message' => 'Missing API credentials'], 401);
        }

        $broker = Broker::where('api_key', $apiKey)->first();
        if (!$broker || !hash_equals($broker->secret_key, $secret)) {
            return response()->json(['message' => 'Invalid API credentials'], 401);
        }

        // injek ke request biar controller tahu siapa brokernya
        $request->attributes->set('auth_broker', $broker);
        return $next($request);
    }
}
