<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Questionnaire;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class QuestionnaireTemplateController extends Controller
{
    /**
     * GET /api/v1/questionnaire-templates
     * Optional filter: ?template_id=QIC-00004
     */
    public function index(Request $request)
    {
        try {
            if ($request->filled('template_id')) {
                $code = trim((string) $request->query('template_id'));

                $tpl = Questionnaire::query()
                    ->where('template_id', $code)
                    ->orWhere('template_code', $code) // fallback kalau pakai kolom lain
                    ->first();

                if (!$tpl) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Template not found',
                    ], Response::HTTP_NOT_FOUND);
                }

                return response()->json([
                    'status' => 'success',
                    'data' => $this->formatTemplatePayload($tpl),
                ]);
            }

            // default: listing minimal (boleh kamu sesuaikan pagination dll)
            $list = Questionnaire::query()
                ->select(['id', 'template_id', 'title'])
                ->orderByDesc('id')
                ->limit(50)
                ->get();

            return response()->json([
                'status' => 'success',
                'data' => $list,
            ]);
        } catch (\Throwable $e) {
            Log::error('QuestionnaireTemplateController@index error', ['e' => $e]);
            return response()->json([
                'status' => 'error',
                'message' => 'Internal server error',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * GET /api/v1/questionnaire-templates/{idOrCode}
     * - Jika numeric -> cari by id
     * - Jika non-numeric (mengandung huruf/dash) -> cari by template_id/template_code
     */
    public function show($idOrCode)
    {
        try {
            $idOrCode = trim((string) $idOrCode);

            if ($this->isNumericId($idOrCode)) {
                $tpl = Questionnaire::find($idOrCode);
            } else {
                $tpl = Questionnaire::query()
                    ->where('template_id', $idOrCode)
                    ->orWhere('template_code', $idOrCode) // fallback
                    ->first();
            }

            if (!$tpl) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Template not found',
                ], Response::HTTP_NOT_FOUND);
            }

            return response()->json([
                'status' => 'success',
                'data' => $this->formatTemplatePayload($tpl),
            ]);
        } catch (\Throwable $e) {
            Log::error('QuestionnaireTemplateController@show error', ['e' => $e, 'idOrCode' => $idOrCode]);
            return response()->json([
                'status' => 'error',
                'message' => 'Internal server error',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * GET /api/v1/questionnaire-templates/by-code/{template_id}
     * Endpoint eksplisit untuk ambil berdasarkan CODE (mis. QIC-00004)
     */
    public function showByCode(string $template_id)
    {
        try {
            $code = trim($template_id);

            $tpl = Questionnaire::query()
                ->where('template_id', $code)
                ->orWhere('template_code', $code) // fallback
                ->first();

            if (!$tpl) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Template not found',
                ], Response::HTTP_NOT_FOUND);
            }

            return response()->json([
                'status' => 'success',
                'data' => $this->formatTemplatePayload($tpl),
            ]);
        } catch (\Throwable $e) {
            Log::error('QuestionnaireTemplateController@showByCode error', ['e' => $e, 'code' => $template_id]);
            return response()->json([
                'status' => 'error',
                'message' => 'Internal server error',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    // ===== Helpers =====

    /** ID numerik murni? */
    private function isNumericId(string $val): bool
    {
        return preg_match('/^\d+$/', $val) === 1;
    }

    /**
     * Samakan payload sesuai yang frontend harapkan:
     *   response.data.data.questionnaire_json
     *
     * Catatan:
     * - Jangan paksa decode: biarkan apa adanya (string JSON atau array),
     *   karena di FE kamu sudah handle dua-duanya.
     */
    private function formatTemplatePayload(Questionnaire $tpl): array
    {
        return [
            'id' => $tpl->id,
            'template_id' => $tpl->template_id ?? $tpl->template_code ?? null,
            'title' => $tpl->title ?? null,
            'questionnaire_json' => $tpl->questionnaire_json, // string JSON atau array (sesuai di DB)
            'created_at' => optional($tpl->created_at)->toISOString(),
            'updated_at' => optional($tpl->updated_at)->toISOString(),
        ];
    }
}
