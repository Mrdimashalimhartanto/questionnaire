<?php

namespace App\Http\Controllers\API;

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
        try {
            $inst = $this->findLatestInstanceByTemplateId($template_id);

            $payload = $this->formatFromInstance($inst);

            // --- NORMALISASI payload ke array ---
            $arr = is_array($payload)
                ? $payload
                : (is_object($payload) && method_exists($payload, 'toArray') ? $payload->toArray() : (array) $payload);

            // --- SURVEY ID: ambil dari kandidat yang mungkin ada ---
            $surveyId = $arr['qnr_id']
                ?? $arr['survey_id']
                ?? $arr['template_id']
                ?? $arr['code']
                ?? ($arr['questionnaire']['template_id'] ?? null)
                ?? ($arr['questionnaire']['code'] ?? null)
                ?? ($inst->template_id ?? null);

            // --- JSON CONTENT: answers_json atau questionnaire_json atau questions ---
            // bisa string JSON mentah, bisa array/obj -> encode
            $jsonCandidate =
                $arr['answers_json']
                ?? $arr['survey_answer']
                ?? $arr['questionnaire_json']
                ?? $arr['questions']
                ?? ($arr['questionnaire']['questionnaire_json'] ?? null);

            // convert ke STRING JSON
            $surveyAnswer = '';
            if (is_string($jsonCandidate)) {
                // kalau sudah string JSON, pakai apa adanya
                $trim = ltrim($jsonCandidate);
                if ($trim !== '' && (str_starts_with($trim, '{') || str_starts_with($trim, '['))) {
                    $surveyAnswer = $jsonCandidate;
                } else {
                    // bukan JSON, biarkan string kosong supaya aman
                    $surveyAnswer = '';
                }
            } elseif (is_array($jsonCandidate) || is_object($jsonCandidate)) {
                $surveyAnswer = json_encode($jsonCandidate, JSON_UNESCAPED_UNICODE);
            }

            $data = [
                [
                    'id' => $arr['id'] ?? ($inst->id ?? null),
                    'survey_id' => $surveyId,
                    'survey_answer' => $surveyAnswer,
                ]
            ];

            return response()->json([
                'code' => 200,
                'status' => 'Success',
                'data' => $data,
            ], 200, [], JSON_UNESCAPED_SLASHES);

        } catch (ModelNotFoundException) {
            return response()->json([
                'code' => 404,
                'status' => 'Error',
                'message' => 'Questionnaire template instance not found.',
            ], 404);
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
