<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateBrokerRequest;
use App\Models\Broker;
use App\Models\Questionnaire;
use App\Models\QuestionnaireInstance;
use App\Services\BrokerService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

class BrokerController extends Controller
{

    /**
     * Register broker baru.
     *
     * @OA\Post(
     *   path="/api/v1/broker/register",
     *   summary="Register Broker Baru",
     *   description="Mendaftarkan broker baru. Jika berhasil mengembalikan broker_id, api_key, dan secret_key.",
     *   tags={"Brokers"},
     *   security={{"BasicAuth": {}}, {"XApiKey": {}}, {"XSecretKey": {}}},
     *
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       type="object",
     *       required={"broker_name","email","password"},
     *       @OA\Property(property="broker_name", type="string", example="PT Contoh Broker"),
     *       @OA\Property(property="email", type="string", format="email", example="broker@example.com"),
     *       @OA\Property(property="password", type="string", format="password", example="S3cureP@ss!")
     *     )
     *   ),
     *
     *   @OA\Response(
     *     response=201,
     *     description="Broker berhasil dibuat",
     *     @OA\JsonContent(
     *       type="object",
     *       @OA\Property(property="meta", type="object",
     *         @OA\Property(property="code", type="integer", example=201),
     *         @OA\Property(property="status", type="string", example="success"),
     *         @OA\Property(property="message", type="string", example="Broker berhasil didaftarkan")
     *       ),
     *       @OA\Property(property="data", type="object",
     *         @OA\Property(property="id", type="integer", example=12),
     *         @OA\Property(property="broker_id", type="string", example="BRK-00012"),
     *         @OA\Property(property="broker_name", type="string", example="PT Contoh Broker"),
     *         @OA\Property(property="email", type="string", example="broker@example.com"),
     *         @OA\Property(property="api_key", type="string", example="ab12cd34ef56..."),
     *         @OA\Property(property="secret_key", type="string", example="d3f4a6b7c8e9...")
     *       )
     *     )
     *   ),
     *
     *   @OA\Response(
     *     response=422,
     *     description="Validasi gagal (misalnya email sudah dipakai)",
     *     @OA\JsonContent(
     *       type="object",
     *       @OA\Property(property="meta", type="object",
     *         @OA\Property(property="code", type="integer", example=422),
     *         @OA\Property(property="status", type="string", example="fail"),
     *         @OA\Property(property="message", type="string", example="Validasi gagal")
     *       ),
     *       @OA\Property(property="errors", type="object",
     *         example={
     *           "email": {"Email sudah terdaftar."},
     *           "broker_name": {"broker_name, email, dan password wajib diisi."}
     *         }
     *       )
     *     )
     *   ),
     *
     *   @OA\Response(
     *     response=500,
     *     description="Server error",
     *     @OA\JsonContent(
     *       type="object",
     *       @OA\Property(property="meta", type="object",
     *         @OA\Property(property="code", type="integer", example=500),
     *         @OA\Property(property="status", type="string", example="error"),
     *         @OA\Property(property="message", type="string", example="Terjadi kesalahan saat mendaftarkan broker.")
     *       )
     *     )
     *   )
     * )
     */


    public function registerBroker(Request $request)
    {
        try {
            // 1) VALIDASI
            $validator = Validator::make($request->all(), [
                'broker_name' => ['required', 'string', 'max:150'],
                'email' => ['required', 'email:rfc', 'max:191', 'unique:brokers,email'],
                // 'email' => ['required', 'email:rfc,dns', 'max:191', 'unique:brokers,email'],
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
            $name = trim($payload['broker_name']);
            $email = strtolower(trim($payload['email']));
            $pass = (string) $payload['password'];

            if ($name === '' || $email === '' || $pass === '') {
                return response()->json([
                    'meta' => [
                        'code' => 422,
                        'status' => 'fail',
                        'message' => 'Validasi gagal',
                    ],
                    'errors' => ['general' => ['broker_name, email, dan password wajib diisi.']],
                ], 422);
            }

            // (opsional) cepat-fail sebelum transaksi
            if (Broker::where('email', $email)->exists()) {
                return response()->json([
                    'meta' => [
                        'code' => 422,
                        'status' => 'fail',
                        'message' => 'Validasi gagal',
                    ],
                    'errors' => ['email' => ['Email sudah terdaftar.']],
                ], 422);
            }

            // 3) TRANSAKSI
            /** @var Broker $broker */
            $broker = DB::transaction(function () use ($name, $email, $pass) {
                $brokerId = $this->generateBrokerCode();          // BRK-00001, ...
                $apiKey = $this->uniqueKeyHex(32, 'api_key');   // 32 hex chars
                $secretKey = $this->uniqueKeyHex(64, 'secret_key');// 64 hex chars

                $broker = Broker::create([
                    'broker_id' => $brokerId,
                    'broker_name' => $name,
                    'email' => $email,
                    'password' => Hash::make($pass),
                    'api_key' => $apiKey,
                    'secret_key' => $secretKey,
                ]);

                if (method_exists($broker, 'assignRole')) {
                    try {
                        $broker->assignRole('Broker');
                    } catch (Throwable $e) {
                        Log::warning('ASSIGN_ROLE_BROKER_FAILED', [
                            'broker_id' => $brokerId,
                            'message' => $e->getMessage(),
                        ]);
                    }
                }

                return $broker;
            });

            // 4) SUKSES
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
            // backup untuk validasi tambahan (jika ada)
            return response()->json([
                'meta' => [
                    'code' => 422,
                    'status' => 'fail',
                    'message' => 'Validasi gagal',
                ],
                'errors' => $e->errors(),
            ], 422);

        } catch (QueryException $e) {
            // MySQL error codes
            $sqlState = (string) ($e->errorInfo[0] ?? '');
            $driverErr = (int) ($e->errorInfo[1] ?? 0);
            $msg = $e->getMessage();

            // 1062 = duplicate key → 422
            if ($driverErr === 1062) {
                return response()->json([
                    'meta' => [
                        'code' => 422,
                        'status' => 'fail',
                        'message' => 'Email sudah terdaftar.',
                    ],
                    'errors' => ['email' => ['Email sudah terdaftar.']],
                ], 422);
            }

            // 1213 = deadlock, 1205 = lock wait timeout → 409 (bisa retry)
            if ($driverErr === 1213 || $driverErr === 1205) {
                Log::warning('BROKER_REGISTER_DB_CONTENTION', [
                    'sql_state' => $sqlState,
                    'code' => $driverErr,
                    'message' => $msg,
                ]);

                return response()->json([
                    'meta' => [
                        'code' => 409,
                        'status' => 'fail',
                        'message' => 'Permintaan tidak dapat diproses saat ini. Silakan coba lagi.',
                    ],
                ], 409);
            }

            // 2002/2006 = connection issues → 503 (service unavailable)
            if ($driverErr === 2002 || $driverErr === 2006) {
                Log::error('BROKER_REGISTER_DB_CONNECTION_ISSUE', [
                    'sql_state' => $sqlState,
                    'code' => $driverErr,
                    'message' => $msg,
                ]);

                return response()->json([
                    'meta' => [
                        'code' => 503,
                        'status' => 'error',
                        'message' => 'Layanan database tidak tersedia. Coba beberapa saat lagi.',
                    ],
                ], 503);
            }

            // Default untuk QueryException lain → 409 (bukan 500)
            Log::error('BROKER_REGISTER_QUERY_FAILED', [
                'sql_state' => $sqlState,
                'code' => $driverErr,
                'message' => $msg,
            ]);

            return response()->json([
                'meta' => [
                    'code' => 409,
                    'status' => 'fail',
                    'message' => 'Pendaftaran broker gagal diproses saat ini.',
                ],
            ], 409);

        } catch (Throwable $e) {
            // Semua error tak terduga → treat as 409 agar tidak 500
            Log::error('BROKER_REGISTER_FAILED', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'meta' => [
                    'code' => 409,
                    'status' => 'fail',
                    'message' => 'Pendaftaran broker gagal diproses.',
                ],
            ], 409);
        }
    }


    /**
     * List brokers (public fields).
     *
     * Mengembalikan daftar broker tanpa menampilkan api_key maupun secret_key.
     *
     * @OA\Get(
     *   path="/api/v1/broker/list",
     *   summary="List Brokers",
     *   description="Mengambil daftar broker yang terdaftar (hanya field publik).",
     *   tags={"Brokers"},
     *   security={{"BasicAuth": {}}, {"XApiKey": {}}, {"XSecretKey": {}}},
     *
     *   @OA\Response(
     *     response=200,
     *     description="OK",
     *     @OA\JsonContent(
     *       type="array",
     *       @OA\Items(
     *         type="object",
     *         @OA\Property(property="id", type="integer", example=12),
     *         @OA\Property(property="broker_id", type="string", example="BRK-00012"),
     *         @OA\Property(property="broker_name", type="string", example="PT Contoh Broker"),
     *         @OA\Property(property="email", type="string", example="broker@example.com"),
     *         @OA\Property(property="created_at", type="string", format="date-time", example="2025-09-09T12:34:56+07:00")
     *       )
     *     )
     *   ),
     *
     *   @OA\Response(
     *     response=401,
     *     description="Unauthorized / kredensial tidak valid",
     *     @OA\JsonContent(
     *       type="object",
     *       @OA\Property(property="meta", type="object",
     *         @OA\Property(property="code", type="integer", example=401),
     *         @OA\Property(property="status", type="string", example="error"),
     *         @OA\Property(property="message", type="string", example="Unauthorized")
     *       )
     *     )
     *   )
     * )
     */

    public function listQuestionnaires()
    {
        return Broker::query()
            ->select(['id', 'broker_id', 'broker_name', 'email', 'created_at'])
            ->latest('id')
            ->get();
    }

    /**
     * Generate broker code inkremental: BRK-00001, BRK-00002, ...
     * (Pastikan ada unique index di kolom broker_id).
     */
    private function generateBrokerCode(): string
    {
        $latest = Broker::orderByDesc('id')->value('broker_id');

        if ($latest && preg_match('/^BRK-(\d{5})$/', $latest, $m)) {
            $num = (int) $m[1] + 1;
        } else {
            $num = 1;
        }

        return 'BRK-' . str_pad((string) $num, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Generate token hex unik (aman) dan pastikan unik di DB.
     * $length = jumlah karakter hex (genap).
     */
    private function uniqueKeyHex(int $length, string $column): string
    {
        do {
            $token = bin2hex(random_bytes((int) ($length / 2)));
        } while (Broker::where($column, $token)->exists());

        return $token;
    }
}
