<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\CancelQuestionnaireRequest;
use App\Services\Questionnaire\QuestionnaireCancellationService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;

class CancelQuestionnaireController extends Controller
{
    protected QuestionnaireCancellationService $service;

    public function __construct(QuestionnaireCancellationService $service)
    {
        $this->service = $service;
    }

    public function cancel(CancelQuestionnaireRequest $request, string $qnr_id)
    {
        try {
            // pakai method cancelReason() dari FormRequest
            $result = $this->service->cancel($qnr_id, $request->cancelReason());

            return response()->json([
                'status' => 'success',
                'message' => $result === 'answered'
                    ? 'Questionnaire already answered. Cancel reason updated.'
                    : 'Questionnaire cancelled successfully.',
            ], 200);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Questionnaire not found.',
            ], 404);

        } catch (\Throwable $e) {
            // optional: log error
            // Log::error('Cancel questionnaire error', ['qnr_id' => $qnr_id, 'error' => $e->getMessage()]);

            return response()->json([
                'status' => 'error',
                'message' => 'Internal server error: ' . $e->getMessage(),
            ], 500);
        }
    }
}
