<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\Questionnaire\QuestionnaireCancellationService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class CancelQuestionnaireController extends Controller
{
    protected QuestionnaireCancellationService $service;

    public function __construct(QuestionnaireCancellationService $service)
    {
        $this->service = $service;
    }

    /**
     * Cancel questionnaire by QNR ID (BROKER).
     */
    public function cancel(Request $request, string $qnr_id): JsonResponse
    {
        // Log awal buat pastikan route ini KE-TRIGGER
        Log::info('HIT CancelQuestionnaireController@cancel', [
            'qnr_id' => $qnr_id,
            'payload' => $request->all(),
        ]);

        // =========================
        // 1) VALIDASI MANUAL
        // =========================
        $validator = Validator::make($request->all(), [
            'cancel_reason' => ['required', 'string', 'max:1000'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation error.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $cancelReason = $validator->validated()['cancel_reason'];

        try {
            // =========================
            // 2) PANGGIL SERVICE
            // =========================
            $result = $this->service->cancel($qnr_id, $cancelReason);

            // Normalisasi bentuk status dari service
            if ($result === true) {
                $result = 'cancelled';
            } elseif ($result === false || $result === null || $result === '') {
                $result = 'failed';
            }

            // =========================
            // 3) SUSUN PESAN
            // =========================
            $message = match ($result) {
                'answered' => 'Questionnaire already answered. Cancel reason updated.',
                'cancelled', 'canceled' => 'Questionnaire cancelled successfully.',
                default => 'Questionnaire cancellation processed.',
            };

            return response()->json([
                'status' => 'success',
                'message' => $message,
                'data' => [
                    'qnr_id' => $qnr_id,
                    'cancel_reason' => $cancelReason,
                    'status' => $result,
                ],
            ], 200);

        } catch (ModelNotFoundException $e) {
            Log::warning('Questionnaire not found when cancelling', [
                'qnr_id' => $qnr_id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Questionnaire not found.',
            ], 404);

        } catch (\Throwable $e) {
            Log::error('Cancel questionnaire error', [
                'qnr_id' => $qnr_id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Internal server error.',
            ], 500);
        }
    }
}
