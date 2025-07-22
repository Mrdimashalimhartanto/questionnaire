<?php

namespace App\Services\Questionnaire;

use App\Helpers\QuestionnaireHelper;
use App\Models\Questionnaire;
use App\Models\QuestionnaireAnswer;
use App\Models\QuestionnaireInstance;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuestionnaireSubmissionService
{
    public function submit(string $qnr_id, ?string $answers_json)
    {
        // Check duplikat jawaban
        if (QuestionnaireAnswer::where('qnr_id', $qnr_id)->exists()) {
            throw ValidationException::withMessages([
                'qnr_id' => ['Questionnaire ini sudah pernah dijawab.'],
            ]);
        }

        // Ambil instance
        $instance = QuestionnaireInstance::where('qnr_id', $qnr_id)->first();
        if (!$instance) {
            throw ValidationException::withMessages([
                'qnr_id' => ['Instance questionnaire tidak ditemukan.'],
            ]);
        }

        if (!$instance->template_id) {
            throw ValidationException::withMessages([
                'template_id' => ['Instance tidak memiliki template_questionnaire_id.'],
            ]);
        }

        // Ambil template
        $template = Questionnaire::where('questionnaire_id', $instance->template_id)->first();
        if (!$template) {
            throw ValidationException::withMessages([
                'template' => ['Template questionnaire tidak ditemukan.'],
            ]);
        }

        if (empty($template->questionnaire_json)) {
            throw ValidationException::withMessages([
                'questionnaire_json' => ['Template tidak memiliki struktur pertanyaan.'],
            ]);
        }

        // Decode jawaban
        $decodedAnswers = $answers_json
            ? json_decode($answers_json, true)
            : QuestionnaireHelper::generateAnswerJsonFromQuestionnaire($template->questionnaire_json);

        if (!is_array($decodedAnswers) || count($decodedAnswers) === 0) {
            throw ValidationException::withMessages([
                'answers_json' => ['Isi answers_json tidak valid atau kosong.'],
            ]);
        }

        // Validasi struktur jawaban
        foreach ($decodedAnswers as $index => $item) {
            if (!isset($item['question']) || !array_key_exists('answer', $item)) {
                throw ValidationException::withMessages([
                    "answers_json[$index]" => ['Jawaban tidak lengkap (wajib ada question dan answer).'],
                ]);
            }
        }

        // (Opsional) Validasi agreement:
        // $this->validateAgreements($decodedAnswers, ['agreement', 'setuju_pinjaman']);

        // Simpan transaksi
        return DB::transaction(function () use ($decodedAnswers, $qnr_id, $template, $instance) {
            $answer = QuestionnaireAnswer::create([
                'qnr_id' => $qnr_id,
                'questionnaire_id' => $template->questionnaire_id,
                'answers_json' => json_encode($decodedAnswers, JSON_UNESCAPED_UNICODE),
            ]);

            // Update status
            $prevStatus = strtolower($instance->status);
            $instance->is_answered = true;

            if ($prevStatus !== 'answered') {
                $instance->status = 'answered';
                $instance->answered_at = now();

                if ($prevStatus === 'cancelled') {
                    $instance->cancel_reason = 'User sudah menjawab questionnaire setelah sebelumnya dibatalkan.';
                }
            }

            $instance->save();

            // Callback ke broker
            QuestionnaireHelper::sendCallbackToBroker($instance);

            return $answer;
        });
    }

    // OPTIONAL: Validasi khusus untuk pertanyaan boolean seperti agreement
    protected function validateAgreements(array $answers, array $requiredKeys): void
    {
        foreach ($requiredKeys as $key) {
            $found = collect($answers)->firstWhere('question', $key);
            if (!$found || $found['answer'] !== true) {
                throw ValidationException::withMessages([
                    $key => ["Pernyataan persetujuan '$key' wajib disetujui."],
                ]);
            }
        }
    }
}
