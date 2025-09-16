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
     * GET /api/v1/questionnaire-templates/{idOrCode}
     * Auto-deteksi: numeric => by ID, non-numeric => by CODE.
     */
    public function showAuto(string $idOrCode)
    {
        try {
            $key = trim($idOrCode);

            $tpl = ctype_digit($key)
                ? Questionnaire::find($key) // jangan findOrFail -> agar 404 JSON konsisten
                : Questionnaire::query()
                    ->where('template_id', $key)
                    ->orWhere('template_code', $key) // fallback jika kolommu bernama template_code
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
            Log::error('QuestionnaireTemplateController@showAuto error', [
                'err' => $e->getMessage(),
                'idOrCode' => $idOrCode,
            ]);
            return response()->json([
                'status' => 'error',
                'message' => 'Internal server error',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * GET /api/v1/questionnaire-templates/by-code/{template_id}
     * Ambil berdasarkan CODE (mis. QIC-00004 / QTC-00004).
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
            Log::error('QuestionnaireTemplateController@showByCode error', [
                'err' => $e->getMessage(),
                'code' => $template_id,
            ]);
            return response()->json([
                'status' => 'error',
                'message' => 'Internal server error',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * GET /api/v1/questionnaire-templates?template_id=QIC-00004
     * Jika tidak ada query -> listing ringkas (optional).
     */
    public function index(Request $req)
    {
        try {
            if ($req->filled('template_id')) {
                $code = trim((string) $req->query('template_id'));

                $tpl = Questionnaire::query()
                    ->where('template_id', $code)
                    ->orWhere('template_code', $code)
                    ->first();

                if (!$tpl) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Not found',
                    ], Response::HTTP_NOT_FOUND);
                }

                return response()->json([
                    'status' => 'success',
                    'data' => $this->formatTemplatePayload($tpl),
                ]);
            }

            // listing default (sesuaikan kalau mau pagination)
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
            Log::error('QuestionnaireTemplateController@index error', [
                'err' => $e->getMessage(),
            ]);
            return response()->json([
                'status' => 'error',
                'message' => 'Internal server error',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    // ================= Helpers =================

    private function formatTemplatePayload(Questionnaire $tpl): array
    {
        return [
            'id' => $tpl->id,
            'template_id' => $tpl->template_id ?? $tpl->template_code ?? null,
            'title' => $tpl->title ?? null,
            // Biarkan apa adanya: string JSON atau array (FE kamu sudah handle dua-duanya)
            'questionnaire_json' => $tpl->questionnaire_json,
            'created_at' => optional($tpl->created_at)->toISOString(),
            'updated_at' => optional($tpl->updated_at)->toISOString(),
        ];
    }
}
