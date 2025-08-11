<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseFormatter;
use App\Http\Requests\CancelQuestionnaireRequest;
use App\Http\Requests\SubmitAnswerRequest;
use App\Http\Requests\SubmitQuestionnaireRequest;
use App\Models\QuestionnaireInstance;
use App\Services\AnswerService;
use App\Services\Questionnaire\QuestionnaireCancellationService;
use App\Services\Questionnaire\QuestionnaireInstanceService;
use App\Services\Questionnaire\QuestionnaireStatusService;
use App\Services\Questionnaire\QuestionnaireSubmissionService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class QuestionnaireInstanceController extends Controller
{

    public function submitAnswer(SubmitAnswerRequest $request, string $qnr_id, AnswerService $answerService)
    {
        $answers = $request->validatedAnswer();
        $instance = $answerService->saveAnswers($qnr_id, $answers);
        return ResponseFormatter::success($instance, 'Berhasil menyimpan jawaban');
    }

    // TODO: submit yang digunakan oleh frontend untuk jawab questionnaire nya
    public function submitQuestionnaire(SubmitQuestionnaireRequest $request, QuestionnaireSubmissionService $service)
    {
        try {
            // 1) Simpan jawaban (punyamu sudah OK)
            $answer = $service->submit($request->validated());

            // 2) Ambil instance by qnr_id (pastikan field-nya ada)
            $qnrId = data_get($answer, 'qnr_id', $request->input('qnr_id'));
            $instance = QuestionnaireInstance::where('qnr_id', $qnrId)->first();

            // 3) Siapkan payload minimal untuk callback
            $payload = [
                'qnr_id' => $qnrId,
                'external_id' => optional($instance)->external_id, // <-- dari instance
                'template_id' => optional($instance)->question_template_code ?? optional($instance)->template_id, // <-- dari instance
                'is_answered' => true,
                'status' => 'answered',
                'submitted_at' => now()->toIso8601String(),
                'answers_json' => data_get($answer, 'answers_json', data_get($answer, 'answers', [])),
            ];

            // 4) Kirim callback kalau instance & URL ada
            if ($instance && $instance->callback_url) {
                try {
                    $res = Http::withHeaders([
                        'X-Callback-Secret' => config('app.callback_secret'),
                    ])
                        ->asJson()
                        ->timeout(10)
                        ->post($instance->callback_url, $payload);

                    // (opsional) catat status bila kolom ada
                    if ($res->successful()) {
                        @$instance->update(['delivery_status' => 'sent', 'delivered_at' => now()]);
                    } else {
                        @$instance->update([
                            'delivery_status' => 'failed',
                            'delivery_last_error' => 'HTTP ' . $res->status() . ' | ' . $res->body(),
                        ]);
                        Log::error('Callback failed: ' . $res->status() . ' | ' . $res->body());
                    }
                } catch (\Throwable $e) {
                    Log::error('Callback error: ' . $e->getMessage());
                    @$instance->update(['delivery_status' => 'failed', 'delivery_last_error' => $e->getMessage()]);
                }
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Jawaban berhasil disimpan',
                'data' => $answer
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
            ], $e->status ?? 422);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], $e->getCode() >= 100 && $e->getCode() < 600 ? $e->getCode() : 500);
        }
    }


    public function getQuestionnaireId(string $qnr_id, QuestionnaireInstanceService $service)
    {
        try {
            $data = $service->getByQnrId($qnr_id);

            return ResponseFormatter::success(
                data: $data,
                message: 'Instance loaded'
            );
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Instance tidak ditemukan.',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], $e->getCode() ?: 500);
        }
    }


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
}
