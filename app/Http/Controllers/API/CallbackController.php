<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\CallbackLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CallbackController extends Controller
{
    public function receive(Request $request)
    {
        try {
            // Simpan log ke database
            $log = CallbackLog::create([
                'external_id' => $request->input('external_id'),
                'method' => $request->method(),
                'path' => $request->path(),
                'query' => $request->query(),
                'headers' => $request->headers->all(),
                'payload' => $request->getContent(),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'response_status' => 200,
                'notes' => 'Callback received successfully',
                'status_flag' => CallbackLog::STATUS_SUCCESS,
            ]);

            Log::info('✅ Callback diterima:', $request->all());

            return response()->json([
                'success' => true,
                'message' => 'Callback processed successfully',
            ]);
        } catch (\Throwable $e) {
            Log::error('❌ Callback error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Callback failed',
            ], 500);
        }
    }
}
