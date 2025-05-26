<?php

namespace App\Http\Controllers;

use App\Helpers\LogHelper;
use App\Helpers\MaskHelper;
use App\Helpers\QuestionnaireHelper;
use App\Helpers\ResponseFormatter;
use App\Models\Questionnaire;
use App\Models\QuestionnaireAnswer;
use App\Models\QuestionnaireInstance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class QuestionnaireInstanceController extends Controller
{
    // public function createFromTemplate(Request $request)
    // {
    //     // ✅ Validasi input
    //     $request->validate([
    //         'template_questionnaire_id' => 'required|string|exists:questionnaires,questionnaire_id',
    //     ]);

    //     try {
    //         // ✅ Ambil data template berdasarkan questionnaire_id
    //         $template = Questionnaire::where('questionnaire_id', $request->template_questionnaire_id)->firstOrFail();

    //         // ✅ Buat instance baru berdasarkan template
    //         $instance = QuestionnaireInstance::create([
    //             'template_questionnaire_id' => $template->questionnaire_id,
    //             'questionnaire_name' => $template->questionnaire_name,
    //             'questionnaire_description' => $template->questionnaire_description,
    //             'questionnaire_json' => $template->questionnaire_json,
    //         ]);

    //         // ✅ Generate masking QNR ID
    //         $maskedQnrId = MaskHelper::encodeQnrId($instance->qnr_id);

    //         // ✅ Buat URL akses dengan masking ID
    //         $accessUrl = url("https://questionnaire-v2.vercel.app/questionnaire/{$maskedQnrId}");

    //         // ✅ Logging
    //         LogHelper::logQuestionnaireChange(
    //             questionnaireIdOrCode: $instance->qnr_id,
    //             action: 'create_from_template',
    //             oldData: $template->toArray(),
    //             newData: $instance->toArray()
    //         );

    //         // ✅ Return response
    //         return ResponseFormatter::success([
    //             'qnr_id' => $instance->qnr_id,
    //             'access_url' => $accessUrl,
    //             'data' => $instance,
    //         ], 'Instance created successfully')->setStatusCode(201);

    //     } catch (\Exception $e) {
    //         // ✅ Logging error
    //         LogHelper::logQuestionnaireChange(
    //             questionnaireIdOrCode: null,
    //             action: 'create_from_template_error',
    //             oldData: null,
    //             newData: ['error' => $e->getMessage()]
    //         );

    //         return ResponseFormatter::error(null, 'Failed to create instance', 500);
    //     }
    // }

    public function submitAnswer(Request $request, $qnr_id)
    {
        $instance = QuestionnaireInstance::where('qnr_id', $qnr_id)->firstOrFail();

        $validated = $request->validate([
            'answers_json' => 'nullable|json',
        ]);

        $instance->answers_json = json_encode($validated['answers_json'], JSON_UNESCAPED_UNICODE);
        $instance->save();

        return ResponseFormatter::success($instance, 'Jawaban berhasil disimpan');
    }




    // TODO: submit yang digunakan oleh frontend untuk jawab questionnaire nya
    public function submitQuestionnaire(Request $request)
    {
        // ✅ Validasi hanya qnr_id & answers_json
        $validator = Validator::make($request->all(), [
            'qnr_id' => 'required|string|exists:questionnaire_instances,qnr_id',
            'answers_json' => 'nullable|json',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        // ✅ Cek apakah sudah pernah dijawab
        $existingAnswer = QuestionnaireAnswer::where('qnr_id', $request->qnr_id)->first();
        if ($existingAnswer) {
            return response()->json([
                'status' => 'error',
                'message' => 'Questionnaire ini sudah pernah dijawab.',
            ], 409); // 409 Conflict
        }

        // ✅ Ambil instance
        $instance = QuestionnaireInstance::where('qnr_id', $request->qnr_id)->first();

        if (!$instance) {
            return response()->json([
                'status' => 'error',
                'message' => 'Instance questionnaire tidak ditemukan.',
            ], 404);
        }

        // ✅ Validasi apakah instance punya template_questionnaire_id
        if (empty($instance->template_id)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Instance tidak memiliki template_questionnaire_id.',
            ], 422);
        }

        // ✅ Ambil template questionnaire
        $template = Questionnaire::where('questionnaire_id', $instance->template_id)->first();

        if (!$template) {
            return response()->json([
                'status' => 'error',
                'message' => 'Template questionnaire tidak ditemukan.',
            ], 404);
        }

        if (empty($template->questionnaire_json)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Template questionnaire tidak memiliki struktur pertanyaan (questionnaire_json kosong).',
            ], 422);
        }

        // ✅ Decode string JSON dari frontend atau generate default jika kosong
        $answersJson = $request->answers_json;

        if (empty($answersJson)) {
            $answersJson = QuestionnaireHelper::generateAnswerJsonFromQuestionnaire($template->questionnaire_json);
        }

        $decodedAnswers = json_decode($answersJson, true);

        if (!is_array($decodedAnswers) || count($decodedAnswers) < 1) {
            return response()->json([
                'status' => 'error',
                'message' => 'Isi answers_json tidak valid atau kosong.',
            ], 422);
        }

        // ✅ Validasi setiap jawaban
        foreach ($decodedAnswers as $index => $item) {
            if (!isset($item['question']) || !isset($item['answer'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => "Data jawaban ke-{$index} tidak lengkap (wajib ada 'question' dan 'answer').",
                    'errors' => $item,
                ], 422);
            }
        }

        // ✅ Simpan jawaban ke database
        $answer = QuestionnaireAnswer::create([
            'qnr_id' => $request->qnr_id,
            'questionnaire_id' => $template->questionnaire_id,
            'answers_json' => json_encode($decodedAnswers),
        ]);

        // ✅ UPDATE is_answered = true di questionnaire_instances
        $instance->is_answered = true;
        $instance->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Jawaban berhasil disimpan',
            'data' => $answer
        ], 201);
    }


    public function show($qnr_id)
    {
        $instance = QuestionnaireInstance::where('qnr_id', $qnr_id)->firstOrFail();

        // ✅ Tambahkan flag apakah sudah dijawab
        $isAnswered = QuestionnaireAnswer::where('qnr_id', $qnr_id)->exists();

        // ✅ Gabungkan ke dalam response
        $instanceWithFlag = $instance->toArray();
        $instanceWithFlag['is_answered'] = $isAnswered;

        return ResponseFormatter::success(
            data: $instanceWithFlag,
            message: 'Instance loaded'
        );
    }
}
