<?php

namespace App\Http\Controllers;

use App\Helpers\LogHelper;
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
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Throwable;
use Exception;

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
     *   security={{ "BasicAuth": { }},{"XApiKey": {}},{"XSecretKey": {}}},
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
    public function submitAnswer(
        SubmitAnswerRequest $request,
        string $qnr_id,
        AnswerService $answerService
    ) {
        try {
            // ✅ Jawaban sudah divalidasi di FormRequest
            $answers = $request->validatedAnswer();

            // ✅ Simpan jawaban via service layer
            $instance = $answerService->saveAnswers($qnr_id, $answers);

            // ✅ Logging sukses (opsional, sesuaikan pola log lu)
            LogHelper::logQuestionnaireChange(
                questionnaireIdOrCode: $qnr_id,
                action: 'submit_answer_success',
                oldData: null,
                newData: [
                    'answers' => $answers,
                    'instance' => $instance ? $instance->toArray() : null,
                ]
            );

            return ResponseFormatter::success(
                data: [
                    'qnr_id' => $instance->qnr_id ?? $qnr_id,
                    'instance' => $instance,
                ],
                message: 'Berhasil menyimpan jawaban'
            );
        } catch (ValidationException $e) {

            // 🔴 Validation dari FormRequest (harusnya jarang masuk sini, tapi kita siapin aja)
            LogHelper::logQuestionnaireChange(
                questionnaireIdOrCode: $qnr_id,
                action: 'submit_answer_validation_error',
                oldData: null,
                newData: ['errors' => $e->errors()]
            );

            return ResponseFormatter::validationError(
                errors: $e->errors(),
                message: 'Validasi jawaban questionnaire gagal'
            );
        } catch (ModelNotFoundException $e) {

            // 🔴 QNR ID tidak ditemukan
            LogHelper::logQuestionnaireChange(
                questionnaireIdOrCode: $qnr_id,
                action: 'submit_answer_not_found',
                oldData: null,
                newData: ['exception' => $e->getMessage()]
            );

            return ResponseFormatter::customError(
                errorCode: 'QUESTIONNAIRE_NOT_FOUND',
                message: 'Questionnaire tidak ditemukan atau sudah tidak aktif.',
                httpCode: 404,
                data: ['qnr_id' => $qnr_id],
                errors: ['exception' => $e->getMessage()]
            );
        } catch (Exception $e) {

            // 🔴 Error umum (bisa error di AnswerService: expired, already answered, dsb)
            LogHelper::logQuestionnaireChange(
                questionnaireIdOrCode: $qnr_id,
                action: 'submit_answer_error',
                oldData: null,
                newData: ['exception' => $e->getMessage()]
            );

            return ResponseFormatter::internalError(
                'Gagal menyimpan jawaban questionnaire',
                ['exception' => $e->getMessage()]
            );
        }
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
     *   security={{ "BasicAuth": { }},{"XApiKey": {}},{"XSecretKey": {}}},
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

            // Ambil instance dulu untuk cek kondisi sebelum menyimpan
            $instance = null;
            if ($qnrIdFromRequest) {
                $instance = QuestionnaireInstance::where('qnr_id', $qnrIdFromRequest)->first();
            }

            // ---------------------------
            // NORMALISASI FLAG is_answered
            // ---------------------------
            $instanceIsAnswered = false;
            if ($instance) {
                $raw = $instance->is_answered ?? $instance->answered ?? null;
                if (is_bool($raw)) {
                    $instanceIsAnswered = $raw;
                } elseif (is_numeric($raw)) {
                    $instanceIsAnswered = ((int) $raw) === 1;
                } elseif (is_string($raw)) {
                    $instanceIsAnswered = in_array(strtolower($raw), ['1', 'true', 'yes'], true);
                }
            }

            // ---------------------------
            // 1) Jika instance sudah dijawab -> return 409 (Conflict)
            //    (frontend akan menampilkan modal "sudah dijawab" dan tidak submit ulang)
            // ---------------------------
            if ($instance && $instanceIsAnswered) {
                AuditLogger::log(
                    $qnrIdFromRequest ?? ($request->input('qnr_id') ?? 'unknown'),
                    'submit',
                    [
                        'status' => 'blocked',
                        'reason' => 'already_answered',
                        'user_id' => optional(auth()->user())->id,
                        'broker_id' => $request->header('X-Broker-Id') ?? null,
                        'payload' => $request->except(['password', 'ktp_image', 'file']),
                        'route' => $request->path(),
                    ],
                    $request
                );

                return response()->json([
                    'status' => 'error',
                    'message' => 'Questionnaire sudah pernah dijawab.',
                    'data' => [
                        'qnr_id' => $qnrIdFromRequest,
                        'is_answered' => true,
                        'answered_at' => $instance->answered_at ?? null,
                    ],
                ], 409); // Conflict
            }

            // ---------------------------
            // 2) Jika instance ada & expired -> block submit (403)
            //    NOTE: cek expired dilakukan *setelah* pengecekan is_answered.
            // ---------------------------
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

            // ---------------------------
            // 3) Simpan jawaban (service submit)
            //    Wrap dalam DB transaction untuk menjaga konsistensi jika perlu
            // ---------------------------
            DB::beginTransaction();
            try {
                $answer = $service->submit($request->validated());

                // 4) Ambil / refresh instance by qnr_id (kalau belum ada / untuk update)
                $qnrId = data_get($answer, 'qnr_id', $qnrIdFromRequest ?? $request->input('qnr_id'));
                if (!$instance && $qnrId) {
                    $instance = QuestionnaireInstance::where('qnr_id', $qnrId)->first();
                } else {
                    // refresh instance to avoid stale fields
                    $instance = $instance ? $instance->fresh() : $instance;
                }

                // 5) Tandai instance sebagai answered (jika ada instance)
                if ($instance) {
                    // hanya update jika belum ter-mark answered
                    if (!$instanceIsAnswered) {
                        $instance->update([
                            'is_answered' => 1,
                            'status' => 'answered',
                            'answered_at' => now(),
                            // opsional: perpanjang expired_at atau set null tergantung kebijakan
                            // 'expired_at' => null,
                        ]);
                    } else {
                        // jika sudah ter-mark answered di tengah-tengah (race), kita bisa log
                        Log::info("submitQuestionnaire: instance $qnrId already marked answered during submit flow.");
                    }
                }

                // 6) Audit: sukses submit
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

                // 7) Siapkan payload minimal untuk callback
                $payload = [
                    'qnr_id' => $qnrId,
                    'external_id' => optional($instance)->external_id,
                    'template_id' => optional($instance)->question_template_code ?? optional($instance)->template_id,
                    'is_answered' => true,
                    'status' => 'answered',
                    'submitted_at' => now()->toIso8601String(),
                    'answers_json' => data_get($answer, 'answers_json', data_get($answer, 'answers', [])),
                ];

                // 8) Kirim callback kalau instance & URL ada (sama seperti lo punya)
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

                DB::commit();

                return response()->json([
                    'status' => 'success',
                    'message' => 'Jawaban berhasil disimpan',
                    'data' => $answer
                ], 201);
            } catch (\Throwable $e) {
                DB::rollBack();
                throw $e;
            }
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
     *   security={{ "BasicAuth": { }},{"XApiKey": {}},{"XSecretKey": {}}},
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
                // Log full detail (may be empty message)
                Log::error('❌ Service getByQnrId failed (falling back to direct model)', [
                    'qnr_id' => $qnr_id,
                    'error' => $svcEx->getMessage(),
                    'trace' => $svcEx->getTraceAsString(),
                ]);

                AuditLogger::log($qnr_id, 'access', [
                    'status' => 'warning',
                    'reason' => 'service_exception_fallback_to_model',
                    'payload' => ['exception' => $svcEx->getMessage()],
                    'route' => request()->path(),
                ], request());

                // Fallback: try to fetch minimal data directly from DB using the model.
                try {
                    $model = QuestionnaireInstance::where('qnr_id', $qnr_id)->first();

                    if (!$model) {
                        // not found -> return 404 (safe)
                        AuditLogger::log($qnr_id, 'access', [
                            'status' => 'blocked',
                            'reason' => 'not_found_after_service_failure',
                            'route' => request()->path(),
                        ], request());

                        return response()->json([
                            'code' => 404,
                            'status' => 'error',
                            'message' => 'Questionnaire tidak ditemukan.',
                        ], 404);
                    }

                    // prepare safe payload (reuse helper)
                    $safe = $this->prepareQuestionnairePayloadSafe($model, $qnr_id);

                    // Ensure core fields exist
                    $safe['qnr_id'] = $qnr_id;
                    $safe['status'] = $model->status ?? 'pending';
                    $safe['is_answered'] = (int) ($model->is_answered ?? 0);
                    $safe['expired_at'] = $model->expired_at ? $model->expired_at->toDateTimeString() : null;

                    AuditLogger::log($qnr_id, 'access', [
                        'status' => 'allowed',
                        'reason' => 'fallback_model_used',
                        'payload' => ['status' => $safe['status'], 'is_answered' => $safe['is_answered']],
                        'route' => request()->path(),
                    ], request());

                    // continue processing with $data = $safe (so rest of controller works)
                    $data = $safe;
                } catch (\Throwable $modelEx) {
                    Log::error('❌ Fallback model query failed', [
                        'qnr_id' => $qnr_id,
                        'error' => $modelEx->getMessage(),
                        'trace' => $modelEx->getTraceAsString(),
                    ]);

                    AuditLogger::log($qnr_id, 'access', [
                        'status' => 'blocked',
                        'reason' => 'fallback_model_exception',
                        'payload' => ['exception' => $modelEx->getMessage()],
                        'route' => request()->path(),
                    ], request());

                    // last resort: return safe 500 with message for frontend (so it's not empty)
                    return response()->json([
                        'code' => 500,
                        'status' => 'error',
                        'message' => 'Internal service error (fallback failed).',
                    ], 500);
                }
            }


            // ============================================
            // 2️⃣ Cek jika instance tidak ditemukan
            // ============================================
            if (!$data) {
                AuditLogger::log($qnr_id, 'access', [
                    'status' => 'blocked',
                    'reason' => 'not_found',
                    'payload' => ['qnr_id' => $qnr_id],
                    'route' => request()->path(),
                ], request());

                return response()->json([
                    'code' => 404,
                    'status' => 'error',
                    'message' => 'Questionnaire tidak ditemukan.',
                ], 404);
            }

            // ============================================
            // 3️⃣ Ambil data status & tanggal expired & is_answered
            // ============================================
            $status = strtolower(is_array($data) ? ($data['status'] ?? 'pending') : ($data->status ?? 'pending'));

            $expiredAtValue = is_array($data)
                ? ($data['expired_at'] ?? $data['expires_at'] ?? null)
                : ($data->expired_at ?? $data->expires_at ?? null);

            // Normalisasi raw is_answered (bisa boolean, int, "1", "true", etc)
            $rawIsAnswered = is_array($data) ? ($data['is_answered'] ?? $data['answered'] ?? false) : ($data->is_answered ?? $data->answered ?? false);

            $isAnswered = 0;
            if (is_bool($rawIsAnswered)) {
                $isAnswered = $rawIsAnswered ? 1 : 0;
            } elseif (is_numeric($rawIsAnswered)) {
                $isAnswered = ((int) $rawIsAnswered) === 1 ? 1 : 0;
            } elseif (is_string($rawIsAnswered)) {
                $isAnswered = in_array(strtolower($rawIsAnswered), ['1', 'true', 'yes'], true) ? 1 : 0;
            }

            // If status explicitly 'answered', treat as answered too
            if ($status === 'answered') {
                $isAnswered = 1;
            }

            // ============================================
            // 4️⃣ Normalisasi waktu kadaluarsa (toleran)
            // ============================================
            $expiredAt = null;
            if (!empty($expiredAtValue)) {
                try {
                    if ($expiredAtValue instanceof \DateTime) {
                        $expiredAt = Carbon::instance($expiredAtValue);
                    } else {
                        $expiredAt = Carbon::parse($expiredAtValue);
                    }
                } catch (\Throwable $dtEx) {
                    Log::warning('⚠️ Gagal parse expired_at', [
                        'qnr_id' => $qnr_id,
                        'value' => $expiredAtValue,
                        'error' => $dtEx->getMessage(),
                    ]);
                }
            }

            // ============================================
            // 5️⃣ EARLY RETURN: jika sudah dijawab -> kembalikan answered
            //     (even if expired, we return answered + is_expired flag)
            // ============================================
            if ($isAnswered === 1) {
                AuditLogger::log($qnr_id, 'access', [
                    'status' => 'blocked',
                    'reason' => 'already_answered',
                    'payload' => ['is_answered' => true],
                    'route' => request()->path(),
                ], request());

                $payload = $this->prepareQuestionnairePayloadSafe($data, $qnr_id);

                // pastikan field penting ada dan ternormalisasi
                $payload['qnr_id'] = $qnr_id;
                $payload['status'] = 'answered';
                $payload['is_answered'] = 1;
                $payload['answered_at'] = $payload['answered_at'] ?? (is_array($data) ? ($data['answered_at'] ?? null) : ($data->answered_at ?? null));
                $payload['expired_at'] = $payload['expired_at'] ?? ($expiredAt ? $expiredAt->toDateTimeString() : null);
                $payload['questionnaire_name'] = $payload['questionnaire_name'] ?? (is_array($data) ? ($data['questionnaire_name'] ?? null) : ($data->questionnaire_name ?? null));

                // tambahkan flag agar frontend tahu juga kalau instance sebenarnya sudah expired
                $payload['is_expired'] = ($expiredAt && Carbon::now()->greaterThan($expiredAt));

                return response()->json([
                    'code' => 200,
                    'status' => 'answered',
                    'message' => 'Questionnaire sudah dijawab.',
                    'data' => $payload,
                ], 200);
            }

            // ============================================
            // 6️⃣ CASE: Kadaluarsa (hanya kalau BELUM dijawab)
            // ============================================
            if ($expiredAt && Carbon::now()->greaterThan($expiredAt)) {
                if ($status !== 'expired') {
                    try {
                        $service->markAsExpired($qnr_id);
                    } catch (\Throwable $markEx) {
                        Log::warning('⚠️ markAsExpired gagal', [
                            'qnr_id' => $qnr_id,
                            'error' => $markEx->getMessage(),
                        ]);
                    }
                    $status = 'expired';
                }

                AuditLogger::log($qnr_id, 'access', [
                    'status' => 'blocked',
                    'reason' => 'expired',
                    'payload' => ['expired_at' => $expiredAt->toDateTimeString()],
                    'route' => request()->path(),
                ], request());

                $payload = $this->prepareQuestionnairePayloadSafe($data, $qnr_id);
                $payload['qnr_id'] = $qnr_id;
                $payload['status'] = 'expired';
                $payload['expired_at'] = $expiredAt->toDateTimeString();
                $payload['is_answered'] = $isAnswered;
                $payload['is_expired'] = true;

                return response()->json([
                    'code' => 200,
                    'status' => 'expired',
                    'message' => 'Questionnaire instance has expired.',
                    'data' => $payload,
                ], 200);
            }

            // ============================================
            // 7️⃣ CASE: Dibatalkan
            // ============================================
            if ($status === 'cancelled' || $status === 'canceled') {
                AuditLogger::log($qnr_id, 'access', [
                    'status' => 'blocked',
                    'reason' => 'cancelled',
                    'payload' => ['status' => $status],
                    'route' => request()->path(),
                ], request());

                return response()->json([
                    'code' => 403,
                    'status' => 'error',
                    'message' => 'Questionnaire telah dibatalkan oleh broker.',
                    'data' => $this->prepareQuestionnairePayloadSafe($data, $qnr_id),
                ], 403);
            }

            // ============================================
            // 8️⃣ Pending / Aktif
            // ============================================
            AuditLogger::log($qnr_id, 'access', [
                'status' => 'allowed',
                'reason' => 'active',
                'payload' => ['summary' => is_array($data) ? 'array' : 'model'],
                'route' => request()->path(),
            ], request());

            return response()->json([
                'code' => 200,
                'status' => 'pending',
                'message' => 'Questionnaire masih aktif dan dapat diisi.',
                'data' => $this->prepareQuestionnairePayloadSafe($data, $qnr_id),
            ], 200);
        } catch (ModelNotFoundException $e) {
            AuditLogger::log($qnr_id, 'access', [
                'status' => 'blocked',
                'reason' => 'not_found',
                'payload' => ['qnr_id' => $qnr_id],
                'route' => request()->path(),
            ], request());

            return response()->json([
                'code' => 404,
                'status' => 'error',
                'message' => 'Instance tidak ditemukan.',
            ], 404);
        } catch (\Throwable $e) {
            Log::error('🔥 Unexpected exception getQuestionnaireId', [
                'qnr_id' => $qnr_id,
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            AuditLogger::log($qnr_id, 'access', [
                'status' => 'blocked',
                'reason' => 'exception',
                'payload' => ['exception' => $e->getMessage()],
                'route' => request()->path(),
            ], request());

            return response()->json([
                'code' => 500,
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
     *   security={{ "BasicAuth": { }},{"XApiKey": {}},{"XSecretKey": {}}},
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
     *   security={{ "BasicAuth": { }},{"XApiKey": {}},{"XSecretKey": {}}},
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


    public function reissue(Request $request, $qnr_id)
    {
        $daysValid = $request->input('days_valid', 7);
        $copyAnswers = filter_var($request->input('copy_answers', false), FILTER_VALIDATE_BOOLEAN);
        $reason = $request->input('reason', null);

        DB::beginTransaction();
        try {
            // Cari instance berdasarkan kolom qnr_id (bukan primary id)
            $old = QuestionnaireInstance::with('answers', 'broker')
                ->where('qnr_id', $qnr_id)
                ->firstOrFail();

            if ($old->status !== 'expired') {
                return response()->json(['message' => 'Instance bukan expired, tidak dapat direissue.'], 400);
            }

            // Replicate instance (tidak termasuk PK)
            $new = $old->replicate();

            // --- Generate qnr_id baru yang unik ---
            $new->qnr_id = $this->generateUniqueQnrId();
            // ------------------------------------------------

            // Clear / set fields yang perlu di-reset
            $new->status = 'pending';
            $new->reissued_from_id = $old->id; // simpan pk lama sebagai referensi
            $new->reissued_to_id = null;
            $new->reissue_reason = $reason;
            $new->created_at = now();
            $new->updated_at = now();
            $new->expired_at = now()->addDays($daysValid);

            // Jika ada kolom completed_at atau hasil lain, reset
            if (isset($new->completed_at)) {
                $new->completed_at = null;
            }

            $new->save();

            // Update old instance untuk menandakan sudah direissue
            $old->reissued_to_id = $new->id;
            $old->status = 'reissued';
            $old->save();

            // Optionally copy answers ke instance baru (default: false)
            if ($copyAnswers && $old->answers()->exists()) {
                foreach ($old->answers as $ans) {
                    $newAns = $ans->replicate();
                    // sesuaikan FK kolom jawaban: biasanya instance_id menunjuk ke primary id
                    $newAns->instance_id = $new->id;
                    $newAns->created_at = now();
                    $newAns->updated_at = now();
                    $newAns->save();
                }
            }

            DB::commit();

            // Generate secure URL menggunakan qnr_id yang baru (sesuaikan route)
            // Di sini kita enkripsi qnr_id supaya link tidak mudah ditebak
            $encrypted = encrypt($new->qnr_id);
            $url = url("/questionnaire/{$encrypted}");

            // Kirim notifikasi (gunakan method notifikasi yang udah ada)
            if (method_exists($this, 'notifyBrokerReissue')) {
                try {
                    $this->notifyBrokerReissue($old->broker, $new, $url, $reason);
                } catch (Throwable $t) {
                    Log::warning('Notifikasi reissue gagal: ' . $t->getMessage(), [
                        'broker_id' => $old->broker->id ?? null,
                        'qnr_id_old' => $old->qnr_id,
                        'qnr_id_new' => $new->qnr_id,
                    ]);
                }
            }

            return response()->json([
                'message' => 'Questionnaire berhasil direissue.',
                // kembalikan qnr_id baru supaya frontend bisa pakai (bukan numeric id)
                'new_instance_qnr_id' => $new->qnr_id,
                'url' => $url,
            ], 200);
        } catch (Throwable $e) {
            DB::rollBack();
            Log::error('Error reissue questionnaire: ' . $e->getMessage(), [
                'qnr_id' => $qnr_id,
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['message' => 'Gagal reissue questionnaire.'], 500);
        }
    }

    /**
     * Helper: generate qnr_id unik
     * - Format default: QNR-<8 uppercase alnum>
     * - Loop sampai menemukan yang belum ada (safe)
     * - Jika lo punya pola khusus (QNR-00123) replace logic di sini.
     */
    private function generateUniqueQnrId()
    {
        do {
            $candidate = 'QNR-' . strtoupper(Str::random(8));
            $exists = QuestionnaireInstance::where('qnr_id', $candidate)->exists();
        } while ($exists);

        return $candidate;
    }
}
