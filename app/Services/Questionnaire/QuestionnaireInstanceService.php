<?php

namespace App\Services\Questionnaire;

use App\Models\QuestionnaireAnswer;
use App\Models\QuestionnaireInstance;
use Illuminate\Http\Exceptions\HttpResponseException;
use Carbon\Carbon;

class QuestionnaireInstanceService
{
    /**
     * Ambil questionnaire instance berdasarkan qnr_id
     * 
     * @param string $qnr_id
     * @return array
     */
    public function getByQnrId(string $qnr_id): array
    {
        $instance = QuestionnaireInstance::where('qnr_id', $qnr_id)->firstOrFail();

        // === CEK EXPIRED ===
        $nowWib = Carbon::now('Asia/Jakarta');

        if ($instance->expired_at && $nowWib->gt(Carbon::parse($instance->expired_at)->timezone('Asia/Jakarta'))) {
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

        if ($isAnswered && $instance->status !== 'answered') {
            $instance->update(['status' => 'answered']);
        }

        // === SAFE DECODE QUESTIONNAIRE JSON ===
        $questionnaireData = $this->safeDecodeJson($instance->questionnaire_json);

        // === BUILD RESPONSE ===
        $response = $instance->toArray();
        $response['questionnaire_json'] = $questionnaireData;
        $response['is_answered'] = $isAnswered;
        $response['created_at'] = Carbon::parse($instance->created_at)->timezone('Asia/Jakarta')->toDateTimeString();
        $response['expired_at'] = $instance->expired_at
            ? Carbon::parse($instance->expired_at)->timezone('Asia/Jakarta')->toDateTimeString()
            : null;

        return $response;
    }

    /**
     * Tandai questionnaire instance sebagai expired
     * 
     * @param string $qnr_id
     * @return bool
     */
    public function markAsExpired(string $qnr_id): bool
    {
        $instance = QuestionnaireInstance::where('qnr_id', $qnr_id)->first();

        if ($instance && $instance->status !== 'expired') {
            $instance->update(['status' => 'expired']);
            return true;
        }

        return false;
    }

    /**
     * Decode JSON dengan aman
     * 
     * @param string|array|null $json
     * @return array|null
     */
    private function safeDecodeJson($json): ?array
    {
        if (is_array($json)) {
            return $json; // sudah array, langsung kembalikan
        }

        if (empty($json)) {
            return null;
        }

        $decoded = json_decode($json, true);

        // jika json tidak valid, tetap return null
        return is_array($decoded) ? $decoded : null;
    }
}
