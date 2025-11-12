<?php

namespace App\Http\Controllers\API;

use Illuminate\Htt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Controller;

class HealthCheckController extends Controller
{
    private function checkDb()
    {
        try {
            DB::connection()->getPdo();
            return 'connected';
        } catch (\Throwable $e) {
            Log::error('[Health] DB fail: ' . $e->getMessage());
            return 'disconnected';
        }
    }

    private function checkCache()
    {
        try {
            $key = 'healthcheck_' . uniqid();
            Cache::put($key, 'ok', 5);
            $ok = Cache::get($key) === 'ok';
            return $ok ? 'ok' : 'fail';
        } catch (\Throwable $e) {
            Log::error('[Health] Cache fail: ' . $e->getMessage());
            return 'fail';
        }
    }

    private function checkStorage()
    {
        try {
            $disk = config('filesystems.default', 'local');
            $testPath = 'healthcheck_' . uniqid() . '.txt';
            Storage::disk($disk)->put($testPath, 'ok');
            $ok = Storage::disk($disk)->exists($testPath);
            Storage::disk($disk)->delete($testPath);
            return $ok ? 'ok' : 'fail';
        } catch (\Throwable $e) {
            Log::error('[Health] Storage fail: ' . $e->getMessage());
            return 'fail';
        }
    }

    private function basePayload(array $extra = []): array
    {
        return array_merge([
            'status' => 'ok',
            'app_name' => config('app.name'),
            'environment' => config('app.env'),
            'version' => 'v1.0.0',
            'server_time' => now()->toDateTimeString(),
            'database' => $this->checkDb(),
            'cache' => $this->checkCache(),
            'storage' => $this->checkStorage(),
        ], $extra);
    }

    // ===== General =====
    public function index()
    {
        return response()->json($this->basePayload(), 200);
    }

    public function ping()
    {
        return response()->json([
            'status' => 'success',
            'message' => 'pong',
            'timestamp' => now()->toDateTimeString(),
        ]);
    }

    // ===== Per-scope =====
    public function public()
    {
        return response()->json($this->basePayload([
            'scope' => 'public',
            'routes' => [
                'GET /api/v1/questionnaire-instances/{qnr_id}',
                'POST /api/v1/create-answers',
                'POST /api/v1/questionnaire-instance/{qnr_id}/reissue',
                'GET /api/v1/questionnaire-instances/{qnr_id}/status',
                'POST /api/v1/register/broker',
                'GET /api/v1/questionnaire-templates',
                'GET /api/v1/questionnaire-templates/by-code/{template_id}',
                'GET /api/v1/questionnaire-templates/{idOrCode}',
                'GET /api/v1/generator/pdf/download/{qnr_id}',
                'POST /api/v1/questionnaire/notify-broker',
                'POST /api/v1/questionnaire/notify-broker-email',
            ],
        ]));
    }

    public function broker(Request $request)
    {
        // Di-protect oleh middleware broker.basic (X-Api-Key & X-Secret-Key)
        return response()->json($this->basePayload([
            'scope' => 'broker',
            'auth' => 'broker.basic',
            'routes' => [
                'POST /api/v1/questionnaire/create',
                'GET  /api/v1/broker/questionnaire-broker',
                'GET  /api/v1/broker/list',
                'POST /api/v1/cancel-questionnaire/cancel/{qnr_id}',
                'GET  /api/v1/status-questionnaire/status/{qnr_id}',
                'GET  /api/v1/questionnaire-answer/search/{qnr_id}',
            ],
        ]));
    }

    public function admin()
    {
        // Di-protect oleh auth.basic
        return response()->json($this->basePayload([
            'scope' => 'admin',
            'auth' => 'auth.basic',
            'routes' => [
                'POST /api/v1/generator/pdf',
            ],
        ]));
    }

    public function callbacks()
    {
        return response()->json($this->basePayload([
            'scope' => 'callbacks',
            'routes' => [
                'POST /api/v1/callback/receive',
            ],
        ]));
    }

    public function ocr()
    {
        return response()->json($this->basePayload([
            'scope' => 'ocr',
            'routes' => [
                'POST /api/v1/ocr/ktp',
            ],
        ]));
    }
}
