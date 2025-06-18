<?php

namespace App\Http\Controllers\API;

use App\Helpers\LogHelper;
use App\Helpers\MaskHelper;
use App\Helpers\QuestionnaireHelper;
use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Models\Broker;
use App\Models\BrokerQuestionnaire;
use App\Models\Questionnaire;
use App\Models\QuestionnaireAnswer;
use App\Models\QuestionnaireInstance;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BrokerApiController extends Controller
{

    /**
     * @OA\Post(
     *     path="/api/v1/broker/create-template",
     *     summary="Create Questionnaire Instance from Template (by Broker)",
     *     description="Digunakan oleh broker untuk membuat instance questionnaire berdasarkan template tertentu. Validasi akan mengecek apakah external_id sudah digunakan sebelumnya dan apakah questionnaire sudah pernah dijawab.",
     *     tags={"Broker"},
     *     security={
     *         {"ApiKeyAuth": {}, "SecretKeyAuth": {}}
     *     },
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"external_id", "template_id"},
     *             @OA\Property(property="external_id", type="string", example="EXT-20250522-0001"),
     *             @OA\Property(property="template_id", type="string", example="QTC-00005")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Questionnaire instance berhasil dibuat",brokerCreateTemplate
     *         @OA\JsonContent(
     *             @OA\Property(property="code", type="integer", example=201),
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=21),
     *                 @OA\Property(property="eksternal_id", type="string", example="EXT-20250522-0001"),
     *                 @OA\Property(property="qnr_id", type="string", example="QNR-00021"),
     *                 @OA\Property(property="broker_id", type="integer", example=1),
     *                 @OA\Property(property="question_template_code", type="string", example="QTC-00005"),
     *                 @OA\Property(property="questionnaire_url", type="string", example="https://frontend-app.com/questionnaire/eW9vMTIzNDU=")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=409,
     *         description="External ID sudah digunakan sebelumnya atau questionnaire telah dijawab",
     *         @OA\JsonContent(
     *             @OA\Property(property="code", type="integer", example=409),
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="External ID ini sudah digunakan dan questionnaire-nya sudah dijawab.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error saat membuat instance",
     *         @OA\JsonContent(
     *             @OA\Property(property="code", type="integer", example=500),
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Failed to create instance"),
     *             @OA\Property(property="error", type="string", example="FRONTEND_URL tidak ditemukan di .env")
     *         )
     *     )
     * )
     */


    public function brokerCreateTemplate(Request $request)
    {
        $request->validate([
            'external_id' => 'required|string',
            'template_id' => 'required|string|exists:questionnaires,questionnaire_id',
            'callback_url' => 'nullable|url',
            'redirect_url' => 'nullable|url',
            'expired_in_days' => 'nullable|integer|min:1|max:365',
            'phone_number' => 'required|string|min:10|max:20',
        ]);

        try {
            // ✅ Ambil template dan broker dari middleware
            $template = Questionnaire::where('questionnaire_id', $request->template_id)->firstOrFail();
            $broker = $request->broker;

            // ✅ Ambil semua instance dengan external_id yang sama
            $existingInstances = QuestionnaireInstance::where('external_id', $request->external_id)->get();

            // ✅ Cek apakah ada instance yang sudah dijawab
            $alreadyAnswered = $existingInstances->contains(function ($instance) use ($broker) {
                return ($instance->broker_id === null || $instance->broker_id == $broker->id)
                    && $instance->is_answered === true;
            });

            if ($alreadyAnswered) {
                return response()->json([
                    'code' => 409,
                    'status' => 'error',
                    'message' => 'External ID ini sudah digunakan dan questionnaire-nya sudah dijawab. Tidak dapat membuat ulang instance.',
                    // 'data' => $existingInstances->pluck('qnr_id') // opsional
                ], 409);
            }

            // ✅ Cek jika ada instance duplikat oleh broker (belum dijawab)
            $hasDuplicate = $existingInstances->contains(fn($instance) => ($instance->broker_id === null || $instance->broker_id == $broker->id));

            if ($hasDuplicate) {
                return response()->json([
                    'code' => 409,
                    'status' => 'error',
                    'message' => 'External ID sudah pernah digunakan untuk pembuatan questionnaire.',
                    // 'data' => $existingInstances->pluck('qnr_id') // opsional
                ], 409);
            }

            // hitung expired_at berdasarkan parameter. default 7 hari 
            $expiredInDays = $request->input('expired_in_days', 7);

            // ✅ Simpan ke questionnaire_instances
            $instance = QuestionnaireInstance::create([
                'template_id' => $template->questionnaire_id,
                'external_id' => $request->external_id,
                'broker_id' => $broker->id,
                'questionnaire_name' => $template->questionnaire_name,
                'questionnaire_description' => $template->questionnaire_description,
                'questionnaire_json' => $template->questionnaire_json,
                'callback_url' => $request->callback_url,
                'redirect_url' => $request->redirect_url,
                'phone_number' => $request->phone_number,
                'is_answered' => false, // optional, default sudah false
                'expired_at' => now()->addDays($expiredInDays),
            ]);

            // ✅ Validasi jika gagal membuat QNR ID
            if (empty($instance->qnr_id)) {
                throw new Exception("QNR ID kosong setelah create instance.");
            }

            // ✅ Masking QNR ID
            $maskedQnrId = MaskHelper::encodeQnrId($instance->qnr_id);

            // ✅ Ambil base URL frontend
            $frontendUrl = env('FRONTEND_URL');
            if (empty($frontendUrl)) {
                throw new Exception("FRONTEND_URL tidak ditemukan di .env");
            }

            // ✅ Generate URL akses
            $accessUrl = "{$frontendUrl}/questionnaire/{$maskedQnrId}";

            // ✅ Simpan ke log broker_questionnaire
            BrokerQuestionnaire::create([
                'qnr_id' => $instance->qnr_id,
                'broker_id' => $broker->id,
                'external_id' => $request->external_id,
                'question_template_code' => $template->questionnaire_id,
                'questionnaire_url' => $accessUrl,
                'callback_url' => $request->callback_url,
                'redirect_url' => $request->redirect_url,
            ]);

            // ✅ Kirim WhatsApp via UltraMsg
            try {
                $whatsappResponse = QuestionnaireHelper::sendWhatsAppLink(
                    phoneNumber: $request->phone_number,
                    link: $accessUrl,
                    name: $template->questionnaire_name
                );

                Log::info('✅ WhatsApp berhasil dikirim via UltraMsg', [
                    'phone' => $request->phone_number,
                    'link' => $accessUrl,
                    'response' => $whatsappResponse
                ]);
            } catch (\Throwable $waEx) {
                Log::error('❌ Gagal kirim WhatsApp via UltraMsg', [
                    'phone' => $request->phone_number,
                    'link' => $accessUrl,
                    'error' => $waEx->getMessage()
                ]);
            }

            // ✅ Return response sukses
            return response()->json([
                'code' => 201,
                'status' => 'success',
                'data' => [
                    'id' => $instance->id,
                    'eksternal_id' => $request->external_id,
                    'qnr_id' => $instance->qnr_id,
                    'broker_id' => $broker->id,
                    'question_template_code' => $template->questionnaire_id,
                    'questionnaire_url' => $accessUrl,
                    'callback_url' => $request->callback_url,
                    'redirect_url' => $request->redirect_url,
                    'expired_at' => $instance->expired_at->toDateTimeString(),
                ]
            ], 201);

        } catch (Exception $e) {
            // ✅ Log error ke sistem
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
                'message' => 'Failed to create instance',
                'data' => null,
                'error' => $e->getMessage(),
            ], 500);
        }
    }



    /**
     * @OA\Get(
     *     path="/api/v1/broker/all-templates",
     *     summary="Get All Questionnaire Templates by Broker",
     *     description="Mengambil semua template questionnaire yang dibuat oleh broker, lengkap dengan status apakah sudah dijawab atau belum.",
     *     tags={"Broker"},
     *     security={
     *         {"ApiKeyAuth": {}},
     *         {"SecretKeyAuth": {}}
     *     },
     *     @OA\Response(
     *         response=200,
     *         description="Daftar template berhasil diambil",
     *         @OA\JsonContent(
     *             @OA\Property(property="code", type="integer", example=200),
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="All broker questionnaire templates retrieved"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="qnr_id", type="string", example="QNR-00001"),
     *                     @OA\Property(property="question_template_code", type="string", example="QTC-00001"),
     *                     @OA\Property(property="external_id", type="string", example="EXT-123456"),
     *                     @OA\Property(property="questionnaire_url", type="string", example="https://frontend.app/questionnaire/QNR-00001"),
     *                     @OA\Property(property="status_template", type="string", example="answered"),
     *                     @OA\Property(property="created_at", type="string", format="date-time", example="2025-05-21 10:00:00"),
     *                     @OA\Property(property="updated_at", type="string", format="date-time", example="2025-05-21 10:05:00")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized (API Key tidak valid)",
     *         @OA\JsonContent(
     *             @OA\Property(property="code", type="integer", example=401),
     *             @OA\Property(property="status", type="string", example="unauthorized"),
     *             @OA\Property(property="message", type="string", example="API Key and Secret Key are invalid")
     *         )
     *     )
     * )
     */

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

    /**
     * @OA\Get(
     *     path="/api/v1/broker/status-template-questionnaire/{qnr_id}",
     *     summary="Cek Status Template Questionnaire",
     *     description="Cek apakah sebuah template questionnaire (instance) sudah dijawab oleh user dan dimiliki oleh broker yang sesuai berdasarkan X-Api-Key dan X-Secret-Key.",
     *     tags={"Broker"},
     *     security={
     *         {"ApiKeyAuth": {}},
     *         {"SecretKeyAuth": {}}
     *     },
     *     @OA\Parameter(
     *         name="qnr_id",
     *         in="path",
     *         required=true,
     *         description="ID instance questionnaire (QNR ID) yang ingin dicek statusnya",
     *         @OA\Schema(type="string", example="QNR-00001")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Status template berhasil ditemukan",
     *         @OA\JsonContent(
     *             @OA\Property(property="code", type="integer", example=200),
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Questionnaire instance found"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="qnr_id", type="string", example="QNR-00001"),
     *                 @OA\Property(property="question_template_code", type="string", example="QTC-00001"),
     *                 @OA\Property(property="external_id", type="string", example="EXT-123456"),
     *                 @OA\Property(property="questionnaire_url", type="string", example="https://frontend.app/questionnaire/QNR-00001"),
     *                 @OA\Property(property="broker_id", type="integer", example=1),
     *                 @OA\Property(property="status_template", type="string", example="used"),
     *                 @OA\Property(property="is_answered", type="string", example="answered"),
     *                 @OA\Property(property="created_at", type="string", format="date-time", example="2025-05-21 10:00:00"),
     *                 @OA\Property(property="updated_at", type="string", format="date-time", example="2025-05-21 10:05:00")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="QNR tidak ditemukan atau tidak dimiliki oleh broker",
     *         @OA\JsonContent(
     *             @OA\Property(property="code", type="integer", example=404),
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="QNR not found or not owned by this broker"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="qnr_id", type="string", example="QNR-00099"),
     *                 @OA\Property(property="broker_id", type="integer", example=1)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized (invalid X-Api-Key or X-Secret-Key)",
     *         @OA\JsonContent(
     *             @OA\Property(property="code", type="integer", example=401),
     *             @OA\Property(property="status", type="string", example="unauthorized"),
     *             @OA\Property(property="message", type="string", example="API Key and Secret Key are invalid")
     *         )
     *     )
     * )
     */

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



    /**
     * @OA\Get(
     *     path="/api/v1/broker/list-questionnaire-by-broker",
     *     summary="List Questionnaire by Broker",
     *     description="Menampilkan semua instance questionnaire milik broker berdasarkan X-Api-Key dan X-Secret-Key.",
     *     tags={"Broker"},
     *     security={
     *         {"ApiKeyAuth": {}},
     *         {"SecretKeyAuth": {}}
     *     },
     *     @OA\Response(
     *         response=200,
     *         description="Berhasil mengambil daftar questionnaire broker. Jika data kosong, berarti broker belum memiliki questionnaire.",
     *         @OA\JsonContent(
     *             @OA\Property(property="code", type="integer", example=200),
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Daftar questionnaire milik broker berhasil diambil"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="broker_id", type="integer", example=1),
     *                 @OA\Property(property="broker_name", type="string", example="PT Broker Hebat"),
     *                 @OA\Property(property="questionnaires", type="array", @OA\Items(
     *                     @OA\Property(property="qnr_id", type="string", example="QNR-00001"),
     *                     @OA\Property(property="questionnaire_name", type="string", example="Survey Kesehatan"),
     *                     @OA\Property(property="questionnaire_description", type="string", example="Formulir data kesehatan awal peserta"),
     *                     @OA\Property(property="questionnaire_json", type="object", example={"question": "Apakah Anda merokok?"}),
     *                     @OA\Property(property="created_at", type="string", example="2025-05-21 10:00:00")
     *                 ))
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized - API Key tidak valid",
     *         @OA\JsonContent(
     *             @OA\Property(property="code", type="integer", example=401),
     *             @OA\Property(property="status", type="string", example="unauthorized"),
     *             @OA\Property(property="message", type="string", example="API Key and Secret Key are invalid")
     *         )
     *     )
     * )
     */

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



    /**
     * @OA\Get(
     *     path="/api/v1/broker/questionnaire-answers/{qnr_id}",
     *     summary="Get Questionnaire Answers by QNR ID",
     *     description="Mengambil semua jawaban dari questionnaire berdasarkan QNR ID yang valid.",
     *     tags={"Broker"},
     *     security={
     *         {"ApiKeyAuth": {}},
     *         {"SecretKeyAuth": {}}
     *     },
     *     @OA\Parameter(
     *         name="qnr_id",
     *         in="path",
     *         required=true,
     *         description="ID instance questionnaire (QNR ID) yang ingin diambil jawabannya",
     *         @OA\Schema(type="string", example="QNR-00001")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Jawaban berhasil diambil",
     *         @OA\JsonContent(
     *             @OA\Property(property="code", type="integer", example=200),
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Jawaban questionnaire berhasil diambil"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="qnr_id", type="string", example="QNR-00001"),
     *                 @OA\Property(property="answers", type="array", @OA\Items(
     *                     @OA\Property(property="qnr_id", type="string", example="QNR-00001"),
     *                     @OA\Property(property="questionnaire_id", type="string", example="QTC-00001"),
     *                     @OA\Property(property="answers_json", type="object", example={
     *                         "question_1": "ya",
     *                         "question_2": "tidak"
     *                     })
     *                 ))
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="QNR ID tidak ditemukan",
     *         @OA\JsonContent(
     *             @OA\Property(property="code", type="integer", example=404),
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="QNR ID tidak ditemukan.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized - API Key tidak valid",
     *         @OA\JsonContent(
     *             @OA\Property(property="code", type="integer", example=401),
     *             @OA\Property(property="status", type="string", example="unauthorized"),
     *             @OA\Property(property="message", type="string", example="API Key and Secret Key are invalid")
     *         )
     *     )
     * )
     */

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
