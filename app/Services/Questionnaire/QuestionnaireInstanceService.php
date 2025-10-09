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
     * Ambil questionnaire instance berdasarkan qnr_id (mendukung berbagai representasi)
     *
     * @param string $qnr_id
     * @return array
     *
     * @throws HttpResponseException ketika tidak ditemukan / expired
     */
    public function getByQnrId(string $qnr_id): array
    {
        $incoming = trim((string) $qnr_id);
        Log::debug('getByQnrId incoming', ['incoming' => $incoming]);

        // build candidate list (incoming, decoded, encoded variants)
        $candidates = $this->buildCandidates($incoming);

        // query grouped OR across columns
        $instance = QuestionnaireInstance::where(function ($q) use ($candidates) {
            foreach ($candidates as $cand) {
                $q->orWhere('qnr_id', $cand)
                    ->orWhere('qnr_code', $cand)
                    ->orWhere('encrypted_qnr_id', $cand);
            }
        })->first();

        if (!$instance) {
            Log::warning('QuestionnaireInstanceService: questionnaire not found', [
                'incoming' => $incoming,
                'candidates' => $candidates,
            ]);

            throw new HttpResponseException(response()->json([
                'code' => 404,
                'status' => 'error',
                'message' => 'Questionnaire not found'
            ], 404));
        }

        // === CEK EXPIRED ===
        $nowWib = Carbon::now('Asia/Jakarta');

        if ($instance->expired_at) {
            try {
                $expiredAt = Carbon::parse($instance->expired_at)->timezone('Asia/Jakarta');
            } catch (\Throwable $e) {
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
        // gunakan qnr_id asli dari instance untuk lookup answers (prefer qnr_id, fallback qnr_code)
        $lookupQnr = $instance->qnr_id ?: $instance->qnr_code;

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
     * Mark as expired (support same candidate logic)
     */
    public function markAsExpired(string $qnr_id): bool
    {
        $incoming = trim((string) $qnr_id);
        $candidates = $this->buildCandidates($incoming);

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
     * Build candidate keys to try when searching for an instance.
     * Tries: incoming, decode(incoming), encode(incoming if looks like QNR-...), also base64 variant of incoming.
     *
     * @param string $incoming
     * @return array
     */
    private function buildCandidates(string $incoming): array
    {
        $c = [];
        $c[] = $incoming;

        $decoded = null;

        // try decode (if incoming is encrypted token -> get QNR-00178)
        try {
            $decoded = QuestionnaireHelper::decodeQnrId($incoming, false); // false = don't require prefix
            if ($decoded) {
                $c[] = $decoded;
            }
        } catch (\Throwable $e) {
            Log::debug('buildCandidates decode failed', ['incoming' => $incoming, 'err' => $e->getMessage()]);
        }

        // if incoming already looks like a QNR code, add encoded variant
        if (str_starts_with($incoming, 'QNR-') || preg_match('/^QNR-\d+$/i', $incoming)) {
            try {
                $encoded = QuestionnaireHelper::decodeQnrId($incoming);
                if ($encoded) {
                    $c[] = $encoded;
                }
            } catch (\Throwable $e) {
                Log::debug('buildCandidates encode failed', ['incoming' => $incoming, 'err' => $e->getMessage()]);
            }
        }

        // if decode produced a QNR-... also add its encoded form
        if (!empty($decoded) && str_starts_with($decoded, 'QNR-')) {
            try {
                $encoded2 = QuestionnaireHelper::decodeQnrId($decoded);
                if ($encoded2) {
                    $c[] = $encoded2;
                }
            } catch (\Throwable $e) {
                Log::debug('buildCandidates encode2 failed', ['decoded' => $decoded, 'err' => $e->getMessage()]);
            }
        }

        // also add a "standard base64" variant (replace _ -> + and - -> /) and padded version
        $std = strtr($incoming, ['_' => '+', '-' => '/']);
        $pad = (4 - (strlen($std) % 4)) % 4;
        if ($pad) {
            $std .= str_repeat('=', $pad);
        }
        if ($std !== $incoming) {
            $c[] = $std;
        }

        // uniq & filter
        $c = array_values(array_unique(array_filter($c, fn($v) => $v !== null && $v !== '')));

        return $c;
    }


    /**
     * Decode JSON dengan aman
     */
    private function safeDecodeJson($json): ?array
    {
        if (is_array($json))
            return $json;
        if (empty($json))
            return null;
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : null;
    }
}
