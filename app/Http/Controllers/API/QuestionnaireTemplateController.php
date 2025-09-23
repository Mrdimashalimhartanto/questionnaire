<?php

namespace App\Http\Controllers\API;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Models\Questionnaire;
use App\Models\QuestionnaireInstance;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class QuestionnaireTemplateController extends Controller
{
    /**
     * GET /api/v1/questionnaire-templates
     * Sumber data: questionnaire_instances
     * Optional filter: ?template_id=QTC-00004
     */
    public function index(Request $request)
    {
        $q = QuestionnaireInstance::query();

        if ($code = $request->query('template_id')) {
            $q->where('template_id', $code);
        }

        // kolom yang diambil dari instances
        $fields = ['id', 'template_id'];
        if (Schema::hasColumn('questionnaire_instances', 'questionnaire_json')) {
            $fields[] = 'questionnaire_json';
        }
        if (Schema::hasColumn('questionnaire_instances', 'questionnaire_id')) {
            $fields[] = 'questionnaire_id';
        }

        $items = $q->latest('id')->get($fields);

        // format: kalau instances punya questionnaire_json, pakai itu.
        // kalau tidak, dan ada questionnaire_id, ambil dari tabel questionnaires.
        $data = $items->map(function ($inst) {
            $json = null;

            if (Schema::hasColumn('questionnaire_instances', 'questionnaire_json') && !empty($inst->questionnaire_json)) {
                $json = $inst->questionnaire_json;
            } elseif (Schema::hasColumn('questionnaire_instances', 'questionnaire_id') && $inst->questionnaire_id) {
                $tpl = Questionnaire::find($inst->questionnaire_id);
                $json = $tpl?->questionnaire_json;
            }

            return [
                'id' => $inst->id,             // id instance
                'template_id' => $inst->template_id,    // dari instances
                'questionnaire_json' => $json,                 // dari instances atau fallback template
            ];
        });

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    /**
     * GET /api/v1/questionnaire-templates/{idOrCode}
     * - Jika numeric: ambil instance by id
     * - Jika string: treat sebagai template_id (ambil instance terbaru dengan template_id tsb)
     */
    public function show(string $idOrCode)
    {
        try {
            if (is_numeric($idOrCode)) {
                $inst = $this->findInstanceById((int) $idOrCode);
            } else {
                $inst = $this->findLatestInstanceByTemplateId($idOrCode);
            }

            $payload = $this->formatFromInstance($inst);

            return response()->json([
                'status' => 'success',
                'data' => $payload,
            ]);
        } catch (ModelNotFoundException) {
            return response()->json([
                'status' => 'error',
                'message' => 'Questionnaire template instance not found.',
            ], 404);
        }
    }

    /**
     * GET /api/v1/questionnaire-templates/by-code/{template_id}
     * Ambil instance terbaru berdasarkan template_id (kode)
     */
    public function showByCode(string $template_id)
    {
        // Normalisasi & validasi format (contoh: FCI-00001)
        $template_id = strtoupper(trim($template_id));
        if (!preg_match('/^FCI-\d{5}$/', $template_id)) {
            return ResponseFormatter::error(
                null,
                'Format template_id tidak valid. Contoh benar: FCI-00001',
                400
            );
        }

        try {
            // Ambil instance terbaru berdasarkan template_id
            $inst = $this->findLatestInstanceByTemplateId($template_id);

            // Bentuk payload ke struktur yang diinginkan konsumen API
            $payload = $this->formatFromInstance($inst);

            return ResponseFormatter::success(
                $payload,
                'Success',
            );

        } catch (ModelNotFoundException $e) {
            // LogsHelper::info('TEMPLATE_INSTANCE_NOT_FOUND', $e->getMessage(), json_encode(['template_id' => $template_id]));
            return ResponseFormatter::error(
                null,
                'Questionnaire template instance not found.',
                404
            );

        } catch (\Throwable $e) {
            // AlertHelper::error('SHOW_BY_CODE_FAIL', ['template_id' => $template_id, 'error' => $e->getMessage()]);
            // LogsHelper::error('SHOW_BY_CODE_FAIL', $e->getMessage(), json_encode(['template_id' => $template_id]));
            return ResponseFormatter::error(
                null,
                'Terjadi kesalahan saat mengambil data.',
                500
            );
        }
    }

    // ====================== helpers ======================

    private function findInstanceById(int $id): QuestionnaireInstance
    {
        // pilih kolom yang relevan
        $fields = ['id', 'template_id'];
        if (Schema::hasColumn('questionnaire_instances', 'questionnaire_json')) {
            $fields[] = 'questionnaire_json';
        }
        if (Schema::hasColumn('questionnaire_instances', 'questionnaire_id')) {
            $fields[] = 'questionnaire_id';
        }

        /** @var QuestionnaireInstance $inst */
        $inst = QuestionnaireInstance::select($fields)->findOrFail($id);
        return $inst;
    }

    private function findLatestInstanceByTemplateId(string $templateId): QuestionnaireInstance
    {
        $fields = ['id', 'template_id'];
        if (Schema::hasColumn('questionnaire_instances', 'questionnaire_json')) {
            $fields[] = 'questionnaire_json';
        }
        if (Schema::hasColumn('questionnaire_instances', 'questionnaire_id')) {
            $fields[] = 'questionnaire_id';
        }

        /** @var QuestionnaireInstance $inst */
        $inst = QuestionnaireInstance::select($fields)
            ->where('template_id', $templateId)
            ->latest('id')
            ->firstOrFail();

        return $inst;
    }

    /**
     * Susun payload final dari baris instance.
     * Prioritas JSON:
     *   1) questionnaire_instances.questionnaire_json (jika ada & terisi)
     *   2) questionnaires.questionnaire_json (via questionnaire_id)
     */
    private function formatFromInstance(QuestionnaireInstance $inst): array
    {
        $json = null;

        if (Schema::hasColumn('questionnaire_instances', 'questionnaire_json') && !empty($inst->questionnaire_json)) {
            $json = $inst->questionnaire_json;
        } elseif (Schema::hasColumn('questionnaire_instances', 'questionnaire_id') && $inst->questionnaire_id) {
            $tpl = Questionnaire::find($inst->questionnaire_id);
            $json = $tpl?->questionnaire_json;
        }

        return [
            'id' => $inst->id,             // id instance
            'template_id' => $inst->template_id,    // kode dari instance
            'questionnaire_json' => $json,                 // JSON final (instance / template)
        ];
    }

}
