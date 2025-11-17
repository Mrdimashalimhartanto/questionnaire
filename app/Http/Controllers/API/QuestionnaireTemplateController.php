<?php

namespace App\Http\Controllers\API;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Models\Questionnaire;
use App\Models\QuestionnaireInstance;
use Exception;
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
        try {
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

            $data = $items->map(function ($inst) {
                $json = null;

                if (Schema::hasColumn('questionnaire_instances', 'questionnaire_json') && !empty($inst->questionnaire_json)) {
                    $json = $inst->questionnaire_json;
                } elseif (Schema::hasColumn('questionnaire_instances', 'questionnaire_id') && $inst->questionnaire_id) {
                    $tpl = Questionnaire::find($inst->questionnaire_id);
                    $json = $tpl?->questionnaire_json;
                }

                // === Convert ke STRING JSON ===
                $jsonString = '';
                if ($json !== null) {
                    // normalize arrayable/object → array
                    if ($json instanceof \Illuminate\Contracts\Support\Arrayable) {
                        $json = $json->toArray();
                    } elseif (is_object($json) && method_exists($json, 'toArray')) {
                        $json = $json->toArray();
                    }

                    if (is_array($json) || is_object($json)) {
                        $jsonString = json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    } elseif (is_string($json)) {
                        $trim = ltrim($json);
                        $jsonString = ($trim !== '' && in_array($trim[0], ['{', '[']))
                            ? $json
                            : json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    } else {
                        $jsonString = '';
                    }
                }

                return [
                    'id' => $inst->id,
                    'template_id' => $inst->template_id,
                    'questionnaire_json' => $jsonString, // selalu STRING JSON
                ];
            });

            // SUCCESS RESPONSE
            return ResponseFormatter::success(
                data: $data,
                message: 'Questionnaire instances retrieved successfully'
            );

        } catch (Exception $e) {

            return ResponseFormatter::internalError(
                'Failed to retrieve questionnaire instances',
                ['exception' => $e->getMessage()]
            );
        }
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

            if ($payload instanceof \Illuminate\Contracts\Support\Arrayable) {
                $payload = $payload->toArray();
            } elseif (is_object($payload) && method_exists($payload, 'toArray')) {
                $payload = $payload->toArray();
            }

            if (!is_string($payload)) {
                $payload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } else {
                $trim = ltrim($payload);
                if ($trim === '' || !in_array($trim[0], ['{', '['])) {
                    // string biasa (bukan JSON) → jadikan JSON string yang valid
                    $payload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }
            }

            // SUCCESS RESPONSE dengan ResponseFormatter
            return ResponseFormatter::success(
                data: $payload,
                message: 'Successfully retrieved questionnaire template by code.',
                code: 200,
            );
        } catch (ModelNotFoundException) {
            return ResponseFormatter::notFound(
                message: 'Questionnaire template instance not found.'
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
