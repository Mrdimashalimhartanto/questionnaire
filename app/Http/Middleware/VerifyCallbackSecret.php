<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyCallbackSecret
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $provided = $request->header('X-Callback-Secret');
        $expected = config('app.callback_secret');

        if (!$expected || !hash_equals((string) $expected, (string) $provided)) {
            return response()->json(['message' => 'Unauthorized callback'], 401);
        }

        return $next($request);
    }
}
