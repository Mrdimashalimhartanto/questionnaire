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
     * Cancel questionnaire by QNR ID (broker only).
     */
    public function cancel(CancelQuestionnaireRequest $request, string $qnr_id)
    {
        // Log request awal biar gampang trace di log
        Log::info('Cancel questionnaire request received', [
            'qnr_id' => $qnr_id,
            'payload' => $request->all(),
        ]);

        try {
            // Ambil data yang sudah divalidasi dari FormRequest
            $validated = $request->validated();
            $cancelReason = $validated['cancel_reason'] ?? $request->input('cancel_reason');

            // Guard tambahan (jaga-jaga kalau rule di FormRequest berubah)
            if (!is_string($cancelReason) || trim($cancelReason) === '') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Cancel reason is required.',
                    'errors' => [
                        'cancel_reason' => ['Cancel reason is required.'],
                    ],
                ], 422);
            }

            // Panggil service untuk proses bisnis cancel
            $result = $this->service->cancel($qnr_id, $cancelReason);

            // Normalisasi status dari service (kalau service balikin bool)
            // Asumsi awal dari code lo: kalau "answered" → sudah dijawab
            // selain itu dianggap "cancelled".
            if ($result === true) {
                $result = 'cancelled';
            } elseif ($result === false) {
                $result = 'failed';
            } elseif (!is_string($result) || $result === '') {
                $result = 'cancelled';
            }

            // Susun message sesuai status
            $message = match ($result) {
                'answered' => 'Questionnaire already answered. Cancel reason updated.',
                'cancelled' => 'Questionnaire cancelled successfully.',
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
