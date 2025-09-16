<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Questionnaire;
use Illuminate\Http\Request;

class QuestionnaireTemplateController extends Controller
{
    public function index(Request $request)
    {
        $q = Questionnaire::query();

        if ($code = $request->query('template_id')) {
            $q->whereRaw('LOWER(template_id) = ?', [strtolower($code)]);
        }

        // sesuaikan kebutuhan (paginate/limit)
        $items = $q->latest('id')->get(['id', 'template_id', 'questionnaire_json']);

        return response()->json([
            'status' => 'success',
            'data' => $items->map(fn($tpl) => $this->format($tpl)),
        ]);
    }

    public function show(string $idOrCode)
    {
        $tpl = is_numeric($idOrCode)
            ? Questionnaire::findOrFail((int) $idOrCode)
            : Questionnaire::whereRaw('LOWER(template_id) = ?', [strtolower($idOrCode)])->firstOrFail();

        return response()->json([
            'status' => 'success',
            'data' => $this->format($tpl),
        ]);
    }

    public function showByCode(string $template_id)
    {
        $tpl = Questionnaire::whereRaw('LOWER(template_id) = ?', [strtolower($template_id)])->firstOrFail();

        return response()->json([
            'status' => 'success',
            'data' => $this->format($tpl),
        ]);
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
