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
        // 1) VALIDASI manual (biar JSON, tidak redirect)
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
        $name = trim($payload['broker_name']);
        $email = strtolower(trim($payload['email']));
        $pass = (string) $payload['password'];

        // 3) Validasi ringan (defensive)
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

        // 4) Validasi aplikasi: hindari hit DB berat (exists cepat)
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

        try {
            // 5) Transaksi pembuatan broker
            /** @var \App\Models\Broker $broker */
            $broker = DB::transaction(function () use ($name, $email, $pass) {
                $brokerId = $this->generateBrokerCode();           // BRK-00001, ...
                $apiKey = $this->uniqueKeyHex(32, 'api_key');   // 32 hex chars
                $secretKey = $this->uniqueKeyHex(64, 'secret_key'); // 64 hex chars

                $broker = Broker::create([
                    'broker_id' => $brokerId,
                    'broker_name' => $name,
                    'email' => $email,
                    'password' => Hash::make($pass),
                    'api_key' => $apiKey,
                    'secret_key' => $secretKey,
                ]);

                // (opsional) assign role "Broker"
                if (method_exists($broker, 'assignRole')) {
                    try {
                        $broker->assignRole('Broker');
                    } catch (Throwable $e) {
                        // jangan gagalkan pendaftaran hanya karena role gagal
                        Log::warning('ASSIGN_ROLE_BROKER_FAILED', ['message' => $e->getMessage()]);
                    }
                }

                return $broker;
            });

            // 6) Response sukses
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
            // validasi tambahan (seandainya ada) — jarang kejadian karena kita handle sendiri
            return response()->json([
                'meta' => [
                    'code' => 422,
                    'status' => 'fail',
                    'message' => 'Validasi gagal',
                ],
                'errors' => $e->errors(),
            ], 422);

        } catch (QueryException $e) {
            // Guard race condition (unique index dup key 1062)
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


    // /**
    //  * List broker (public fields).
    //  *
    //  * @OA\Get(
    //  *   path="/api/v1/broker/list",
    //  *   summary="List Brokers",
    //  *   description="Mengembalikan daftar broker tanpa api_key/secret_key.",
    //  *   tags={"Brokers"},
    //  *   security={{"BasicAuth": {}}, {"XApiKey": {}}, {"XSecretKey": {}}},
    //  *
    //  *   @OA\Response(
    //  *     response=200,
    //  *     description="OK",
    //  *     @OA\JsonContent(
    //  *       type="array",
    //  *       @OA\Items(
    //  *         type="object",
    //  *         @OA\Property(property="id", type="integer", example=12),
    //  *         @OA\Property(property="broker_id", type="string", example="BRK-00012"),
    //  *         @OA\Property(property="broker_name", type="string", example="PT Contoh Broker"),
    //  *         @OA\Property(property="email", type="string", example="broker@example.com"),
    //  *         @OA\Property(property="created_at", type="string", format="date-time", example="2025-09-09T12:34:56+07:00")
    //  *       )
    //  *     )
    //  *   )
    //  * )
    //  */

    // public function list()
    // {
    //     return Broker::query()
    //         ->select(['id', 'broker_id', 'broker_name', 'email', 'created_at'])
    //         ->latest('id')
    //         ->get();
    // }

    /**
     * GET /api/v1/broker/questionnaire-broker
     * Headers: X-Api-Key, X-Secret-Key
     * Query:
     *   q        : string (pencarian pada title/code/description)
     *   status   : in[draft,published,archived,active,inactive] (sesuaikan enum kamu)
     *   sort     : in[latest,oldest]
     *   per_page : int 1..100 (default 15)
     */

    public function listQuestionnaires(Request $request)
    {
        /** @var \App\Models\Broker $broker */
        $broker = $request->attributes->get('broker');

        try {
            $validated = Validator::make($request->all(), [
                'q' => ['nullable', 'string'],
                'status' => ['nullable', 'string', 'in:draft,published,archived,active,inactive'],
                'sort' => ['nullable', 'in:latest,oldest'],
                'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            ])->validate();

            $query = Questionnaire::query()
                ->select('questionnaires.*')
                ->join('broker_questionnaires as bq', 'bq.questionnaire_id', '=', 'questionnaires.id')
                ->where('bq.broker_id', $broker->id);

            if (!empty($validated['q'])) {
                $q = trim($validated['q']);
                $query->where(function ($sub) use ($q) {
                    $sub->where('questionnaires.title', 'like', "%{$q}%")
                        ->orWhere('questionnaires.code', 'like', "%{$q}%")
                        ->orWhere('questionnaires.description', 'like', "%{$q}%");
                });
            }

            if (!empty($validated['status'])) {
                $query->where('questionnaires.status', $validated['status']);
            }

            $sort = $validated['sort'] ?? 'latest';
            if ($sort === 'oldest') {
                $query->orderBy('questionnaires.updated_at', 'asc');
            } else {
                $query->orderBy('questionnaires.updated_at', 'desc');
            }

            $perPage = (int) ($validated['per_page'] ?? 15);
            $paginated = $query->paginate($perPage)->appends($validated);

            return response()->json([
                'meta' => [
                    'code' => 200,
                    'status' => 'success',
                    'message' => 'List questionnaires by broker',
                    'pagination' => [
                        'total' => $paginated->total(),
                        'per_page' => $paginated->perPage(),
                        'current_page' => $paginated->currentPage(),
                        'last_page' => $paginated->lastPage(),
                    ],
                ],
                'data' => $paginated->items(),
            ], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'meta' => [
                    'code' => 422,
                    'status' => 'fail',
                    'message' => 'Validation failed',
                ],
                'errors' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            // log sesuai helper kamu bila perlu
            return response()->json([
                'meta' => [
                    'code' => 500,
                    'status' => 'error',
                    'message' => 'Internal server error',
                ],
            ], 500);
        }
    }

    /**
     * (Opsional) Kalau objek yang mau dilist adalah instances milik broker.
     * Pastikan ada kolom questionnaire_instances.broker_id.
     */
    public function listQuestionnaireInstances(Request $request)
    {
        $broker = $request->attributes->get('broker');

        $validated = Validator::make($request->all(), [
            'q' => ['nullable', 'string'],
            'status' => ['nullable', 'string'], // sesuaikan enum status instance
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'sort' => ['nullable', 'in:latest,oldest'],
        ])->validate();

        $query = QuestionnaireInstance::query()
            ->where('broker_id', $broker->id);

        if (!empty($validated['q'])) {
            $q = trim($validated['q']);
            $query->where(function ($sub) use ($q) {
                $sub->where('qnr_code', 'like', "%{$q}%")
                    ->orWhere('external_id', 'like', "%{$q}%");
            });
        }

        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        $sort = $validated['sort'] ?? 'latest';
        $sort === 'oldest'
            ? $query->orderBy('updated_at', 'asc')
            : $query->orderBy('updated_at', 'desc');

        $perPage = (int) ($validated['per_page'] ?? 15);
        $paginated = $query->paginate($perPage)->appends($validated);

        return response()->json([
            'meta' => [
                'code' => 200,
                'status' => 'success',
                'message' => 'List questionnaire instances by broker',
                'pagination' => [
                    'total' => $paginated->total(),
                    'per_page' => $paginated->perPage(),
                    'current_page' => $paginated->currentPage(),
                    'last_page' => $paginated->lastPage(),
                ],
            ],
            'data' => $paginated->items(),
        ], 200);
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
