<?php

namespace App\Http\Controllers\API;

use App\Helpers\LogHelper;
use App\Helpers\MaskHelper;
use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Models\BrokerQuestionnaire;
use App\Models\Questionnaire;
use App\Models\QuestionnaireInstance;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class BrokerApiController extends Controller
{
    // public function storeByBroker(Request $request)
    // {
    //     try {
    //         // ✅ Ubah string JSON menjadi array jika perlu (support Postman atau raw input)
    //         if (is_string($request->questionnaire_json)) {
    //             $decoded = json_decode($request->questionnaire_json, true);

    //             if (json_last_error() !== JSON_ERROR_NONE) {
    //                 return response()->json([
    //                     'message' => 'Invalid questionnaire_json format: ' . json_last_error_msg(),
    //                 ], 422);
    //             }

    //             $request->merge(['questionnaire_json' => $decoded]);
    //         }

    //         // ✅ Validasi input
    //         $validated = $request->validate([
    //             'questionnaire_name' => 'required|string|max:255',
    //             'questionnaire_description' => 'nullable|string',
    //             'questionnaire_json' => 'required|array|min:1',
    //             'questionnaire_json.*.question_desc' => 'required|string',
    //             'questionnaire_json.*.question_type' => 'required|string|in:1,2,3,4,5,6,7',
    //         ]);

    //         // ✅ Ambil broker yang sudah di-inject oleh middleware
    //         $broker = $request->broker;

    //         // ✅ Generate ID baru untuk questionnaire (format: QTC-00001)
    //         $last = Questionnaire::orderByDesc('id')->first();
    //         $number = $last ? ((int) str_replace('QTC-', '', $last->questionnaire_id)) + 1 : 1;
    //         $questionnaireId = 'QTC-' . str_pad($number, 5, '0', STR_PAD_LEFT);

    //         // ✅ Simpan ke database
    //         $questionnaire = Questionnaire::create([
    //             'questionnaire_id' => $questionnaireId,
    //             'questionnaire_name' => $validated['questionnaire_name'],
    //             'questionnaire_description' => $validated['questionnaire_description'] ?? '',
    //             'questionnaire_json' => $validated['questionnaire_json'], // tanpa encode
    //             'author' => $broker->broker_name,
    //         ]);

    //         // ✅ Logging
    //         LogHelper::logQuestionnaireChange($questionnaire->id, 'create', null, $questionnaire->toArray());

    //         return response()->json([
    //             'message' => 'Questionnaire created successfully',
    //             'data' => [
    //                 'questionnaire_id' => $questionnaire->questionnaire_id,
    //                 'broker' => $broker->broker_name,
    //                 'url' => url('/questionnaire/' . $questionnaire->questionnaire_id),
    //             ]
    //         ], 201);

    //     } catch (ValidationException $e) {
    //         LogHelper::logQuestionnaireChange(null, 'validation_failed', null, ['errors' => $e->errors()]);

    //         return response()->json([
    //             'message' => 'Validation failed',
    //             'errors' => $e->errors()
    //         ], 422);

    //     } catch (Exception $e) {
    //         Log::error('Failed to create questionnaire: ' . $e->getMessage(), [
    //             'trace' => $e->getTraceAsString(),
    //             'request' => $request->all(),
    //         ]);

    //         return response()->json([
    //             'message' => 'Failed to create questionnaire',
    //             'error' => $e->getMessage()
    //         ], 500);
    //     }
    // }


    public function brokerCreateTemplate(Request $request)
    {
        $request->validate([
            'template_id' => 'required|string|exists:questionnaires,questionnaire_id',
            'external_id' => 'required|string',
        ]);

        try {
            // ✅ Ambil template & broker (dari middleware)
            $template = Questionnaire::where('questionnaire_id', $request->template_id)->firstOrFail();
            $broker = $request->broker;

            // ✅ Simpan ke questionnaire_instances
            $instance = QuestionnaireInstance::create([
                'template_id' => $template->questionnaire_id,
                'external_id' => $request->external_id,
                'broker_id' => $broker->id,
                'questionnaire_name' => $template->questionnaire_name,
                'questionnaire_description' => $template->questionnaire_description,
                'questionnaire_json' => $template->questionnaire_json,
            ]);

            // ✅ Validasi qnr_id setelah insert
            if (empty($instance->qnr_id)) {
                throw new Exception("QNR ID kosong setelah create instance.");
            }

            // ✅ Mask QNR ID pakai AES
            $maskedQnrId = MaskHelper::encodeQnrId($instance->qnr_id);

            // ✅ Ambil base URL frontend dari .env
            $frontendUrl = env('FRONTEND_URL');
            if (empty($frontendUrl)) {
                throw new Exception("FRONTEND_URL tidak ditemukan di .env");
            }

            // ✅ Build final URL
            $accessUrl = "{$frontendUrl}/questionnaire/{$maskedQnrId}";

            // ✅ Simpan ke broker_questionnaire_logs
            BrokerQuestionnaire::create([
                'qnr_id' => $instance->qnr_id,
                'broker_id' => $broker->id,
                'external_id' => $request->external_id,
                'question_template_code' => $template->questionnaire_id,
                'questionnaire_url' => $accessUrl,
            ]);

            // ✅ Return success response
            return response()->json([
                'code' => 200,
                'status' => 'success',
                'data' => [
                    'id' => $instance->id,
                    'eksternal_id' => $request->external_id,
                    'qnr_id' => $instance->qnr_id,
                    'broker_id' => $broker->id,
                    'question_template_code' => $template->questionnaire_id,
                    'questionnaire_url' => $accessUrl,
                    // 'masked_qnr_id' => $maskedQnrId, // ✅ tambahkan untuk test frontend
                ]
            ], 200);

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
                'message' => 'Failed to create instance',
                'data' => null,
                'error' => $e->getMessage(), // ✅ tampilkan detail ke Postman
            ], 500);
        }
    }

}
