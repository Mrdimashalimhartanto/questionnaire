<?php

namespace App\Http\Controllers;

use App\Helpers\LogHelper;
use App\Helpers\ResponseFormatter;
use App\Models\Questionnaire;
use App\Models\QuestionnaireInstance;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class QuestionnaireController extends Controller
{
    public function index(): JsonResponse
    {
        try {
            // $questionnaires = Questionnaire::all();

            $user = auth()->user(); // ambil user login
            $brokerId = $user->broker_id ?? null;

            // Jika broker_id ada → filter berdasarkan broker
            // Jika broker_id tidak ada (misalnya superadmin) → bisa lihat semua
            $query = Questionnaire::query();

            if ($brokerId) {
                $query->where('broker_id', $brokerId);
            }

            $questionnaires = $query->get();

            LogHelper::logQuestionnaireChange(null, 'fetch_all', null, $questionnaires->toArray());

            return ResponseFormatter::success($questionnaires, 'Data retrieved successfully')->setStatusCode(200);
        } catch (Exception $e) {
            LogHelper::logQuestionnaireChange(null, 'fetch_all_error', null, ['error' => $e->getMessage()]);
            return ResponseFormatter::error(null, 'Failed to fetch questionnaires', 500);
        }
    }

    public function store(Request $request)
    {
        $request->validate([
            'questionnaire_name' => 'required|string|max:255',
            'questionnaire_description' => 'required|string|max:500',
            'questionnaire_json' => 'required|array|min:1',
        ]);

        try {
            $user = auth()->user();

            $questionnaire = Questionnaire::create([
                'questionnaire_name' => $request->questionnaire_name,
                'questionnaire_description' => $request->questionnaire_description,
                'questionnaire_json' => $request->questionnaire_json,
                'broker_id' => $user->broker_id ?? null, // <— auto isi broker
            ]);

            LogHelper::logQuestionnaireChange($questionnaire->id, 'create', null, $questionnaire->toArray());

            return response()->json([
                'message' => 'Questionnaire created successfully',
                'data' => $questionnaire
            ], 201);
        } catch (Exception $e) {
            LogHelper::logQuestionnaireChange(null, 'create_error', null, ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Failed to create questionnaire', 'message' => $e->getMessage()], 500);
        }
    }


    public function show($questionnaire_id)
    {
        try {
            $user = auth()->user();
            $brokerId = $user->broker_id ?? null;

            $questionnaire = Questionnaire::where('questionnaire_id', $questionnaire_id)
                ->when($brokerId, fn($q) => $q->where('broker_id', $brokerId))
                ->firstOrFail();

            LogHelper::logQuestionnaireChange(
                $questionnaire->id,
                'create answer questionnaire',
                null,
                $questionnaire->toArray()
            );

            return ResponseFormatter::success($questionnaire, 'Questionnaire found');
        } catch (Exception $e) {
            LogHelper::logQuestionnaireChange(
                $questionnaire_id,
                'error answer questionnaire',
                null,
                ['error' => $e->getMessage()]
            );

            return ResponseFormatter::error(null, 'Questionnaire not found or unauthorized', 404);
        }
    }


    public function update(Request $request, $id)
    {
        try {
            $questionnaire = Questionnaire::findOrFail($id);
            $dataBefore = $questionnaire->toArray();

            $questionnaire->update($request->only(['name', 'description']));

            LogHelper::logQuestionnaireChange($id, 'update', $dataBefore, $questionnaire->toArray());

            return ResponseFormatter::success($questionnaire, 'Questionnaire updated successfully')->setStatusCode(200);
        } catch (Exception $e) {
            LogHelper::logQuestionnaireChange($id, 'update_error', null, ['error' => $e->getMessage()]);
            return ResponseFormatter::error(null, 'Failed to update questionnaire', 500);
        }
    }

    public function destroy($id)
    {
        try {
            $questionnaire = Questionnaire::findOrFail($id);
            $dataBefore = $questionnaire->toArray();

            $questionnaire->delete();

            LogHelper::logQuestionnaireChange($id, 'delete', $dataBefore, null);

            return ResponseFormatter::success(null, 'Questionnaire deleted successfully');
        } catch (Exception $e) {
            LogHelper::logQuestionnaireChange($id, 'delete_error', null, ['error' => $e->getMessage()]);
            return ResponseFormatter::error(null, 'Failed to delete questionnaire', 500);
        }
    }


    // Create from template questionnaire
    public function createFromTemplate(Request $request): JsonResponse
    {
        $request->validate([
            'template_questionnaire_id' => 'required|string|exists:questionnaires,questionnaire_id',
        ]);

        try {
            $template = Questionnaire::where('questionnaire_id', $request->template_questionnaire_id)->first();

            $newInstance = QuestionnaireInstance::create([
                'template_questionnaire_id' => $template->questionnaire_id,
                'questionnaire_name' => $template->questionnaire_name,
                'questionnaire_description' => $template->questionnaire_description,
                'questionnaire_json' => $template->questionnaire_json,
            ]);

            $accessUrl = url('/questionnaire/' . $newInstance->qnr_id);

            LogHelper::logQuestionnaireChange(
                questionnaireIdOrCode: $newInstance->qnr_id,
                action: 'create_from_template',
                oldData: $template->toArray(),
                newData: $newInstance->toArray()
            );

            return ResponseFormatter::success([
                'questionnaire_id' => $newInstance->qnr_id,
                'access_url' => $accessUrl,
                'data' => $newInstance
            ], 'Simulasi questionnaire berhasil dibuat dari template')->setStatusCode(201);
        } catch (Exception $e) {
            LogHelper::logQuestionnaireChange(
                questionnaireIdOrCode: null,
                action: 'create_from_template_error',
                oldData: null,
                newData: ['error' => $e->getMessage()]
            );

            return ResponseFormatter::error(null, 'Gagal membuat questionnaire dari template', 500);
        }
    }

    public function getTemplateById($template_id)
    {
        $template = Questionnaire::where('questionnaire_id', $template_id)->first();

        if (!$template) {
            return response()->json([
                'code' => 404,
                'status' => 'error',
                'message' => 'Template questionnaire tidak ditemukan.'
            ], 404);
        }

        return response()->json([
            'code' => 200,
            'status' => 'success',
            'data' => [
                'questionnaire_json' => $template->questionnaire_json
            ]
        ]);
    }
}
