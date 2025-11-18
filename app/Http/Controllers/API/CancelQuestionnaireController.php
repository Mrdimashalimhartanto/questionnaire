<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\CancelQuestionnaireRequest;
use App\Services\Questionnaire\QuestionnaireCancellationService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Log;

class CancelQuestionnaireController extends Controller
{
    protected QuestionnaireCancellationService $service;

    public function __construct(QuestionnaireCancellationService $service)
    {
        $this->service = $service;
    }

    /**
     * Cancel questionnaire by QNR ID.
     */
    public function cancel(CancelQuestionnaireRequest $request, string $qnr_id)
    {
        try {
            // Ambil alasan cancel dari FormRequest (misal dari field "cancel_reason")
            $cancelReason = $request->cancelReason();

            $result = $this->service->cancel($qnr_id, $cancelReason);

            return response()->json([
                'status' => 'success',
                'message' => $result === 'answered'
                    ? 'Questionnaire already answered. Cancel reason updated.'
                    : 'Questionnaire cancelled successfully.',
                'data' => [
                    'qnr_id' => $qnr_id,
                    'cancel_reason' => $cancelReason,
                    'status' => $result,
                ],
            ], 200);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Questionnaire not found.',
            ], 404);

        } catch (\Throwable $e) {
            Log::error('Cancel questionnaire error', [
                'qnr_id' => $qnr_id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Internal server error.',
            ], 500);
        }
    }
}
