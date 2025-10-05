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

        if ($instance->expired_at && now()->gt($instance->expired_at)) {
            throw new HttpResponseException(response()->json([
                'code' => 400,
                'status' => 'error',
                'message' => 'Questionnaire instance has expired.'
            ], 400));
        }

        $isAnswered = QuestionnaireAnswer::where('qnr_id', $qnr_id)->exists();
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