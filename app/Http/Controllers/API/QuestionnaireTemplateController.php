<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Questionnaire;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;

class QuestionnaireTemplateController extends Controller
{
    public function index(Request $request)
    {
        $q = Questionnaire::query();

        if ($code = $request->query('template_id')) {
            $q->where('template_id', $code);
        }

        $items = $q->latest('id')->get(['id', 'template_id', 'questionnaire_json']);

        return response()->json([
            'status' => 'success',
            'data' => $items->map(fn($tpl) => $this->format($tpl)),
        ]);
    }

    public function show(string $idOrCode)
    {
        try {
            $tpl = is_numeric($idOrCode)
                ? Questionnaire::findOrFail((int) $idOrCode)
                : Questionnaire::where('template_id', $idOrCode)->firstOrFail();

            return response()->json([
                'status' => 'success',
                'data' => $this->format($tpl),
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Questionnaire template not found.',
            ], 404);
        }
    }

    public function showByCode(string $template_id)
    {
        try {
            $tpl = Questionnaire::where('template_id', $template_id)->firstOrFail();

            return response()->json([
                'status' => 'success',
                'data' => $this->format($tpl),
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Questionnaire template not found.',
            ], 404);
        }
    }

    private function format(Questionnaire $tpl): array
    {
        return [
            'id' => $tpl->id,
            'template_id' => $tpl->template_id,
            'questionnaire_json' => $tpl->questionnaire_json,
        ];
    }

}
