<?php

namespace App\Http\Middleware;

use App\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class LogExpiredAttempt
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    /**
     * Handle an incoming request.
     * Expect route has {qnr_id} param or request contains qnr_id.
     */
    public function handle(Request $request, Closure $next)
    {
        $qnrId = $request->route('qnr_id') ?? $request->input('qnr_id');
        if (!$qnrId) {
            // nothing to audit here -> pass through
            return $next($request);
        }

        // fetch questionnaire instance (adjust model + fields)
        $instance = DB::table('questionnaire_instances')->where('qnr_id', $qnrId)->first();

        // if instance not found -> still log attempt as 'blocked' & let the controller decide
        if (!$instance) {
            AuditLogger::log($qnrId, 'access', [
                'status' => 'blocked',
                'reason' => 'not_found',
                'payload' => ['query' => $request->all()],
                'route' => $request->path(),
            ], $request);

            return $next($request);
        }

        // Determine if expired: support either status or expired_at
        $isExpired = false;
        if (isset($instance->status) && in_array($instance->status, ['expired', 'closed'])) {
            $isExpired = true;
        } elseif (isset($instance->expired_at) && $instance->expired_at !== null) {
            $isExpired = (strtotime($instance->expired_at) <= time());
        }

        if ($isExpired) {
            // Log attempt and block further handling (or you may allow read-only view)
            AuditLogger::log($qnrId, $request->isMethod('post') ? 'submit' : 'access', [
                'user_id' => $request->user()?->id ?? null,
                'broker_id' => $request->header('X-Broker-Id') ?? null,
                'status' => 'blocked',
                'reason' => 'expired',
                'payload' => ['inputs' => $request->except(['password', 'ktp_image', 'file'])],
                'route' => $request->path(),
            ], $request);

            // Respond: 410 Gone is appropriate for expired resource
            return response()->json([
                'message' => 'Questionnaire has expired.',
                'qnr_id' => $qnrId,
                'status' => 'expired'
            ], 410);
        }

        // not expired -> continue but optionally log allowed access
        AuditLogger::log($qnrId, $request->isMethod('post') ? 'submit' : 'access', [
            'user_id' => $request->user()?->id ?? null,
            'broker_id' => $request->header('X-Broker-Id') ?? null,
            'status' => 'allowed',
            'reason' => null,
            'payload' => ['query' => $request->except(['password', 'ktp_image', 'file'])],
            'route' => $request->path(),
        ], $request);

        return $next($request);
    }
}
