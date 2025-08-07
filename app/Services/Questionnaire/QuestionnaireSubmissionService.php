<?php

namespace App\Services\Questionnaire;

use App\Helpers\QuestionnaireHelper;
use App\Jobs\GeneratePdfJob;
use App\Models\Questionnaire;
use App\Models\QuestionnaireAnswer;
use App\Models\QuestionnaireInstance;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class QuestionnaireSubmissionService
{
    public function submit(array $validated)
    {
        $qnr_id = $validated['qnr_id'];
        $answersJson = $validated['answers_json'] ?? null;

        // Cek sudah pernah dijawab
        if (QuestionnaireAnswer::where('qnr_id', $qnr_id)->exists()) {
            throw ValidationException::withMessages([
                'qnr_id' => ['Questionnaire ini sudah pernah dijawab.']
            ])->status(409);
        }

        // Ambil instance
        $instance = QuestionnaireInstance::where('qnr_id', $qnr_id)->first();
        if (!$instance) {
            throw ValidationException::withMessages([
                'qnr_id' => ['Instance questionnaire tidak ditemukan.']
            ])->status(404);
        }

        if (empty($instance->template_id)) {
            throw ValidationException::withMessages([
                'template_id' => ['Instance tidak memiliki template_questionnaire_id.']
            ])->status(422);
        }

        // Ambil template
        $template = Questionnaire::where('questionnaire_id', $instance->template_id)->first();
        if (!$template) {
            throw ValidationException::withMessages([
                'template_id' => ['Template questionnaire tidak ditemukan.']
            ])->status(404);
        }

        if (empty($template->questionnaire_json)) {
            throw ValidationException::withMessages([
                'questionnaire_json' => ['Template questionnaire tidak memiliki struktur pertanyaan (questionnaire_json kosong).']
            ])->status(422);
        }

        // Decode answers
        if (empty($answersJson)) {
            $answersJson = QuestionnaireHelper::generateAnswerJsonFromQuestionnaire($template->questionnaire_json);
        }
        $decodedAnswers = json_decode($answersJson, true);

        if (!is_array($decodedAnswers) || count($decodedAnswers) < 1) {
            throw ValidationException::withMessages([
                'answers_json' => ['Isi answers_json tidak valid atau kosong.']
            ])->status(422);
        }

        foreach ($decodedAnswers as $index => $item) {
            if (!isset($item['question']) || !isset($item['answer'])) {
                throw ValidationException::withMessages([
                    "answers_json.{$index}" => ["Data jawaban ke-{$index} tidak lengkap (wajib ada 'question' dan 'answer')."]
                ])->status(422);
            }
        }

        // Simpan jawaban
        $answer = QuestionnaireAnswer::create([
            'qnr_id' => $qnr_id,
            'questionnaire_id' => $template->questionnaire_id,
            'answers_json' => json_encode($decodedAnswers),
        ]);

        // Update instance
        $previousStatus = strtolower($instance->status);
        $instance->is_answered = true;
        if ($previousStatus !== 'answered') {
            $instance->status = 'answered';
            $instance->answered_at = now();
            if ($previousStatus === 'cancelled') {
                $instance->cancel_reason = 'User sudah menjawab questionnaire setelah sebelumnya dibatalkan.';
            }
        }
        $instance->save();

        // Callback ke broker
        QuestionnaireHelper::sendCallbackToBroker($instance, $answer);

        // Dispatch Job untuk generate PDF
        $fileName = $qnr_id;
        GeneratePdfJob::dispatch($qnr_id, $fileName);

        return $answer;
    }
}
