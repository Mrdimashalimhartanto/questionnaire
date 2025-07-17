<?php

namespace App\Services;

use App\Helpers\QuestionnaireHelper;
use App\Models\Questionnaire;
use App\Models\QuestionnaireAnswer;

class QuestionnaireAnswerService
{
    public function submitAnswer(string $questionnaireId, ?string $answersJson): QuestionnaireAnswer
    {
        $questionnaire = Questionnaire::where('questionnaire_id', $questionnaireId)->firstOrFail();

        if (!$questionnaire->questionnaire_json) {
            throw new \Exception('Questionnaire tidak memiliki struktur pertanyaan.');
        }

        // Generate default jika kosong
        if (empty($answersJson)) {
            $answersJson = QuestionnaireHelper::generateAnswerJsonFromQuestionnaire($questionnaire->questionnaire_json);
        }

        $decodedAnswers = json_decode($answersJson, true);

        if (!is_array($decodedAnswers) || count($decodedAnswers) < 1) {
            throw new \Exception('Isi answers_json tidak valid atau kosong.');
        }

        foreach ($decodedAnswers as $index => $item) {
            if (!isset($item['question']) || !isset($item['answer'])) {
                throw new \Exception("Jawaban ke-{$index} tidak lengkap (wajib ada 'question' dan 'answer').");
            }
        }

        return QuestionnaireAnswer::create([
            'questionnaire_id' => $questionnaireId,
            'answers_json' => json_encode($decodedAnswers),
        ]);
    }
}