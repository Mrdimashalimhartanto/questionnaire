<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateBrokerRequest;
use App\Services\BrokerService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

class BrokerController extends Controller
{
    public function registerBroker(Request $request, BrokerService $brokerService)
    {
        // 1) VALIDASI MANUAL (agar tidak redirect HTML)
        $validator = Validator::make($request->all(), [
            'broker_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc,dns', 'max:191', 'unique:brokers,email'],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'email.unique' => 'Email sudah terdaftar. Gunakan email lain.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'meta' => [
                    'code' => 422,
                    'status' => 'fail',
                    'message' => 'Validasi gagal',
                ],
                'errors' => $validator->errors(),
            ], 422);
        }

        // 2) NORMALISASI
        $payload = $validator->validated();
        $payload['broker_name'] = trim($payload['broker_name']);
        $payload['email'] = strtolower(trim($payload['email']));

        try {
            // 3) PROSES VIA SERVICE (di sana juga ada cek email + unique index guard)
            $broker = $brokerService->create($payload);

            return response()->json([
                'meta' => [
                    'code' => 201,
                    'status' => 'success',
                    'message' => 'Broker berhasil didaftarkan',
                ],
                'data' => [
                    'id' => $broker->id,
                    'broker_id' => $broker->broker_id,
                    'broker_name' => $broker->broker_name,
                    'email' => $broker->email,
                    'api_key' => $broker->api_key,
                    'secret_key' => $broker->secret_key,
                ],
            ], 201);

        } catch (ValidationException $e) {
            // 4) VALIDASI dari Service (email sudah ada)
            return response()->json([
                'meta' => [
                    'code' => 422,
                    'status' => 'fail',
                    'message' => 'Validasi gagal',
                ],
                'errors' => $e->errors(),
            ], 422);

        } catch (QueryException $e) {
            // 5) RACE CONDITION unique index (MySQL dup key 1062)
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return response()->json([
                    'meta' => [
                        'code' => 422,
                        'status' => 'fail',
                        'message' => 'Email sudah terdaftar.',
                    ],
                    'errors' => ['email' => ['The email has already been taken.']],
                ], 422);
            }

            Log::error('BROKER_REGISTER_QUERY_FAILED', ['message' => $e->getMessage()]);
            return response()->json([
                'meta' => [
                    'code' => 500,
                    'status' => 'error',
                    'message' => 'Terjadi kesalahan saat mendaftarkan broker.',
                ],
            ], 500);

        } catch (Throwable $e) {
            Log::error('BROKER_REGISTER_FAILED', ['message' => $e->getMessage()]);
            return response()->json([
                'meta' => [
                    'code' => 500,
                    'status' => 'error',
                    'message' => 'Terjadi kesalahan tak terduga.',
                ],
            ], 500);
        }
    }
}
