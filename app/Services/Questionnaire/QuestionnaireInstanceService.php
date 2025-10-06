<?php

namespace App\Services\Questionnaire;

use App\Models\QuestionnaireAnswer;
use App\Models\QuestionnaireInstance;
use Illuminate\Support\Facades\Log;

class QuestionnaireInstanceService
{
    /**
     * Ambil questionnaire instance berdasarkan qnr_id.
     *
     * Mengembalikan array data instance.
     * Jika error atau expired, lempar exception dengan pesan bermakna.
     *
     * @param string $qnr_id
     * @return array
     * @throws \Throwable
     */
    public function getByQnrId(string $qnr_id)
    {
        try {
            // Ambil instance berdasarkan qnr_id
            $instance = QuestionnaireInstance::where('qnr_id', $qnr_id)->first();

            if (!$instance) {
                Log::info("QuestionnaireInstance not found in DB", ['qnr_id' => $qnr_id]);
                throw new \RuntimeException("QuestionnaireInstance not found: {$qnr_id}");
            }

            // ===== CEK EXPIRED =====
            if ($this->isExpired($instance)) {
                $this->markAsExpired($qnr_id, true);
                throw new \RuntimeException("Questionnaire instance has expired.");
            }

            // ===== CEK JAWABAN =====
            $isAnswered = QuestionnaireAnswer::where('qnr_id', $qnr_id)->exists();

            if ($isAnswered && $instance->status !== QuestionnaireInstance::STATUS_ANSWERED) {
                try {
                    $instance->update(['status' => QuestionnaireInstance::STATUS_ANSWERED]);
                    Log::info("QuestionnaireInstance auto-marked as answered", ['qnr_id' => $qnr_id]);
                } catch (\Throwable $e) {
                    Log::warning("Failed to update instance status to answered", [
                        'qnr_id' => $qnr_id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            // ===== SIAPKAN RESPONSE =====
            $response = $instance
                ->makeHidden(['created_at', 'updated_at'])
                ->toArray();

            // Decode JSON field jika valid
            $response['questionnaire_json'] = $this->safeDecodeJson(
                $response['questionnaire_json'] ?? null,
                $qnr_id
            );

            $response['is_answered'] = (bool) $isAnswered;

            return $response;

        } catch (\Throwable $e) {
            Log::error("❌ Service getByQnrId failed", [
                'qnr_id' => $qnr_id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Menandai instance sebagai expired (digunakan oleh job atau service internal)
     *
     * @param string $qnr_id
     * @param bool $silent Jika true, tidak melempar exception bila gagal
     * @return bool
     */
    public function markAsExpired(string $qnr_id, bool $silent = false): bool
    {
        try {
            $instance = QuestionnaireInstance::where('qnr_id', $qnr_id)->first();

            if (!$instance) {
                Log::warning("markAsExpired: Instance not found", ['qnr_id' => $qnr_id]);
                return false;
            }

            if ($instance->status !== QuestionnaireInstance::STATUS_EXPIRED) {
                $instance->update(['status' => QuestionnaireInstance::STATUS_EXPIRED]);
                Log::info("QuestionnaireInstance marked as expired", [
                    'qnr_id' => $qnr_id,
                    'expired_at' => $instance->expired_at,
                ]);
            }

            return true;

        } catch (\Throwable $e) {
            Log::error("Failed to markAsExpired", [
                'qnr_id' => $qnr_id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            if (!$silent) {
                throw $e;
            }

            return false;
        }
    }

    /**
     * Mengecek apakah instance sudah expired (guard null & invalid date)
     *
     * @param \App\Models\QuestionnaireInstance $instance
     * @return bool
     */
    private function isExpired(QuestionnaireInstance $instance): bool
    {
        if (empty($instance->expired_at)) {
            return false;
        }

        try {
            return now()->gt($instance->expired_at);
        } catch (\Throwable $e) {
            Log::warning("Invalid expired_at format detected", [
                'qnr_id' => $instance->qnr_id,
                'expired_at' => $instance->expired_at,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Decode JSON dengan aman dan fallback ke null jika invalid.
     *
     * @param string|null $json
     * @param string $qnr_id
     * @return array|null
     */
    private function safeDecodeJson(?string $json, string $qnr_id): ?array
    {
        if (empty($json)) {
            return [];
        }

        $decoded = json_decode($json, true);

        if (json_last_error() === JSON_ERROR_NONE) {
            return $decoded;
        }

        Log::warning("Malformed questionnaire_json detected", [
            'qnr_id' => $qnr_id,
            'json_error' => json_last_error_msg(),
        ]);

        return null;
    }
}
