<?php

namespace App\Http\Middleware;

use App\Helpers\ResponseFormatter;
use App\Models\QuestionnaireInstance;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class EnsureQuestionnaireNotExpired
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $id = $request->route('id') ?? $request->route('qnr_id') ?? $request->input('questionnaire_id');
        $instance = QuestionnaireInstance::find($id);

        if (!$instance) {
            // return response()->json(['status' => 'error', 'message' => 'Instance tidak ditemukan.'], 404);
            return ResponseFormatter::error('Instance tidak ditemukan.', 404);
        }

        if ($instance->expired_at && Carbon::now()->greaterThan(Carbon::parse($instance->expired_at))) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kuesioner sudah kadaluarsa.',
                'code' => 'questionnaire_expired',
                'expired_at' => $instance->expired_at,
            ], 410);
        }

        return $next($request);
    }
}
