<?php

namespace App\Services\Questionnaire;

use App\Models\QuestionnaireInstance;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class QuestionnaireStatusService
{
    public function getStatus(string $qnr_id): string
    {
        $questionnaire = QuestionnaireInstance::where('qnr_id', $qnr_id)->first();

        if (!$questionnaire) {
            throw new ModelNotFoundException('Questionnaire not found.');
        }

        return $questionnaire->status;
    }
}