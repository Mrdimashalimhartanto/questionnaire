<?php

namespace App\Http\Controllers\API;

use App\Helpers\LogHelper;
use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Http\Requests\BrokerCreateTemplateRequest;
use App\Models\QuestionnaireAnswer;
use App\Models\QuestionnaireInstance;
use App\Services\QuestionnaireInstanceService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BrokerApiController extends Controller
{

    public function brokerCreateTemplate(BrokerCreateTemplateRequest $request, QuestionnaireInstanceService $service)
    {
        try {
            $data = $service->createFromTemplate($request->validated(), $request->broker);

            return response()->json([
                'code' => 201,
                'status' => 'success bro buat questionnaire',
                'data' => $data,
            ], 201);
        } catch (Exception $e) {
            LogHelper::logQuestionnaireChange(
                questionnaireIdOrCode: null,
                action: 'create_from_template_error',
                oldData: null,
                newData: ['error' => $e->getMessage()]
            );

            Log::error('CREATE_TEMPLATE_FAILED', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'code' => 500,
                'status' => 'error',
                'message' => $e->getMessage(),
                'data' => null,
            ], 500);
        }
    }


    public function getAllTemplates(Request $request)
    {
        $broker = $request->get('broker');

        // 🔍 Ambil semua data dari broker_questionnaires milik broker
        $templates = DB::table('broker_questionnaires')
            ->where('broker_id', $broker->id)
            ->orderByDesc('created_at')
            ->get();

        // 🔍 Ambil daftar qnr_id yang sudah dijawab
        $answeredQnrIds = DB::table('questionnaire_answers')
            ->whereIn('qnr_id', $templates->pluck('qnr_id'))
            ->pluck('qnr_id')
            ->toArray();

        // ✅ Format data
        $data = $templates->map(function ($item) use ($answeredQnrIds) {
            return [
                'qnr_id' => $item->qnr_id,
                'question_template_code' => $item->question_template_code,
                'external_id' => $item->external_id,
                'questionnaire_url' => $item->questionnaire_url,
                'status_template' => in_array($item->qnr_id, $answeredQnrIds) ? 'answered' : 'not answered',
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ];
        });

        return ResponseFormatter::success($data, 'All broker questionnaire templates retrieved');
    }


    public function checkTemplateQuestionnaire($qnr_id, Request $request)
    {
        $broker = $request->get('broker'); // ✅ dari middleware broker

        // ✅ Ambil data dari broker_questionnaires berdasarkan qnr_id & broker_id
        $template = DB::table('broker_questionnaires')
            ->where('qnr_id', $qnr_id)
            ->where('broker_id', $broker->id)
            ->orderByDesc('created_at')
            ->first();

        // ❌ Jika tidak ditemukan
        if (!$template) {
            return ResponseFormatter::error([
                'qnr_id' => $qnr_id,
                'broker_id' => $broker->id,
            ], 'QNR not found or not owned by this broker', 404);
        }

        // ✅ Anggap template sudah "used" karena sudah dibuat instance QNR
        $status = 'used';

        // ✅ Tambahkan pengecekan apakah sudah dijawab
        $isAnswered = DB::table('questionnaire_answers')
            ->where('qnr_id', $qnr_id)
            ->exists();

        $answerStatus = $isAnswered ? 'answered' : 'not answered';

        // ✅ Kembalikan response sukses
        return ResponseFormatter::success([
            'qnr_id' => $template->qnr_id,
            'question_template_code' => $template->question_template_code,
            'external_id' => $template->external_id,
            'questionnaire_url' => $template->questionnaire_url,
            'broker_id' => $template->broker_id,
            'status_template' => $status,
            'is_answered' => $answerStatus, // ✅ tambahan status jawaban
            'created_at' => $template->created_at,
            'updated_at' => $template->updated_at,
        ], 'Questionnaire instance found');
    }


    public function listByBroker(Request $request)
    {
        // ✅ Ambil broker dari middleware AuthenticateBroker
        $broker = $request->get('broker'); // diset via middleware dari header X-Api-Key & X-Secret-Key

        // ✅ Ambil questionnaire instance yang dimiliki broker
        $questionnaires = $broker->questionnaireInstances()
            ->select('id', 'qnr_id', 'broker_id', 'questionnaire_name', 'questionnaire_description', 'questionnaire_json', 'created_at')
            ->orderByDesc('created_at')
            ->get();

        // ✅ Jika tidak ada data questionnaire
        if ($questionnaires->isEmpty()) {
            return response()->json([
                'code' => 200,
                'status' => 'success',
                'message' => 'X-Api-Key & X-Secret-Key sudah sesuai tapi broker ini belum memiliki questionnaire',
                'data' => [],
            ], 200);
        }

        // ✅ Format response
        $result = [
            'broker_id' => $broker->id,
            'broker_name' => $broker->broker_name,
            'questionnaires' => $questionnaires->map(fn($q) => [
                'qnr_id' => $q->qnr_id,
                'questionnaire_name' => $q->questionnaire_name,
                'questionnaire_description' => $q->questionnaire_description,
                'questionnaire_json' => $q->questionnaire_json,
                'created_at' => $q->created_at->toDateTimeString(),
            ]),
        ];

        return ResponseFormatter::success(
            data: $result,
            message: 'Daftar questionnaire milik broker berhasil diambil'
        );
    }

    public function getQuestionnaireAnswers($qnr_id)
    {
        // ✅ Cek apakah QNR ID valid
        $instance = QuestionnaireInstance::where('qnr_id', $qnr_id)->first();

        if (!$instance) {
            return response()->json([
                'code' => 404,
                'status' => 'error',
                'message' => 'QNR ID tidak ditemukan.',
            ], 404);
        }

        // ✅ Ambil jawaban berdasarkan QNR ID
        $answers = QuestionnaireAnswer::where('qnr_id', $qnr_id)
            ->select('qnr_id', 'questionnaire_id', 'answers_json')
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json([
            'code' => 200,
            'status' => 'success',
            'message' => 'Jawaban questionnaire berhasil diambil',
            'data' => [
                'qnr_id' => $qnr_id,
                'answers' => $answers,
            ]
        ]);
    }

    public function inquiryQuestionnaire($qnr_id, Request $request)
    {
        $broker = $request->broker;

        // ✅ Ambil instance yang cocok
        $instance = QuestionnaireInstance::with('questionnaire')
            ->where('qnr_id', $qnr_id)
            ->where('broker_id', $broker->id)
            ->first();

        if (!$instance) {
            return response()->json([
                'code' => 404,
                'status' => 'error',
                'message' => 'Questionnaire tidak ditemukan atau tidak milik broker ini'
            ], 404);
        }

        if (!$instance->questionnaire) {
            return response()->json([
                'code' => 404,
                'status' => 'error',
                'message' => 'Template Questionnaire Tidak ditemukan'
            ], 404);
        }

        // ✅ Decode questionnaire_json jika masih berupa string
        $questionnaireJson = $instance->questionnaire->questionnaire_json;
        $decodedJson = is_string($questionnaireJson)
            ? json_decode($questionnaireJson, true)
            : $questionnaireJson;

        return response()->json([
            'code' => 200,
            'status' => 'success',
            'message' => 'Data questionnaire berhasil ditemukan',
            'data' => [
                'qnr_id' => $instance->qnr_id,
                'template_id' => $instance->template_id,
                'is_answered' => (bool) $instance->is_answered,
                'questionnaire_name' => $instance->questionnaire->questionnaire_name,
                'questionnaire_description' => $instance->questionnaire->questionnaire_description,
                'questionnaire_json' => $decodedJson, // ✅ sudah didecode
                'created_at' => $instance->created_at,
            ]
        ]);
    }

}
