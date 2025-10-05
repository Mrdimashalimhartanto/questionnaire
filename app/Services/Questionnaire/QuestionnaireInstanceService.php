<?php

namespace App\Services\Questionnaire;

use App\Models\QuestionnaireAnswer;
use App\Models\QuestionnaireInstance;
use Illuminate\Http\Exceptions\HttpResponseException;

class QuestionnaireInstanceService
{
    public function getByQnrId(string $qnr_id)
    {
        $instance = QuestionnaireInstance::where('qnr_id', $qnr_id)->firstOrFail();

        // === CEK EXPIRED ===
        if ($instance->expired_at && now()->gt($instance->expired_at)) {
            // Update status di database agar CMS juga tahu
            if ($instance->status !== 'expired') {
                $instance->update(['status' => 'expired']);
            }

            throw new HttpResponseException(response()->json([
                'code' => 400,
                'status' => 'error',
                'message' => 'Questionnaire instance has expired.'
            ], 400));
        }

        // === CEK JAWABAN ===
        $isAnswered = QuestionnaireAnswer::where('qnr_id', $qnr_id)->exists();

        // Jika belum expired tapi sudah dijawab, pastikan status = answered
        if ($isAnswered && $instance->status !== 'answered') {
            $instance->update(['status' => 'answered']);
        }

        $response = $instance->toArray();
        $response['is_answered'] = $isAnswered;

        return $response;
    }

    public function markAsExpired(string $qnr_id): bool
    {
        $instance = QuestionnaireInstance::where('qnr_id', $qnr_id)->first();

        if ($instance && $instance->status !== 'expired') {
            $instance->update(['status' => 'expired']);
            return true;
        }

        return false;
    }
}