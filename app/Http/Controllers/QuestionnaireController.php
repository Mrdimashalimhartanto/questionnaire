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
            $questionnaires = Questionnaire::all();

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
            $questionnaire = Questionnaire::create([
                'name' => $request->name,
                'description' => $request->description,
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
            // Cari berdasarkan questionnaire_id (bukan id integer)
            $questionnaire = Questionnaire::where('questionnaire_id', $questionnaire_id)->firstOrFail();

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
                ['error' => 'Not Found']
            );

            return ResponseFormatter::error(null, 'Questionnaire not found', 404);
        } catch (Exception $e) {
            // Optional: log kalau error-nya bukan ModelNotFoundException
            LogHelper::logQuestionnaireChange(
                $questionnaire_id,
                'fetch_by_code_exception',
                null,
                ['error' => $e->getMessage()]
            );

            return ResponseFormatter::error(null, 'Something went wrong', 500);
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


    // public function cancel(Request $request, $qnr_id)
    // {
    //     $questionnaire = QuestionnaireInstance::where('qnr_id', $qnr_id)->first();

    //     if (!$questionnaire) {
    //         return response()->json([
    //             'status' => 'error',
    //             'message' => 'Questionnaire not found.',
    //         ], 404);
    //     }

    //     if ($questionnaire->status === 'answered') {
    //         return response()->json([
    //             'status' => 'error',
    //             'message' => 'Questionnaire already answered and cannot be cancelled.',
    //         ], 400);
    //     }

    //     $validator = Validator::make($request->all(), [
    //         'cancel_reason' => 'nullable|string|max:255',
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json([
    //             'status' => 'error',
    //             'message' => 'Validation error.',
    //             'errors' => $validator->errors(),
    //         ], 422);
    //     }

    //     $questionnaire->status = 'cancelled';
    //     $questionnaire->cancelled_at = now();
    //     $questionnaire->cancel_reason = $request->cancel_reason ?? null;
    //     $questionnaire->save();

    //     return response()->json([
    //         'status' => 'success',
    //         'message' => 'Questionnaire has been cancelled successfully.',
    //     ]);
    // }
}
