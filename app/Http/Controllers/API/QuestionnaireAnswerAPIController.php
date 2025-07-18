<?php

namespace App\Http\Controllers\API;

use App\Helpers\QuestionnaireHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitQuestionnaireRequest;
use App\Models\Questionnaire;
use App\Models\QuestionnaireAnswer;
use App\Services\QuestionnaireAnswerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class QuestionnaireAnswerAPIController extends Controller
{
    protected $service;

    public function __construct(QuestionnaireAnswerService $service)
    {
        $this->service = $service;
    }
    public function submitQuestionnaire(SubmitQuestionnaireRequest $request)
    {
        try {
            $answer = $this->service->submitAnswer(
                $request->input('questionnaire_id'),
                $request->input('answers_json')
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Jawaban berhasil disimpan',
                'data' => $answer
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 422);
        }
    }

}