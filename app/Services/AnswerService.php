<?php

namespace App\Services;

use App\Models\QuestionnaireInstance;

class AnswerService
{
    public function saveAnswers(string $qnr_id, ?array $answers): QuestionnaireInstance
    {
        $instance = QuestionnaireInstance::where('qnr_id', $qnr_id)->firstOrFail();
        $instance->answers_json = json_encode($answers, JSON_UNESCAPED_UNICODE);
        $instance->save();

        return $instance;
    }
}