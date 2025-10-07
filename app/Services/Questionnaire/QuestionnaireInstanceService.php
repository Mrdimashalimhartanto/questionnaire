<?php

namespace App\Services\Questionnaire;

use App\Helpers\QuestionnaireHelper;
use App\Models\QuestionnaireAnswer;
use App\Models\QuestionnaireInstance;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class QuestionnaireInstanceService
{
    /**
     * Ambil questionnaire instance berdasarkan qnr_id (mendukung token terenkripsi / kode human-friendly)
     *
     * @param string $qnr_id
     * @return array
     *
     * @throws HttpResponseException ketika tidak ditemukan / expired
     */
    public function getByQnrId(string $qnr_id): array
    {
        // 1) coba decode token (jika frontend mengirim token terenkripsi)
        $decoded = QuestionnaireHelper::decodeQnrId($qnr_id);

        // prefer decoded if ada, tapi tetap perbolehkan fallback ke original
        $candidates = array_filter([
            $decoded,
            $qnr_id
        ]);

        // 2) cari di beberapa kolom: qnr_id, qnr_code (human code), encrypted_qnr_id (public token)
        $instance = QuestionnaireInstance::where(function ($q) use ($candidates, $qnr_id) {
            foreach ($candidates as $cand) {
                $q->orWhere('qnr_id', $cand);
                $q->orWhere('qnr_code', $cand);
                $q->orWhere('encrypted_qnr_id', $cand);
            }

            // juga coba langsung match encrypted token column with original incoming string
            $q->orWhere('encrypted_qnr_id', $qnr_id);
        })->first();

        if (!$instance) {
            Log::warning('QuestionnaireInstanceService: questionnaire not found', [
                'incoming' => $qnr_id,
                'decoded' => $decoded,
            ]);

            throw new HttpResponseException(response()->json([
                'code' => 404,
                'status' => 'error',
                'message' => 'Questionnaire not found'
            ], 404));
        }

        // === CEK EXPIRED ===
        $nowWib = Carbon::now('Asia/Jakarta');

        // ensure expired_at parsed as timezone-aware
        if ($instance->expired_at) {
            try {
                $expiredAt = Carbon::parse($instance->expired_at)->timezone('Asia/Jakarta');
            } catch (\Throwable $e) {
                // fallback: consider it not expired if parsing gagal, namun log
                Log::error('Failed to parse expired_at', ['expired_at' => $instance->expired_at, 'err' => $e->getMessage()]);
                $expiredAt = null;
            }

            if ($expiredAt && $nowWib->gt($expiredAt)) {
                if ($instance->status !== 'expired') {
                    try {
                        $instance->update(['status' => 'expired']);
                    } catch (\Throwable $_) {
                        Log::warning('Failed to update instance status to expired', ['id' => $instance->id]);
                    }
                }

                throw new HttpResponseException(response()->json([
                    'code' => 400,
                    'status' => 'error',
                    'message' => 'Questionnaire instance has expired.'
                ], 400));
            }
        }

        // === CEK JAWABAN ===
        // gunakan qnr_id asli yang disimpan di instance untuk lookup answers
        $lookupQnr = $instance->qnr_id ?? $instance->qnr_code;

        $isAnswered = QuestionnaireAnswer::where('qnr_id', $lookupQnr)->exists();

        if ($isAnswered && $instance->status !== 'answered') {
            try {
                $instance->update(['status' => 'answered']);
            } catch (\Throwable $e) {
                Log::warning('Failed to update instance status to answered', ['id' => $instance->id, 'err' => $e->getMessage()]);
            }
        }

        // === SAFE DECODE QUESTIONNAIRE JSON ===
        $questionnaireData = $this->safeDecodeJson($instance->questionnaire_json);

        // === BUILD RESPONSE ===
        $response = $instance->toArray();
        $response['questionnaire_json'] = $questionnaireData;
        $response['is_answered'] = $isAnswered;

        // ensure created_at & expired_at in Asia/Jakarta string format (if present)
        try {
            $response['created_at'] = $instance->created_at
                ? Carbon::parse($instance->created_at)->timezone('Asia/Jakarta')->toDateTimeString()
                : null;
        } catch (\Throwable $e) {
            $response['created_at'] = $instance->created_at;
        }

        try {
            $response['expired_at'] = $instance->expired_at
                ? Carbon::parse($instance->expired_at)->timezone('Asia/Jakarta')->toDateTimeString()
                : null;
        } catch (\Throwable $e) {
            $response['expired_at'] = $instance->expired_at;
        }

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
        // support decode / candidates sama seperti getByQnrId
        $decoded = QuestionnaireHelper::decodeQnrId($qnr_id);
        $candidates = array_filter([$decoded, $qnr_id]);

        $instance = QuestionnaireInstance::where(function ($q) use ($candidates) {
            foreach ($candidates as $cand) {
                $q->orWhere('qnr_id', $cand)
                    ->orWhere('qnr_code', $cand)
                    ->orWhere('encrypted_qnr_id', $cand);
            }
        })->first();

        if ($instance && $instance->status !== 'expired') {
            try {
                $instance->update(['status' => 'expired']);
                return true;
            } catch (\Throwable $e) {
                Log::warning('markAsExpired update failed', ['qnr_id' => $qnr_id, 'err' => $e->getMessage()]);
                return false;
            }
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
