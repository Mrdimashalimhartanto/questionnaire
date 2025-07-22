<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseFormatter;
use App\Http\Requests\CancelQuestionnaireRequest;
use App\Http\Requests\SubmitAnswerRequest;
use App\Http\Requests\SubmitQuestionnaireRequest;
use App\Services\AnswerService;
use App\Services\Questionnaire\QuestionnaireCancellationService;
use App\Services\Questionnaire\QuestionnaireInstanceService;
use App\Services\Questionnaire\QuestionnaireStatusService;
use App\Services\Questionnaire\QuestionnaireSubmissionService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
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
            $answer = $service->submit($request->validated());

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
