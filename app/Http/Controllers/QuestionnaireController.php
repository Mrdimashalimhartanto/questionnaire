<?php

namespace App\Http\Controllers;

use App\Helpers\LogHelper;
use App\Helpers\ResponseFormatter;
use App\Models\Questionnaire;
use App\Models\QuestionnaireInstance;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class QuestionnaireController extends Controller
{
    public function index(): JsonResponse
    {
        try {
            $user = auth()->user();
            $brokerId = $user->broker_id ?? null;

            // Base query
            $query = Questionnaire::query();

            // Jika broker login → hanya show questionnaire miliknya
            if ($brokerId) {
                $query->where('broker_id', $brokerId);
            }

            $questionnaires = $query->get();

            // Logging sukses
            LogHelper::logQuestionnaireChange(
                null,
                'fetch_all',
                null,
                $questionnaires->toArray()
            );

            return ResponseFormatter::success(
                data: $questionnaires,
                message: 'Data retrieved successfully'
            );

        } catch (\Illuminate\Database\QueryException $e) {

            LogHelper::logQuestionnaireChange(
                null,
                'fetch_all_query_error',
                null,
                ['exception' => $e->getMessage()]
            );

            return ResponseFormatter::customError(
                errorCode: 'DATABASE_QUERY_ERROR',
                message: 'Database query error while fetching questionnaires.',
                httpCode: 500,
                data: null,
                errors: ['exception' => $e->getMessage()]
            );

        } catch (Exception $e) {

            LogHelper::logQuestionnaireChange(
                null,
                'fetch_all_error',
                null,
                ['exception' => $e->getMessage()]
            );

            return ResponseFormatter::internalError(
                'Failed to fetch questionnaires',
                ['exception' => $e->getMessage()]
            );
        }
    }

    public function store(Request $request): JsonResponse
    {
        try {
            // ✅ Validasi pakai try-catch biar bisa balikin ResponseFormatter::validationError
            $validated = $request->validate([
                'questionnaire_name' => ['required', 'string', 'max:255'],
                'questionnaire_description' => ['required', 'string', 'max:500'],
                'questionnaire_json' => ['required', 'array', 'min:1'],
            ]);

            $user = auth()->user();
            $brokerId = $user->broker_id ?? null;

            // ✅ Create questionnaire
            $questionnaire = Questionnaire::create([
                'questionnaire_name' => $validated['questionnaire_name'],
                'questionnaire_description' => $validated['questionnaire_description'],
                'questionnaire_json' => $validated['questionnaire_json'],
                'broker_id' => $brokerId, // auto isi broker kalau ada
            ]);

            // ✅ Logging sukses
            LogHelper::logQuestionnaireChange(
                $questionnaire->id,
                'create',
                null,
                $questionnaire->toArray()
            );

            // ✅ Gunakan ResponseFormatter dengan HTTP 201
            return ResponseFormatter::success(
                data: $questionnaire,
                message: 'Questionnaire created successfully',
                code: 201
            );

        } catch (ValidationException $e) {

            // ✅ Logging validation error
            LogHelper::logQuestionnaireChange(
                null,
                'create_validation_error',
                null,
                ['errors' => $e->errors()]
            );

            return ResponseFormatter::validationError(
                errors: $e->errors(),
                message: 'Validation failed when creating questionnaire'
            );

        } catch (Exception $e) {

            // ✅ Logging internal error
            LogHelper::logQuestionnaireChange(
                null,
                'create_error',
                null,
                ['exception' => $e->getMessage()]
            );

            return ResponseFormatter::internalError(
                'Failed to create questionnaire',
                ['exception' => $e->getMessage()]
            );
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

            return ResponseFormatter::success(data: $questionnaire, message: 'Questionnaire found');
        } catch (Exception $e) {
            LogHelper::logQuestionnaireChange(
                $questionnaire_id,
                'error answer questionnaire',
                null,
                ['error' => $e->getMessage()]
            );

            return ResponseFormatter::notFound('Questionnaire not found or unauthorized');
        }
    }


    public function update(Request $request, $id): JsonResponse
    {
        try {
            // Optional: validasi simple (kalau mau lebih strict, tinggal tambahin rules)
            $validated = $request->validate([
                'name' => ['nullable', 'string', 'max:255'],
                'description' => ['nullable', 'string'],
            ]);

            // Cari questionnaire
            $questionnaire = Questionnaire::findOrFail($id);
            $dataBefore = $questionnaire->toArray();

            // Update hanya field tertentu
            $questionnaire->update([
                'name' => $validated['name'] ?? $questionnaire->name,
                'description' => $validated['description'] ?? $questionnaire->description,
            ]);

            LogHelper::logQuestionnaireChange(
                $id,
                'update',
                $dataBefore,
                $questionnaire->toArray()
            );

            return ResponseFormatter::success(
                data: $questionnaire,
                message: 'Questionnaire updated successfully',
            );

        } catch (ModelNotFoundException $e) {

            LogHelper::logQuestionnaireChange(
                $id,
                'update_not_found',
                null,
                ['exception' => $e->getMessage()]
            );

            return ResponseFormatter::notFound('Questionnaire not found');

        } catch (ValidationException $e) {

            LogHelper::logQuestionnaireChange(
                $id,
                'update_validation_error',
                null,
                ['errors' => $e->errors()]
            );

            return ResponseFormatter::validationError(
                errors: $e->errors(),
                message: 'Validation failed when updating questionnaire'
            );

        } catch (Exception $e) {

            LogHelper::logQuestionnaireChange(
                $id,
                'update_error',
                null,
                ['exception' => $e->getMessage()]
            );

            return ResponseFormatter::internalError(
                'Failed to update questionnaire',
                ['exception' => $e->getMessage()]
            );
        }
    }

    public function destroy($id): JsonResponse
    {
        try {
            // Ambil record
            $questionnaire = Questionnaire::findOrFail($id);
            $dataBefore = $questionnaire->toArray();

            // Hapus record
            $questionnaire->delete();

            // Logging
            LogHelper::logQuestionnaireChange(
                $id,
                'delete',
                $dataBefore,
                null
            );

            return ResponseFormatter::success(
                data: null,
                message: 'Questionnaire deleted successfully'
            );

        } catch (ModelNotFoundException $e) {

            LogHelper::logQuestionnaireChange(
                $id,
                'delete_not_found',
                null,
                ['exception' => $e->getMessage()]
            );

            return ResponseFormatter::notFound('Questionnaire not found');

        } catch (\Illuminate\Database\QueryException $e) {

            // Misal: gagal delete karena foreign key constraints, record terkait masih ada
            LogHelper::logQuestionnaireChange(
                $id,
                'delete_constraint_error',
                null,
                ['exception' => $e->getMessage()]
            );

            return ResponseFormatter::customError(
                errorCode: 'DELETE_CONSTRAINT_ERROR',
                message: 'Cannot delete questionnaire because it is linked to other records.',
                httpCode: 409, // Conflict
                data: ['questionnaire_id' => $id],
                errors: ['exception' => $e->getMessage()]
            );

        } catch (Exception $e) {

            LogHelper::logQuestionnaireChange(
                $id,
                'delete_error',
                null,
                ['exception' => $e->getMessage()]
            );

            return ResponseFormatter::internalError(
                'Failed to delete questionnaire',
                ['exception' => $e->getMessage()]
            );
        }
    }


    // Create from template questionnaire
    public function createFromTemplate(Request $request): JsonResponse
    {
        try {
            // ✅ Validasi request
            $validated = $request->validate([
                'template_questionnaire_id' => [
                    'required',
                    'string',
                    'exists:questionnaires,questionnaire_id',
                ],
            ]);

            // ✅ Ambil template questionnaire berdasarkan questionnaire_id
            $template = Questionnaire::where('questionnaire_id', $validated['template_questionnaire_id'])
                ->firstOrFail();

            // ✅ Buat instance baru (simulasi / clone dari template)
            $newInstance = QuestionnaireInstance::create([
                'template_questionnaire_id' => $template->questionnaire_id,
                'questionnaire_name' => $template->questionnaire_name,
                'questionnaire_description' => $template->questionnaire_description,
                'questionnaire_json' => $template->questionnaire_json,
            ]);

            // ✅ Generate URL akses (frontend)
            $accessUrl = url('/questionnaire/' . $newInstance->qnr_id);

            // ✅ Logging
            LogHelper::logQuestionnaireChange(
                questionnaireIdOrCode: $newInstance->qnr_id,
                action: 'create_from_template',
                oldData: $template->toArray(),
                newData: $newInstance->toArray()
            );

            // ✅ Response sukses (201 Created)
            return ResponseFormatter::success(
                data: [
                    'qnr_id' => $newInstance->qnr_id,
                    'access_url' => $accessUrl,
                    'instance' => $newInstance,
                    'template_id' => $template->questionnaire_id,
                    'template_name' => $template->questionnaire_name,
                ],
                message: 'Simulasi questionnaire berhasil dibuat dari template',
                code: 201
            );

        } catch (ValidationException $e) {

            // 🔴 Validation gagal
            LogHelper::logQuestionnaireChange(
                questionnaireIdOrCode: null,
                action: 'create_from_template_validation_error',
                oldData: null,
                newData: ['errors' => $e->errors()]
            );

            return ResponseFormatter::validationError(
                errors: $e->errors(),
                message: 'Validasi gagal saat membuat questionnaire dari template'
            );

        } catch (Exception $e) {

            // 🔴 Error lain (DB, logic, dsb)
            LogHelper::logQuestionnaireChange(
                questionnaireIdOrCode: null,
                action: 'create_from_template_error',
                oldData: null,
                newData: ['exception' => $e->getMessage()]
            );

            return ResponseFormatter::internalError(
                'Gagal membuat questionnaire dari template',
                ['exception' => $e->getMessage()]
            );
        }
    }

    public function getTemplateById($template_id): JsonResponse
    {
        try {
            $template = Questionnaire::where('questionnaire_id', $template_id)->first();

            if (!$template) {
                // 🔴 Logging not found (opsional)
                LogHelper::logQuestionnaireChange(
                    questionnaireIdOrCode: $template_id,
                    action: 'get_template_not_found',
                    oldData: null,
                    newData: null
                );

                return ResponseFormatter::notFound('Template questionnaire tidak ditemukan.');
            }

            // 🔵 Logging sukses (opsional)
            LogHelper::logQuestionnaireChange(
                questionnaireIdOrCode: $template->questionnaire_id,
                action: 'get_template_success',
                oldData: null,
                newData: ['questionnaire_json' => $template->questionnaire_json]
            );

            return ResponseFormatter::success(
                data: [
                    'questionnaire_json' => $template->questionnaire_json
                ],
                message: 'Template questionnaire ditemukan'
            );

        } catch (Exception $e) {

            // 🔴 Logging error
            LogHelper::logQuestionnaireChange(
                questionnaireIdOrCode: $template_id,
                action: 'get_template_error',
                oldData: null,
                newData: ['exception' => $e->getMessage()]
            );

            return ResponseFormatter::internalError(
                'Gagal mengambil template questionnaire',
                ['exception' => $e->getMessage()]
            );
        }
    }
}
