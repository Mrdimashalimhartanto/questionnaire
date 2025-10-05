<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseFormatter;
use App\Http\Requests\CancelQuestionnaireRequest;
use App\Http\Requests\SubmitAnswerRequest;
use App\Http\Requests\SubmitQuestionnaireRequest;
use App\Models\CallbackLog;
use App\Models\QuestionnaireInstance;
use App\Services\AnswerService;
use App\Services\AuditLogger;
use App\Services\Questionnaire\QuestionnaireCancellationService;
use App\Services\Questionnaire\QuestionnaireInstanceService;
use App\Services\Questionnaire\QuestionnaireStatusService;
use App\Services\Questionnaire\QuestionnaireSubmissionService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class QuestionnaireInstanceController extends Controller
{

    /**
     * Submit sebagian jawaban untuk sebuah QNR (endpoint internal/opsional).
     *
     * @OA\Post(
     *   path="/api/v1/questionnaire-instances/{qnr_id}/answers",
     *   summary="Submit partial answers for a questionnaire instance",
     *   description="Menyimpan jawaban parsial untuk suatu instance (opsional jika dipakai oleh frontend internal).",
     *   tags={"Questionnaire Instances"},
     *   security={{"BasicAuth": {}},{"XApiKey": {}},{"XSecretKey": {}}},
     *   @OA\Parameter(
     *     name="qnr_id", in="path", required=true,
     *     description="QNR ID instance questionnaire",
     *     @OA\Schema(type="string", example="QNR-20240909-00001")
     *   ),
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       type="object",
     *       required={"answers"},
     *       @OA\Property(
     *         property="answers",
     *         type="object",
     *         additionalProperties=true,
     *         example={"q_1":"Ya","q_2":"Tidak","q_3":"2024-09-01"}
     *       )
     *     )
     *   ),
     *   @OA\Response(
     *     response=200, description="OK",
     *     @OA\JsonContent(
     *       type="object",
     *       @OA\Property(property="status", type="string", example="success"),
     *       @OA\Property(property="message", type="string", example="Berhasil menyimpan jawaban"),
     *       @OA\Property(property="data", type="object", additionalProperties=true)
     *     )
     *   ),
     *   @OA\Response(
     *     response=422, description="Validation Error",
     *     @OA\JsonContent(
     *       type="object",
     *       @OA\Property(property="status", type="string", example="error"),
     *       @OA\Property(property="message", type="string", example="The given data was invalid."),
     *       @OA\Property(property="errors", type="object", additionalProperties=true)
     *     )
     *   )
     * )
     */
    public function submitAnswer(SubmitAnswerRequest $request, string $qnr_id, AnswerService $answerService)
    {
        $answers = $request->validatedAnswer();
        $instance = $answerService->saveAnswers($qnr_id, $answers);
        return ResponseFormatter::success($instance, 'Berhasil menyimpan jawaban');
    }

    // TODO: submit yang digunakan oleh frontend untuk jawab questionnaire nya

    /**
     * Submit jawaban final questionnaire (digunakan oleh frontend).
     *
     * @OA\Post(
     *   path="/api/v1/create-answers",
     *   summary="Submit questionnaire answers (final)",
     *   description="Simpan jawaban final, kirim callback bila configured, dan kembalikan data jawaban.",
     *   tags={"Questionnaire Instances"},
     *   security={{"BasicAuth": {}},{"XApiKey": {}},{"XSecretKey": {}}},
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       type="object",
     *       required={"qnr_id","answers_json"},
     *       @OA\Property(property="qnr_id", type="string", example="QNR-20240909-00001"),
     *       @OA\Property(
     *         property="answers_json",
     *         type="object",
     *         additionalProperties=true,
     *         example={"q_1":"Ya","q_2":"Tidak","alamat":{"jalan":"Jln. Mawar No.1"}}
     *       )
     *     )
     *   ),
     *   @OA\Response(
     *     response=201, description="Created",
     *     @OA\JsonContent(
     *       type="object",
     *       @OA\Property(property="status", type="string", example="success"),
     *       @OA\Property(property="message", type="string", example="Jawaban berhasil disimpan"),
     *       @OA\Property(property="data", type="object", additionalProperties=true)
     *     )
     *   ),
     *   @OA\Response(
     *     response=422, description="Validation Error",
     *     @OA\JsonContent(
     *       type="object",
     *       @OA\Property(property="status", type="string", example="error"),
     *       @OA\Property(property="message", type="string", example="Validasi gagal"),
     *       @OA\Property(property="errors", type="object", additionalProperties=true)
     *     )
     *   ),
     *   @OA\Response(
     *     response=500, description="Server Error",
     *     @OA\JsonContent(
     *       type="object",
     *       @OA\Property(property="status", type="string", example="error"),
     *       @OA\Property(property="message", type="string", example="Something went wrong")
     *     )
     *   )
     * )
     */

    public function submitQuestionnaire(SubmitQuestionnaireRequest $request, QuestionnaireSubmissionService $service)
    {
        try {
            // Ambil qnr_id dari request dulu (service mungkin belum dipanggil)
            $qnrIdFromRequest = data_get($request->validated(), 'qnr_id', $request->input('qnr_id'));

            // Ambil instance dulu untuk cek expired sebelum menyimpan
            $instance = null;
            if ($qnrIdFromRequest) {
                $instance = QuestionnaireInstance::where('qnr_id', $qnrIdFromRequest)->first();
            }

            // Jika instance ada dan sudah expired -> update status + blokir submit
            if ($instance && $instance->expired_at && now()->greaterThan($instance->expired_at)) {
                if ($instance->status !== 'expired') {
                    $instance->update([
                        'status' => 'expired',
                        'expired_reason' => 'auto_marked_on_submit',
                    ]);
                }

                AuditLogger::log(
                    $qnrIdFromRequest ?? ($request->input('qnr_id') ?? 'unknown'),
                    'submit',
                    [
                        'status' => 'blocked',
                        'reason' => 'expired',
                        'user_id' => optional(auth()->user())->id,
                        'broker_id' => $request->header('X-Broker-Id') ?? null,
                        'payload' => $request->except(['password', 'ktp_image', 'file']),
                        'route' => $request->path(),
                    ],
                    $request
                );

                return response()->json([
                    'status' => 'error',
                    'message' => 'Kuesioner sudah kedaluwarsa, jawaban tidak dapat disubmit.',
                ], 403);
            }

            // 1) Simpan jawaban (service submit)
            $answer = $service->submit($request->validated());

            // 2) Ambil instance by qnr_id (kalau belum ada)
            $qnrId = data_get($answer, 'qnr_id', $qnrIdFromRequest ?? $request->input('qnr_id'));
            if (!$instance) {
                $instance = QuestionnaireInstance::where('qnr_id', $qnrId)->first();
            }

            // Log: submit allowed
            AuditLogger::log(
                $qnrId ?? ($request->input('qnr_id') ?? 'unknown'),
                'submit',
                [
                    'status' => 'allowed',
                    'reason' => 'submitted_success',
                    'user_id' => optional(auth()->user())->id,
                    'broker_id' => $request->header('X-Broker-Id') ?? null,
                    'payload' => [
                        'answers_count' => is_array(data_get($answer, 'answers', [])) ? count(data_get($answer, 'answers', [])) : null,
                        'summary' => is_array($answer) ? 'array_answer' : 'model_answer',
                    ],
                    'route' => $request->path(),
                ],
                $request
            );

            // 3) Siapkan payload minimal untuk callback
            $payload = [
                'qnr_id' => $qnrId,
                'external_id' => optional($instance)->external_id,
                'template_id' => optional($instance)->question_template_code ?? optional($instance)->template_id,
                'is_answered' => true,
                'status' => 'answered',
                'submitted_at' => now()->toIso8601String(),
                'answers_json' => data_get($answer, 'answers_json', data_get($answer, 'answers', [])),
            ];

            // 4) Kirim callback kalau instance & URL ada
            // 4) Kirim callback kalau instance & URL ada
            if ($instance && $instance->callback_url) {
                try {
                    $res = Http::withHeaders([
                        'X-Callback-Secret' => config('app.callback_secret'),
                    ])
                        ->asJson()
                        ->timeout(10)
                        ->post($instance->callback_url, $payload);

                    if ($res->successful()) {
                        @$instance->update(['delivery_status' => 'sent', 'delivered_at' => now()]);

                        AuditLogger::log(
                            $qnrId,
                            'callback',
                            [
                                'status' => 'allowed',
                                'reason' => 'callback_sent',
                                'user_id' => optional(auth()->user())->id,
                                'broker_id' => $request->header('X-Broker-Id') ?? null,
                                'payload' => ['http_status' => $res->status()],
                                'route' => $request->path(),
                            ],
                            $request
                        );

                        // 🔥 Simpan ke CallbackLog
                        CallbackLog::create([
                            'external_id' => $instance->external_id,
                            'method' => 'POST',
                            'path' => $instance->callback_url,
                            'query' => request()->query(),
                            'headers' => ['X-Callback-Secret' => config('app.callback_secret')],
                            'payload' => $payload,
                            'ip' => $request->ip(),
                            'user_agent' => $request->userAgent(),
                            'response_status' => $res->status(),
                            'notes' => 'Callback berhasil dikirim',
                            'status_flag' => CallbackLog::STATUS_SUCCESS,
                        ]);
                    } else {
                        @$instance->update([
                            'delivery_status' => 'failed',
                            'delivery_last_error' => 'HTTP ' . $res->status() . ' | ' . $res->body(),
                        ]);
                        Log::error('Callback failed: ' . $res->status() . ' | ' . $res->body());

                        AuditLogger::log(
                            $qnrId,
                            'callback',
                            [
                                'status' => 'blocked',
                                'reason' => 'callback_http_error',
                                'user_id' => optional(auth()->user())->id,
                                'broker_id' => $request->header('X-Broker-Id') ?? null,
                                'payload' => ['http_status' => $res->status(), 'body' => substr($res->body(), 0, 1000)],
                                'route' => $request->path(),
                            ],
                            $request
                        );

                        // 🔥 Simpan ke CallbackLog
                        CallbackLog::create([
                            'external_id' => $instance->external_id,
                            'method' => 'POST',
                            'path' => $instance->callback_url,
                            'query' => request()->query(),
                            'headers' => ['X-Callback-Secret' => config('app.callback_secret')],
                            'payload' => $payload,
                            'ip' => $request->ip(),
                            'user_agent' => $request->userAgent(),
                            'response_status' => $res->status(),
                            'notes' => 'Callback gagal: ' . substr($res->body(), 0, 500),
                            'status_flag' => CallbackLog::STATUS_FAILED,
                        ]);
                    }
                } catch (\Throwable $e) {
                    Log::error('Callback error: ' . $e->getMessage());
                    @$instance->update(['delivery_status' => 'failed', 'delivery_last_error' => $e->getMessage()]);

                    AuditLogger::log(
                        $qnrId,
                        'callback',
                        [
                            'status' => 'blocked',
                            'reason' => 'callback_exception',
                            'user_id' => optional(auth()->user())->id,
                            'broker_id' => $request->header('X-Broker-Id') ?? null,
                            'payload' => ['exception' => $e->getMessage()],
                            'route' => $request->path(),
                        ],
                        $request
                    );

                    // 🔥 Simpan ke CallbackLog
                    CallbackLog::create([
                        'external_id' => $instance->external_id,
                        'method' => 'POST',
                        'path' => $instance->callback_url,
                        'query' => request()->query(),
                        'headers' => ['X-Callback-Secret' => config('app.callback_secret')],
                        'payload' => $payload,
                        'ip' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                        'response_status' => null,
                        'notes' => 'Exception: ' . $e->getMessage(),
                        'status_flag' => CallbackLog::STATUS_FAILED,
                    ]);
                }
            }


            return response()->json([
                'status' => 'success',
                'message' => 'Jawaban berhasil disimpan',
                'data' => $answer
            ], 201);

        } catch (ValidationException $e) {
            AuditLogger::log(
                $request->input('qnr_id') ?? ($qnrIdFromRequest ?? 'unknown'),
                'submit',
                [
                    'status' => 'blocked',
                    'reason' => 'validation_failed',
                    'user_id' => optional(auth()->user())->id,
                    'broker_id' => $request->header('X-Broker-Id') ?? null,
                    'payload' => ['errors' => $e->errors()],
                    'route' => $request->path(),
                ],
                $request
            );

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
            ], $e->status ?? 422);

        } catch (\Exception $e) {
            AuditLogger::log(
                $request->input('qnr_id') ?? ($qnrIdFromRequest ?? 'unknown'),
                'submit',
                [
                    'status' => 'blocked',
                    'reason' => 'exception',
                    'user_id' => optional(auth()->user())->id,
                    'broker_id' => $request->header('X-Broker-Id') ?? null,
                    'payload' => ['exception' => $e->getMessage()],
                    'route' => $request->path(),
                ],
                $request
            );

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], $e->getCode() >= 100 && $e->getCode() < 600 ? $e->getCode() : 500);
        }
    }




    /**
     * Ambil instance questionnaire berdasarkan QNR ID.
     *
     * @OA\Get(
     *   path="/api/v1/questionnaire-instances/{qnr_id}",
     *   summary="Get Questionnaire Instance by QNR ID",
     *   tags={"Questionnaire Instances"},
     *   security={{"BasicAuth": {}},{"XApiKey": {}},{"XSecretKey": {}}},
     *   @OA\Parameter(
     *     name="qnr_id", in="path", required=true,
     *     @OA\Schema(type="string", example="QNR-20240909-00001")
     *   ),
     *   @OA\Response(
     *     response=200, description="OK",
     *     @OA\JsonContent(
     *       type="object",
     *       @OA\Property(property="status", type="string", example="success"),
     *       @OA\Property(property="message", type="string", example="Instance loaded"),
     *       @OA\Property(property="data", type="object", additionalProperties=true)
     *     )
     *   ),
     *   @OA\Response(
     *     response=404, description="Not Found",
     *     @OA\JsonContent(
     *       type="object",
     *       @OA\Property(property="status", type="string", example="error"),
     *       @OA\Property(property="message", type="string", example="Instance tidak ditemukan.")
     *     )
     *   ),
     *   @OA\Response(
     *     response=500, description="Server Error",
     *     @OA\JsonContent(
     *       type="object",
     *       @OA\Property(property="status", type="string", example="error"),
     *       @OA\Property(property="message", type="string", example="Something went wrong")
     *     )
     *   )
     * )
     */
    public function getQuestionnaireId(string $qnr_id, QuestionnaireInstanceService $service)
    {
        try {
            // ============================================
            // 1️⃣ Ambil data questionnaire dari service
            // ============================================
            try {
                $data = $service->getByQnrId($qnr_id);
            } catch (\Throwable $svcEx) {
                Log::error('❌ Service getByQnrId failed', [
                    'qnr_id' => $qnr_id,
                    'error' => $svcEx->getMessage(),
                    'trace' => $svcEx->getTraceAsString(),
                ]);

                AuditLogger::log(
                    $qnr_id,
                    'access',
                    [
                        'status' => 'blocked',
                        'reason' => 'service_exception',
                        'payload' => ['exception' => $svcEx->getMessage()],
                        'route' => request()->path(),
                    ],
                    request()
                );

                return response()->json([
                    'status' => 'error',
                    'message' => 'Internal service error.',
                ], 500);
            }

            // ============================================
            // 2️⃣ Cek jika instance tidak ditemukan
            // ============================================
            if (!$data) {
                AuditLogger::log(
                    $qnr_id,
                    'access',
                    [
                        'status' => 'blocked',
                        'reason' => 'not_found',
                        'payload' => ['qnr_id' => $qnr_id],
                        'route' => request()->path(),
                    ],
                    request()
                );

                return response()->json([
                    'status' => 'error',
                    'message' => 'Questionnaire tidak ditemukan.',
                ], 404);
            }

            // ============================================
            // 3️⃣ Normalisasi nilai
            // ============================================
            $isAnswered = false;
            $expiredAtValue = null;

            if (is_array($data)) {
                $isAnswered = Arr::get($data, 'is_answered', false);
                $expiredAtValue = Arr::get($data, 'expired_at', Arr::get($data, 'expires_at'));
            } else {
                $isAnswered = $data->is_answered ?? false;
                $expiredAtValue = $data->expired_at ?? $data->expires_at ?? null;
            }

            // ============================================
            // 4️⃣ CASE: Sudah dijawab
            // ============================================
            if ($isAnswered) {
                AuditLogger::log(
                    $qnr_id,
                    'access',
                    [
                        'status' => 'blocked',
                        'reason' => 'already_answered',
                        'payload' => ['is_answered' => true],
                        'route' => request()->path(),
                    ],
                    request()
                );

                $safeData = $this->prepareQuestionnairePayloadSafe($data, $qnr_id);

                return response()->json([
                    'status' => 'answered',
                    'message' => 'Questionnaire sudah dijawab.',
                    'data' => $safeData,
                ], 200);
            }

            // ============================================
            // 5️⃣ CASE: Kadaluarsa
            // ============================================
            if (!empty($expiredAtValue)) {
                try {
                    if ($expiredAtValue instanceof \DateTime) {
                        $expiredAt = Carbon::instance($expiredAtValue);
                    } elseif (is_string($expiredAtValue) || is_numeric($expiredAtValue)) {
                        $expiredAt = Carbon::parse($expiredAtValue);
                    } else {
                        $expiredAt = null;
                    }

                    if ($expiredAt && Carbon::now()->greaterThan($expiredAt)) {
                        AuditLogger::log(
                            $qnr_id,
                            'access',
                            [
                                'status' => 'blocked',
                                'reason' => 'expired',
                                'payload' => ['expired_at' => $expiredAt->toDateTimeString()],
                                'route' => request()->path(),
                            ],
                            request()
                        );

                        // Update status di DB biar sinkron
                        if (method_exists($service, 'markAsExpired')) {
                            $service->markAsExpired($qnr_id);
                        }

                        $safeData = $this->prepareQuestionnairePayloadSafe($data, $qnr_id);

                        return response()->json([
                            'status' => 'expired',
                            'message' => 'Questionnaire sudah kadaluarsa.',
                            'expired_at' => $expiredAt->toDateTimeString(),
                            'data' => $safeData,
                        ], 410);
                    }
                } catch (\Throwable $dtEx) {
                    Log::warning('⚠️ Gagal parse expired_at value', [
                        'qnr_id' => $qnr_id,
                        'value' => $expiredAtValue,
                        'error' => $dtEx->getMessage(),
                    ]);
                }
            }

            // ============================================
            // 6️⃣ CASE: Masih aktif
            // ============================================
            AuditLogger::log(
                $qnr_id,
                'access',
                [
                    'status' => 'allowed',
                    'reason' => 'active',
                    'payload' => ['summary' => is_array($data) ? 'array' : 'model'],
                    'route' => request()->path(),
                ],
                request()
            );

            $safeData = $this->prepareQuestionnairePayloadSafe($data, $qnr_id);

            return response()->json([
                'status' => 'active',
                'message' => 'Questionnaire masih aktif dan dapat diisi.',
                'data' => $safeData,
            ], 200);

        } catch (ModelNotFoundException $e) {
            AuditLogger::log(
                $qnr_id,
                'access',
                [
                    'status' => 'blocked',
                    'reason' => 'not_found',
                    'payload' => ['qnr_id' => $qnr_id],
                    'route' => request()->path(),
                ],
                request()
            );

            return response()->json([
                'status' => 'error',
                'message' => 'Instance tidak ditemukan.',
            ], 404);
        } catch (\Throwable $e) {
            Log::error('🔥 Unexpected exception getQuestionnaireId', [
                'qnr_id' => $qnr_id,
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            AuditLogger::log(
                $qnr_id,
                'access',
                [
                    'status' => 'blocked',
                    'reason' => 'exception',
                    'payload' => ['exception' => $e->getMessage()],
                    'route' => request()->path(),
                ],
                request()
            );

            return response()->json([
                'status' => 'error',
                'message' => 'Internal server error.',
            ], 500);
        }
    }


    /**
     * Safe payload helper: convert model->array if model, decode questionnaire_json safely,
     * and limit exposed fields (prevent accidental sensitive leaks)
     */
    private function prepareQuestionnairePayloadSafe($data, $qnr_id = null)
    {
        try {
            $payload = is_array($data) ? $data : $data->toArray();

            // minimal whitelist — adjust sesuai kebutuhan, jangan expose secret columns
            $allowed = [
                'id',
                'qnr_id',
                'external_id',
                'questionnaire_name',
                'questionnaire_description',
                'questionnaire_json',
                'expired_at',
                'expires_at',
                'is_answered',
                'answered_at',
                'created_at',
                'updated_at'
            ];

            $safe = array_intersect_key($payload, array_flip($allowed));

            // safe decode questionnaire_json
            if (isset($safe['questionnaire_json']) && is_string($safe['questionnaire_json'])) {
                $decoded = json_decode($safe['questionnaire_json'], true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $safe['questionnaire_json'] = $decoded;
                } else {
                    Log::warning('Invalid questionnaire_json JSON', ['qnr_id' => $qnr_id, 'json_error' => json_last_error_msg()]);
                    $safe['questionnaire_json'] = null;
                }
            }

            return $safe;
        } catch (\Throwable $t) {
            Log::error('prepareQuestionnairePayloadSafe failed', [
                'qnr_id' => $qnr_id,
                'message' => $t->getMessage(),
                'trace' => $t->getTraceAsString(),
            ]);
            // fallback minimal payload
            return [
                'qnr_id' => is_array($data) ? ($data['qnr_id'] ?? null) : ($data->qnr_id ?? null),
                'is_answered' => is_array($data) ? ($data['is_answered'] ?? false) : ($data->is_answered ?? false),
            ];
        }
    }

    /**
     * Helper untuk bikin payload aman
     */
    private function prepareQuestionnairePayload($data)
    {
        $payload = is_array($data) ? $data : $data->toArray();

        // decode questionnaire_json kalau masih string
        if (isset($payload['questionnaire_json']) && is_string($payload['questionnaire_json'])) {
            try {
                $decoded = json_decode($payload['questionnaire_json'], true);
                $payload['questionnaire_json'] = $decoded === null ? null : $decoded;
            } catch (\Throwable $t) {
                Log::warning('Failed to json_decode questionnaire_json', [
                    'qnr_id' => $payload['qnr_id'] ?? null,
                    'error' => $t->getMessage(),
                ]);
                $payload['questionnaire_json'] = null;
            }
        }

        return $payload;
    }




    /**
     * Batalkan questionnaire instance atau update cancel reason jika sudah answered.
     *
     * @OA\Post(
     *   path="/api/v1/cancel-questionnaire/cancel/{qnr_id}",
     *   summary="Cancel questionnaire instance",
     *   tags={"Questionnaire Instances"},
     *   security={{"BasicAuth": {}},{"XApiKey": {}},{"XSecretKey": {}}},
     *   @OA\Parameter(name="qnr_id", in="path", required=true,
     *     @OA\Schema(type="string", example="QNR-20240909-00001")
     *   ),
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       type="object",
     *       required={"cancel_reason"},
     *       @OA\Property(property="cancel_reason", type="string", example="User requested cancel")
     *     )
     *   ),
     *   @OA\Response(
     *     response=200, description="OK",
     *     @OA\JsonContent(
     *       type="object",
     *       @OA\Property(property="status", type="string", example="success"),
     *       @OA\Property(property="message", type="string", example="Questionnaire cancelled successfully.")
     *     )
     *   ),
     *   @OA\Response(
     *     response=404, description="Not Found",
     *     @OA\JsonContent(
     *       type="object",
     *       @OA\Property(property="status", type="string", example="error"),
     *       @OA\Property(property="message", type="string", example="Questionnaire not found.")
     *     )
     *   ),
     *   @OA\Response(
     *     response=500, description="Server Error",
     *     @OA\JsonContent(
     *       type="object",
     *       @OA\Property(property="status", type="string", example="error"),
     *       @OA\Property(property="message", type="string", example="Something went wrong")
     *     )
     *   )
     * )
     */
    public function cancel(CancelQuestionnaireRequest $request, string $qnr_id, QuestionnaireCancellationService $service)
    {
        try {
            $result = $service->cancel($qnr_id, $request->cancelReason());

            return response()->json([
                'status' => 'success',
                'message' => $result === 'answered'
                    ? 'Questionnaire already answered. Cancel reason updated.'
                    : 'Questionnaire cancelled successfully.',
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Questionnaire not found.',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }


    /**
     * Ambil status terbaru untuk sebuah QNR.
     *
     * @OA\Get(
     *   path="/api/v1/status-questionnaire/status/{qnr_id}",
     *   summary="Get current status of a questionnaire instance",
     *   tags={"Questionnaire Instances"},
     *   security={{"BasicAuth": {}},{"XApiKey": {}},{"XSecretKey": {}}},
     *   @OA\Parameter(name="qnr_id", in="path", required=true,
     *     @OA\Schema(type="string", example="QNR-20240909-00001")
     *   ),
     *   @OA\Response(
     *     response=200, description="OK",
     *     @OA\JsonContent(
     *       type="object",
     *       @OA\Property(property="status", type="string", example="success"),
     *       @OA\Property(property="status_poin", type="string", example="answered")
     *     )
     *   ),
     *   @OA\Response(
     *     response=404, description="Not Found",
     *     @OA\JsonContent(
     *       type="object",
     *       @OA\Property(property="status", type="string", example="error"),
     *       @OA\Property(property="message", type="string", example="Questionnaire not found.")
     *     )
     *   ),
     *   @OA\Response(
     *     response=500, description="Server Error",
     *     @OA\JsonContent(
     *       type="object",
     *       @OA\Property(property="status", type="string", example="error"),
     *       @OA\Property(property="message", type="string", example="Something went wrong")
     *     )
     *   )
     * )
     */
    public function getStatus(string $qnr_id, QuestionnaireStatusService $service)
    {
        try {
            $status = $service->getStatus($qnr_id);

            return response()->json([
                'status' => 'success',
                'status_poin' => $status,
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Questionnaire not found.',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function show($id)
    {
        $instance = QuestionnaireInstance::findOrFail($id);

        if ($instance->status === 'expired') {
            return response()->json([
                'message' => 'Kuesioner ini sudah tidak berlaku.',
                'instructions' => 'Silakan hubungi broker untuk meminta reissue.'
            ], 410); // 410 Gone
        }

        return response()->json($instance);
    }


    // Check status
    public function checkStatus(string $qnr_id, QuestionnaireInstanceService $service)
    {
        try {
            // Ambil data via service (service harus meng-handle model/array)
            try {
                $data = $service->getByQnrId($qnr_id);
            } catch (\Throwable $svcEx) {
                Log::error('checkStatus: service getByQnrId failed', [
                    'qnr_id' => $qnr_id,
                    'error' => $svcEx->getMessage(),
                    'trace' => $svcEx->getTraceAsString(),
                ]);

                AuditLogger::log(
                    $qnr_id,
                    'access',
                    [
                        'status' => 'blocked',
                        'reason' => 'service_exception',
                        'payload' => ['exception' => $svcEx->getMessage()],
                        'route' => request()->path(),
                    ],
                    request()
                );

                return response()->json([
                    'status' => 'error',
                    'message' => 'Internal service error.',
                ], 500);
            }

            // Jika tidak ditemukan
            if (!$data) {
                AuditLogger::log(
                    $qnr_id,
                    'access',
                    [
                        'status' => 'blocked',
                        'reason' => 'not_found',
                        'payload' => ['qnr_id' => $qnr_id],
                        'route' => request()->path(),
                    ],
                    request()
                );

                return response()->json([
                    'status' => 'error',
                    'message' => 'Questionnaire not found.',
                ], 404);
            }

            // Normalisasi nilai (bisa berupa model atau array)
            $isAnswered = false;
            $expiredAtValue = null;
            $questionnaireName = null;
            $currentStatus = null;

            if (is_array($data)) {
                $isAnswered = Arr::get($data, 'is_answered', false);
                $expiredAtValue = Arr::get($data, 'expired_at', Arr::get($data, 'expires_at', null));
                $questionnaireName = Arr::get($data, 'questionnaire_name', Arr::get($data, 'questionnaire_description', null));
                $currentStatus = Arr::get($data, 'status', null);
            } else {
                // Eloquent model
                $isAnswered = $data->is_answered ?? false;
                $expiredAtValue = $data->expired_at ?? $data->expires_at ?? null;
                $questionnaireName = $data->questionnaire_name ?? $data->questionnaire_description ?? null;
                $currentStatus = $data->status ?? null;
            }

            // Safe parse expired_at
            $expiredAt = null;
            $isExpired = false;
            try {
                if ($expiredAtValue instanceof \DateTime) {
                    $expiredAt = Carbon::instance($expiredAtValue);
                } elseif (is_string($expiredAtValue) || is_numeric($expiredAtValue)) {
                    $expiredAt = Carbon::parse($expiredAtValue);
                } else {
                    $expiredAt = null;
                }

                if ($expiredAt && Carbon::now()->greaterThan($expiredAt)) {
                    $isExpired = true;
                }
            } catch (\Throwable $dtEx) {
                Log::warning('checkStatus: failed to parse expired_at', [
                    'qnr_id' => $qnr_id,
                    'value' => $expiredAtValue,
                    'error' => $dtEx->getMessage(),
                ]);
                // jangan throw, anggap tidak expired
                $isExpired = false;
                $expiredAt = null;
            }

            // Jika sudah expired, upsert status di DB via service jika ada methodnya
            if ($isExpired && method_exists($service, 'markAsExpired')) {
                try {
                    $service->markAsExpired($qnr_id);
                    $currentStatus = 'expired';
                } catch (\Throwable $mEx) {
                    Log::warning('checkStatus: markAsExpired failed', [
                        'qnr_id' => $qnr_id,
                        'error' => $mEx->getMessage(),
                    ]);
                }
            }

            // Jika service/DB menyatakan answered via field status, keep it consistent
            if (!$isAnswered) {
                $statusLower = is_string($currentStatus) ? strtolower($currentStatus) : null;
                if (in_array($statusLower, ['answered', 'completed', 'finished', 'done'])) {
                    $isAnswered = true;
                }
            }

            // Audit akses check status
            AuditLogger::log(
                $qnr_id,
                'access',
                [
                    'status' => 'checked',
                    'reason' => 'status_check',
                    'payload' => [
                        'is_expired' => $isExpired,
                        'is_answered' => $isAnswered,
                        'status_field' => $currentStatus,
                    ],
                    'route' => request()->path(),
                ],
                request()
            );

            // Siapkan response payload
            $result = [
                'qnr_id' => $qnr_id,
                'status' => $currentStatus ?? ($isExpired ? 'expired' : ($isAnswered ? 'answered' : 'active')),
                'is_expired' => (bool) $isExpired,
                'is_answered' => (bool) $isAnswered,
                'expired_at' => $expiredAt ? $expiredAt->toIso8601String() : null,
                'questionnaire_name' => $questionnaireName,
            ];

            return response()->json([
                'status' => 'success',
                'message' => 'Questionnaire status retrieved',
                'data' => $result,
            ], 200);
        } catch (\Throwable $e) {
            Log::error('checkStatus unexpected error', [
                'qnr_id' => $qnr_id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            AuditLogger::log(
                $qnr_id,
                'access',
                [
                    'status' => 'blocked',
                    'reason' => 'exception',
                    'payload' => ['exception' => $e->getMessage()],
                    'route' => request()->path(),
                ],
                request()
            );

            return response()->json([
                'status' => 'error',
                'message' => 'Internal server error.',
            ], 500);
        }
    }

}
