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
     * Mengembalikan array data instance. Jika terjadi error, melempar exception
     * dengan pesan yang jelas. Semua error akan di-log lengkap di sini.
     *
     * @param string $qnr_id
     * @return array
     * @throws \Throwable
     */
    public function getByQnrId(string $qnr_id)
    {
        try {
            // ambil model (jangan firstOrFail() supaya kita bisa log dan lempar exception yg bermakna)
            $instance = QuestionnaireInstance::where('qnr_id', $qnr_id)->first();

            if (!$instance) {
                // log info & throw exception bermakna
                Log::info("QuestionnaireInstance not found in DB", ['qnr_id' => $qnr_id]);
                throw new \RuntimeException("QuestionnaireInstance not found: {$qnr_id}");
            }

            // === CEK EXPIRED ===
            if ($instance->expired_at && now()->gt($instance->expired_at)) {
                // Update status di database agar CMS juga tahu (jika belum di-set)
                if ($instance->status !== 'expired') {
                    try {
                        $instance->update(['status' => 'expired']);
                        Log::info("QuestionnaireInstance auto-expired (service)", [
                            'qnr_id' => $qnr_id,
                            'expired_at' => $instance->expired_at,
                        ]);
                    } catch (\Throwable $e) {
                        // log tapi lanjut (jangan crash update failure)
                        Log::warning("Failed to update status to expired", [
                            'qnr_id' => $qnr_id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }

                // throw exception bermakna (controller harus tangani dan mengembalikan 410/400)
                throw new \RuntimeException("Questionnaire instance has expired.");
            }

            // === CEK JAWABAN ===
            $isAnswered = QuestionnaireAnswer::where('qnr_id', $qnr_id)->exists();

            // Jika belum expired tapi sudah dijawab, pastikan status = answered
            if ($isAnswered && $instance->status !== 'answered') {
                try {
                    $instance->update(['status' => 'answered']);
                } catch (\Throwable $e) {
                    // log saja, jangan crash
                    Log::warning("Failed to update instance status to answered", [
                        'qnr_id' => $qnr_id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            // safe-convert model ke array
            $response = $instance->toArray();

            // safe-parse questionnaire_json jika string dan valid
            if (isset($response['questionnaire_json']) && is_string($response['questionnaire_json'])) {
                $decoded = json_decode($response['questionnaire_json'], true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $response['questionnaire_json'] = $decoded;
                } else {
                    Log::warning("Invalid questionnaire_json for instance (malformed JSON)", [
                        'qnr_id' => $qnr_id,
                        'json_error' => json_last_error_msg(),
                    ]);
                    // fallback: biarkan sebagai string atau set null, disesuaikan kebutuhan
                    $response['questionnaire_json'] = null;
                }
            }

            $response['is_answered'] = (bool) $isAnswered;

            return $response;
        } catch (\Throwable $e) {
            // LOG lengkap supaya tidak muncul {"error":""} lagi
            Log::error("❌ Service getByQnrId failed", [
                'qnr_id' => $qnr_id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Rethrow supaya caller (controller) dapat menentukan respons HTTP.
            throw $e;
        }
    }

    /**
     * Tandai instance sebagai expired (dipanggil job)
     *
     * @param string $qnr_id
     * @return bool
     */
    public function markAsExpired(string $qnr_id): bool
    {
        try {
            $instance = QuestionnaireInstance::where('qnr_id', $qnr_id)->first();

            if ($instance && $instance->status !== 'expired') {
                $instance->update(['status' => 'expired']);
                Log::info("QuestionnaireInstance marked expired", ['qnr_id' => $qnr_id]);
                return true;
            }

            return false;
        } catch (\Throwable $e) {
            Log::error("Failed markAsExpired", [
                'qnr_id' => $qnr_id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return false;
        }
    }
}
