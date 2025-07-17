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
    // public function submitQuestionnaire(Request $request)
    // {
    //     // ✅ Validasi hanya questionnaire_id & answers_json
    //     $validator = Validator::make($request->all(), [
    //         'questionnaire_id' => 'required|string|exists:questionnaires,questionnaire_id',
    //         'answers_json' => 'nullable|json', // dikirim dalam bentuk string JSON
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json([
    //             'status' => 'error',
    //             'message' => 'Validasi gagal',
    //             'errors' => $validator->errors()
    //         ], 422);
    //     }

    //     // ✅ Ambil data questionnaire
    //     $questionnaire = Questionnaire::where('questionnaire_id', $request->questionnaire_id)->first();

    //     if (!$questionnaire || !$questionnaire->questionnaire_json) {
    //         return response()->json([
    //             'status' => 'error',
    //             'message' => 'Data questionnaire tidak ditemukan atau tidak memiliki struktur pertanyaan.',
    //         ], 404);
    //     }

    //     // ✅ Decode string JSON dari frontend atau generate default jika kosong
    //     $answersJson = $request->answers_json;

    //     if (empty($answersJson)) {
    //         $answersJson = QuestionnaireHelper::generateAnswerJsonFromQuestionnaire($questionnaire->questionnaire_json);
    //     }

    //     $decodedAnswers = json_decode($answersJson, true);

    //     if (!is_array($decodedAnswers) || count($decodedAnswers) < 1) {
    //         return response()->json([
    //             'status' => 'error',
    //             'message' => 'Isi answers_json tidak valid atau kosong.',
    //         ], 422);
    //     }

    //     // ✅ Validasi setiap jawaban (wajib ada 'question' dan 'answer')
    //     foreach ($decodedAnswers as $index => $item) {
    //         if (!isset($item['question']) || !isset($item['answer'])) {
    //             return response()->json([
    //                 'status' => 'error',
    //                 'message' => "Data jawaban ke-{$index} tidak lengkap (wajib ada 'question' dan 'answer').",
    //                 'errors' => $item,
    //             ], 422);
    //         }
    //     }

    //     // ✅ Simpan ke DB tanpa user_id
    //     $answer = QuestionnaireAnswer::create([
    //         'questionnaire_id' => $request->questionnaire_id,
    //         'answers_json' => json_encode($decodedAnswers),
    //         // 'user_id' dihapus total
    //     ]);

    //     return response()->json([
    //         'status' => 'success',
    //         'message' => 'Jawaban berhasil disimpan',
    //         'data' => $answer
    //     ], 201);
    // }
}