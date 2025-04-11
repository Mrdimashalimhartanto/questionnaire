<?php

namespace App\Http\Controllers;

use App\Helpers\LogHelper;
use App\Helpers\ResponseFormatter;
use App\Models\Questionnaire;
use Exception;
use Illuminate\Http\Request;

class QuestionnaireController extends Controller
{
    public function index()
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
}
