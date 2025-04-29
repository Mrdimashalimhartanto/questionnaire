<?php

namespace App\Http\Controllers\API;

use App\Helpers\LogHelper;
use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Models\Questionnaire;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class QuestionnaireAPIController extends Controller
{
    public function index()
    {
        try {
            $questionnaires = Questionnaire::all();

            // Simpan log aktivitas
            LogHelper::logQuestionnaireChange(null, 'fetch_all', null, $questionnaires->toArray());

            return ResponseFormatter::success($questionnaires, 'Questionnaires retrieved successfully');
        } catch (Exception $e) {
            LogHelper::logQuestionnaireChange(null, 'fetch_all_error', null, ['error' => $e->getMessage()]);
            return ResponseFormatter::error(null, 'Failed to fetch questionnaires', 500);
        }
    }

    public function store(Request $request)
    {
        try {
            // Ubah string JSON menjadi array jika perlu
            if (is_string($request->questionnaire_json)) {
                $decoded = json_decode($request->questionnaire_json, true);

                if (json_last_error() !== JSON_ERROR_NONE) {
                    return ResponseFormatter::error([
                        'questionnaire_json' => ['Invalid JSON format: ' . json_last_error_msg()]
                    ], 'Validation error', 422);
                }

                $request->merge(['questionnaire_json' => $decoded]);
            }
            // Validasi input di perbarui 
            $validated = $request->validate([
                'questionnaire_name' => 'required|string|max:255',
                'questionnaire_description' => 'nullable|string',

                // Validasi questionnaire_json array utama
                'questionnaire_json' => 'required|array|min:1',

                // Per item dalam array
                'questionnaire_json.*.question_desc' => 'required|string',
                'questionnaire_json.*.question_type' => 'required|string|in:1,2,3,4,5,6,7',

                // Optional fields - boleh null atau array
                'questionnaire_json.*.simple_text' => 'nullable|string',
                'questionnaire_json.*.format_date' => 'nullable|string',
                'questionnaire_json.*.yes_or_no_with_other_question' => 'nullable|boolean',

                // Single & multiple choice options
                'questionnaire_json.*.single_choice_options' => 'nullable|array',
                'questionnaire_json.*.single_choice_options.*.option_text' => 'nullable|string',

                'questionnaire_json.*.multiple_choice_options' => 'nullable|array',
                'questionnaire_json.*.multiple_choice_options.*.option_text' => 'nullable|string',

                // Additional question logic (child question)
                'questionnaire_json.*.question_additional' => 'nullable|string',
                'questionnaire_json.*.question_additional_type' => 'nullable|string',
                'questionnaire_json.*.question_additional_no' => 'nullable|string',
                'questionnaire_json.*.question_additional_type_no' => 'nullable|string',
                'questionnaire_json.*.question_additional_type_with_child_question' => 'nullable|string',
                'questionnaire_json.*.question_additional_type_with_child_question_options' => 'nullable|string',


                // Type 7 - nested questionnaire
                'questionnaire_json.*.for_answer_with_nested_questionnaire' => 'nullable|string|in:Yes,No',
                'questionnaire_json.*.questionnaire_id' => 'nullable|integer|exists:questionnaires,id',

                // Nested optional fallback
                'questionnaire_json.*.nested_questions' => 'nullable|array',
                'questionnaire_json.*.nested_questions.*.nested_question' => 'nullable|string',
            ]);

            // ✅ Ambil data broker dari request
            $broker = $request->input('authenticated_broker');


            // Simpan ke database
            $questionnaire = Questionnaire::create([
                'questionnaire_id' => Str::uuid(),
                'questionnaire_name' => $validated['questionnaire_name'],
                'questionnaire_description' => $validated['questionnaire_description'] ?? '',
                'questionnaire_json' => json_encode($validated['questionnaire_json'], JSON_UNESCAPED_UNICODE),
                'author' => $broker->broker_name
            ]);

            // Logging
            LogHelper::logQuestionnaireChange($questionnaire->id, 'create', null, $questionnaire->toArray());

            return ResponseFormatter::success($questionnaire, 'Questionnaire created successfully');
        } catch (ValidationException $e) {
            LogHelper::logQuestionnaireChange(null, 'create_error', null, ['errors' => $e->errors()]);
            return ResponseFormatter::error(null, 'Validation error', 422);
        } catch (Exception $e) {
            LogHelper::logQuestionnaireChange(null, 'create_error', null, ['error' => $e->getMessage()]);
            return ResponseFormatter::error(null, 'Failed to create questionnaire', 500);
        }
    }


    // Store untuk broker

    public function storeByBroker(Request $request)
    {
        try {
            // ✅ Ubah string JSON ke array jika perlu (support kiriman via frontend seperti Postman)
            if (is_string($request->questionnaire_json)) {
                $decoded = json_decode($request->questionnaire_json, true);

                if (json_last_error() !== JSON_ERROR_NONE) {
                    return response()->json([
                        'message' => 'Invalid questionnaire_json format: ' . json_last_error_msg(),
                    ], 422);
                }

                $request->merge(['questionnaire_json' => $decoded]);
            }

            // ✅ Validasi isi
            $validated = $request->validate([
                'questionnaire_name' => 'required|string|max:255',
                'questionnaire_description' => 'nullable|string',
                'questionnaire_json' => 'required|array|min:1',
                'questionnaire_json.*.question_desc' => 'required|string',
                'questionnaire_json.*.question_type' => 'required|string|in:1,2,3,4,5,6,7',
            ]);

            // ✅ Ambil broker dari middleware (inject melalui AuthenticateBroker)
            $broker = $request->broker;

            // ✅ Simpan ke database
            $questionnaire = Questionnaire::create([
                'questionnaire_id' => Str::uuid(),
                'questionnaire_name' => $validated['questionnaire_name'],
                'questionnaire_description' => $validated['questionnaire_description'] ?? '',
                'questionnaire_json' => json_encode($validated['questionnaire_json'], JSON_UNESCAPED_UNICODE),
                'author' => $broker->broker_name,
            ]);

            LogHelper::logQuestionnaireChange($questionnaire->id, 'create', null, $questionnaire->toArray());

            return response()->json([
                'message' => 'Questionnaire created successfully',
                'data' => $questionnaire
            ], 201);

        } catch (ValidationException $e) {
            LogHelper::logQuestionnaireChange(null, 'validation_failed', null, ['errors' => $e->errors()]);
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);

        } catch (Exception $e) {
            Log::error('Failed to create questionnaire: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all(),
            ]);
        
            return response()->json([
                'message' => 'Failed to create questionnaire',
                'error' => $e->getMessage(), // sementara dibuka untuk debug
            ], 500);
        }
        
    }


    public function show($questionnaire_id)
    {

        try {
            $questionnaire = Questionnaire::where('questionnaire_id', $questionnaire_id)->firstOrFail();

            LogHelper::logQuestionnaireChange(
                $questionnaire->id,
                'fetch_by_code',
                null,
                $questionnaire->toArray()
            );

            return ResponseFormatter::success(
                data: $questionnaire,
                message: 'Questionnaire found'
            );
        } catch (ModelNotFoundException $e) {
            LogHelper::logQuestionnaireChange(
                $questionnaire_id,
                'fetch_by_code_error',
                null,
                ['error' => 'Not Found']
            );

            return ResponseFormatter::error(null, 'Questionnaire not found', 404);
        }
    }

    public function update(Request $request, $questionnaire_id)
    {
        try {
            $questionnaire = Questionnaire::where('questionnaire_id', $questionnaire_id)->firstOrFail();
            $dataBefore = $questionnaire->toArray();

            // Ubah string JSON menjadi array jika diperlukan
            if ($request->has('questionnaire_json')) {
                if (is_string($request->questionnaire_json)) {
                    $decoded = json_decode($request->questionnaire_json, true);
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        throw ValidationException::withMessages([
                            'questionnaire_json' => ['Invalid JSON format.']
                        ]);
                    }
                    $request->merge(['questionnaire_json' => $decoded]);
                }
            }

            // Validasi input
            $validated = $request->validate([
                'questionnaire_name' => 'nullable|string|max:255',
                'questionnaire_description' => 'nullable|string',
                'questionnaire_json' => 'nullable|array',
            ]);

            // Update field jika disediakan
            if (isset($validated['questionnaire_name'])) {
                $questionnaire->questionnaire_name = $validated['questionnaire_name'];
            }

            if (isset($validated['questionnaire_description'])) {
                $questionnaire->questionnaire_description = $validated['questionnaire_description'];
            }

            if (isset($validated['questionnaire_json'])) {
                $questionnaire->questionnaire_json = json_encode($validated['questionnaire_json'], JSON_UNESCAPED_UNICODE);
            }

            $questionnaire->save();

            LogHelper::logQuestionnaireChange($questionnaire->id, 'update', $dataBefore, $questionnaire->toArray());

            return ResponseFormatter::success($questionnaire, 'Questionnaire updated successfully');
        } catch (ModelNotFoundException $e) {
            LogHelper::logQuestionnaireChange($questionnaire_id, 'update_error', null, ['error' => 'Not Found']);
            return ResponseFormatter::error(null, 'Questionnaire not found', 404);
        } catch (ValidationException $e) {
            LogHelper::logQuestionnaireChange($questionnaire_id, 'update_error', null, ['errors' => $e->errors()]);
            return ResponseFormatter::error(null, 'Validation error', 422);
        } catch (Exception $e) {
            LogHelper::logQuestionnaireChange($questionnaire_id, 'update_error', null, ['error' => $e->getMessage()]);
            return ResponseFormatter::error(null, 'Failed to update questionnaire', 500);
        }
    }

    public function destroy($questionnaire_id)
    {
        try {
            $questionnaire = Questionnaire::where('questionnaire_id', $questionnaire_id)->firstOrFail();
            $dataBefore = $questionnaire->toArray();

            $questionnaire->delete();

            LogHelper::logQuestionnaireChange($questionnaire->id, 'delete', $dataBefore, null);

            return ResponseFormatter::success(null, 'Questionnaire deleted successfully');
        } catch (ModelNotFoundException $e) {
            LogHelper::logQuestionnaireChange($questionnaire_id, 'delete_error', null, ['error' => 'Not Found']);
            return ResponseFormatter::error(null, 'Questionnaire not found', 404);
        } catch (Exception $e) {
            LogHelper::logQuestionnaireChange($questionnaire_id, 'delete_error', null, ['error' => $e->getMessage()]);
            return ResponseFormatter::error(null, 'Failed to delete questionnaire', 500);
        }
    }
}