<?php

namespace App\Http\Controllers\API;

use App\Helpers\LogHelper;
use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Models\QuestionnaireAnswer;
use Illuminate\Http\Request;

class QuestionnaireAnswerController extends Controller
{
    /**
     * GET /api/v1/questionnaire-answer/{qnr_id}
     * Strict format: QNR-00000 (5 digit)
     */
    public function getByQnrId(string $qnr_id)
    {
        // ✅ Validasi format QNR ID (contoh: QNR-00047)
        if (!preg_match('/^QNR-\d{5}$/', $qnr_id)) {
            LogHelper::logQuestionnaireChange(
                questionnaireIdOrCode: $qnr_id,
                action: 'get_answer_invalid_qnr_format',
                oldData: null,
                newData: ['qnr_id' => $qnr_id]
            );

            return ResponseFormatter::customError(
                errorCode: 'INVALID_QNR_ID_FORMAT',
                message: 'Format QNR ID tidak valid. Contoh: QNR-00047',
                httpCode: 400,
                data: ['qnr_id' => $qnr_id]
            );
        }

        // ✅ Ambil data berdasarkan QNR ID (urutkan agar konsisten)
        $answers = QuestionnaireAnswer::query()
            ->where('qnr_id', $qnr_id)
            ->orderByDesc('created_at')
            ->get();

        if ($answers->isEmpty()) {
            LogHelper::logQuestionnaireChange(
                questionnaireIdOrCode: $qnr_id,
                action: 'get_answer_not_found',
                oldData: null,
                newData: null
            );

            return ResponseFormatter::customError(
                errorCode: 'ANSWER_NOT_FOUND',
                message: 'Jawaban tidak ditemukan untuk QNR ID tersebut.',
                httpCode: 404,
                data: ['qnr_id' => $qnr_id]
            );
        }

        // ✅ Map ke format target: id, survey_id, survey_answer (string JSON)
        $data = $answers->map(function ($row) {
            // Ambil raw JSON dari kolom untuk memastikan tetap STRING
            // (kalau model di-cast ke array, raw akan menjamin tetap string)
            $raw = $row->getRawOriginal('answers_json');

            // Fallback: bila raw kosong tapi cast ada (array/object), encode manual
            if ($raw === null || $raw === '' || $raw === 'null') {
                $raw = is_array($row->answers_json) || is_object($row->answers_json)
                    ? json_encode($row->answers_json, JSON_UNESCAPED_UNICODE)
                    : (string) $row->answers_json;
            }

            return [
                'id' => (int) $row->id,
                'survey_id' => (string) $row->qnr_id,   // mapping QNR-ID -> survey_id
                'survey_answer' => (string) $raw,           // STRING of JSON (sesuai contoh)
            ];
        })->values();

        // ✅ Response sukses (biar formatter kamu yang set "code" & "status")
        LogHelper::logQuestionnaireChange(
            questionnaireIdOrCode: $qnr_id,
            action: 'get_answer_success',
            oldData: null,
            newData: $data->toArray()
        );

        // Response sukses
        return ResponseFormatter::success(data: $data, message: 'Data Jawaban berhasil diambil.');
    }

    /**
     * GET /api/v1/questionnaire-answer/search
     * Query:
     *  - qnr_id=QNR-00047           (single, default exact)
     *  - qnr_ids=QNR-00001,QNR-00002 (multiple; override qnr_id)
     *  - fuzzy=1                    (LIKE '%QNR-000%')
     *  - per_page=15                (1..100)
     *  - page=1
     */
    public function search(Request $request)
    {
        $qnrId = trim((string) $request->query('qnr_id', ''));
        $qnrIds = trim((string) $request->query('qnr_ids', '')); // comma-separated
        $fuzzy = (bool) $request->boolean('fuzzy', false);
        $perPage = max(1, min(100, (int) $request->integer('per_page', 15)));

        // minimal guard: salah satu harus ada
        if ($qnrId === '' && $qnrIds === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Harus menyertakan qnr_id atau qnr_ids.',
            ], 422);
        }

        $query = QuestionnaireAnswer::query();

        if ($qnrIds !== '') {
            // multiple IDs (override qnr_id)
            $ids = array_values(array_filter(array_map('trim', explode(',', $qnrIds))));
            if (empty($ids)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Parameter qnr_ids tidak valid.',
                ], 422);
            }
            $query->whereIn('qnr_id', $ids);
        } else {
            // single
            if ($fuzzy) {
                // fuzzy cari potongan apapun (tanpa validasi strict)
                $query->where('qnr_id', 'LIKE', '%' . $qnrId . '%');
            } else {
                // optional: validasi format kalau exact
                if (!preg_match('/^QNR-\d{5}$/', $qnrId)) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Format qnr_id tidak valid. Contoh: QNR-00047 (atau gunakan fuzzy=1).',
                    ], 400);
                }
                $query->where('qnr_id', $qnrId);
            }
        }

        $query->orderByDesc('answered_at')
            ->orderByDesc('created_at');

        $paginator = $query->paginate($perPage)->appends($request->query());

        return response()->json([
            'status' => 'success',
            'filters' => [
                'qnr_id' => $qnrId !== '' ? $qnrId : null,
                'qnr_ids' => $qnrIds !== '' ? explode(',', $qnrIds) : null,
                'fuzzy' => $fuzzy,
            ],
            'pagination' => [
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
            ],
            'items' => $paginator->items(),
        ]);
    }
}
