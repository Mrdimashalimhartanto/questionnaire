<?php

namespace App\Http\Controllers;

use App\Models\CallbackLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class CallbackController extends Controller
{
    // replay window in seconds (5 minutes)
    private const TIMESTAMP_WINDOW = 300;

    /**
     * API endpoint to receive callbacks from questionnaire.
     * Route: POST|GET /api/callback/receive
     */
    public function receive(Request $request)
    {
        // --- HMAC verification (early exit on failure) ---
        $secret = config('services.callback.secret');

        // If secret is configured, enforce verification. If not configured, warn and continue.
        if (!empty($secret)) {
            $receivedSig = (string) $request->header('X-Callback-Signature', '');
            $timestamp = (string) $request->header('X-Callback-Timestamp', '');

            if ($receivedSig === '' || $timestamp === '') {
                Log::warning('Callback rejected: missing signature or timestamp', [
                    'ip' => $request->ip(),
                    'path' => $request->path(),
                ]);
                return response()->json(['error' => 'missing signature or timestamp'], 400);
            }

            // timestamp window check
            $now = time();
            $ts = (int) $timestamp;
            if (abs($now - $ts) > self::TIMESTAMP_WINDOW) {
                Log::warning('Callback rejected: timestamp outside allowed window', [
                    'now' => $now,
                    'ts' => $ts,
                    'ip' => $request->ip(),
                ]);
                return response()->json(['error' => 'invalid timestamp'], 400);
            }

            // compute expected signature (must match sender algorithm: timestamp . '.' . rawBody)
            $rawBody = (string) $request->getContent();
            $expected = hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);

            if (!hash_equals($expected, $receivedSig)) {
                // log but do not store full expected/received to avoid leaking secrets in logs
                Log::warning('Callback rejected: invalid signature', [
                    'ip' => $request->ip(),
                    'path' => $request->path(),
                ]);
                return response()->json(['error' => 'invalid signature'], 401);
            }

            // simple replay protection: mark signature as used for window length
            try {
                $cacheKey = 'callback_sig_used:' . sha1($receivedSig);
                if (Cache::has($cacheKey)) {
                    Log::warning('Callback rejected: replayed signature', [
                        'ip' => $request->ip(),
                        'path' => $request->path(),
                    ]);
                    return response()->json(['error' => 'replayed signature'], 400);
                }
                Cache::put($cacheKey, true, self::TIMESTAMP_WINDOW);
            } catch (\Throwable $e) {
                // don't fail the whole flow on cache errors, just warn
                Log::warning('Cache error during replay-protection', ['error' => $e->getMessage()]);
            }
        } else {
            Log::warning('Callback secret missing in config; skipping HMAC verification.');
        }

        // --- proceed to record the callback ---
        // external_id may come from query/body
        $externalId = (string) $request->input('external_id', $request->query('external_id', null));

        // If external_id still empty, try parse from JSON body (defensive)
        if (empty($externalId)) {
            $raw = (string) $request->getContent();
            if (!empty($raw)) {
                $decoded = json_decode($raw, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $externalId = isset($decoded['external_id']) ? (string) $decoded['external_id'] : $externalId;
                }
            }
        }

        // Collect headers in readable form
        $headers = collect($request->headers->all())->mapWithKeys(function ($v, $k) {
            return [$k => is_array($v) && count($v) === 1 ? $v[0] : $v];
        })->toArray();

        // Determine payload (raw body preferred)
        $rawBody = (string) $request->getContent();
        $payload = null;
        if ($rawBody !== '') {
            $payload = $rawBody;
        } elseif ($request->all()) {
            $payload = json_encode($request->all());
        }

        try {
            $log = CallbackLog::create([
                'external_id' => $externalId ?: null,
                'method' => $request->method(),
                'path' => $request->path(),
                'query' => $request->query() ? json_encode($request->query()) : null,
                'headers' => json_encode($headers),
                'payload' => $payload,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'response_status' => 200,
                'notes' => null,
            ]);
        } catch (\Throwable $e) {
            // If DB fails, still return success to caller but log error for debug
            Log::error('Failed to write callback log', [
                'error' => $e->getMessage(),
                'external_id' => $externalId,
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'meta' => ['code' => 500, 'status' => 'error', 'message' => 'failed to persist callback'],
            ], 500);
        }

        // Respond quickly with something questionnaire expects
        return response()->json([
            'meta' => [
                'code' => 200,
                'status' => 'ok',
                'message' => 'Callback received',
            ],
            'data' => [
                'log_id' => $log->id,
            ],
        ], 200);
    }

    /**
     * Admin: list logs (web)
     */
    public function index(Request $request)
    {
        $q = $request->input('q');
        $external = $request->input('external_id');

        $query = CallbackLog::query()->orderByDesc('created_at');

        if ($q) {
            $query->where(function ($sub) use ($q) {
                $sub->where('payload', 'like', "%{$q}%")
                    ->orWhere('headers', 'like', "%{$q}%")
                    ->orWhere('external_id', 'like', "%{$q}%");
            });
        }

        if ($external) {
            $query->where('external_id', $external);
        }

        $logs = $query->paginate(25)->withQueryString();

        return view('callback.index', compact('logs', 'q', 'external'));
    }

    /**
     * Admin: show single log detail
     */
    public function show($external_id)
    {
        $log = CallbackLog::where('external_id', $external_id)->firstOrFail();
        return view('callback.show', compact('log'));
    }


    /**
     * Optional: clear logs (protected)
     */
    public function clear()
    {
        CallbackLog::truncate();
        return redirect()->route('callback.index')->with('status', 'All callback logs cleared.');
    }
}
