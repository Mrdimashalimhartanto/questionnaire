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
    public function show($id)
    {
        // tetap dukung numeric id
        $tpl = Questionnaire::findOrFail($id);
        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $tpl->id,
                'template_id' => $tpl->template_id, // ex: QIC-00004
                'questionnaire_json' => $tpl->questionnaire_json,
            ],
        ]);
    }

    public function showByCode($template_id)
    {
        $tpl = Questionnaire::where('template_id', $template_id)->firstOrFail();
        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $tpl->id,
                'template_id' => $tpl->template_id,
                'questionnaire_json' => $tpl->questionnaire_json,
            ],
        ]);
    }

    // opsional: ?template_id=QIC-00004
    public function index(Request $req)
    {
        if ($req->filled('template_id')) {
            $tpl = Questionnaire::where('template_id', $req->query('template_id'))->first();
            if (!$tpl)
                return response()->json(['status' => 'error', 'message' => 'Not found'], 404);
            return response()->json([
                'status' => 'success',
                'data' => [
                    'id' => $tpl->id,
                    'template_id' => $tpl->template_id,
                    'questionnaire_json' => $tpl->questionnaire_json,
                ],
            ]);
        }
        // ... listing default (optional)
        return response()->json(['status' => 'success', 'data' => []]);
    }
}
