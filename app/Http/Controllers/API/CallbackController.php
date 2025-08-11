<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCallbackRequest;
use App\Models\QuestionnaireCallback;
use Illuminate\Http\Request;

class CallbackController extends Controller
{
    public function store(StoreCallbackRequest $req)
    {
        $payload = $req->all();

        // Normalisasi answers_json ke array
        $answers = [];
        if (array_key_exists('answers_json', $payload)) {
            $raw = $payload['answers_json'];
            if (is_array($raw)) {
                $answers = $raw;
            } elseif (is_string($raw)) {
                try {
                    $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
                } catch (\Throwable $e) {
                    $decoded = [];
                }
                if (is_array($decoded))
                    $answers = $decoded;
            }
        }

        $callback = QuestionnaireCallback::create([
            'qnr_id' => (string) $payload['qnr_id'],
            'external_id' => $payload['external_id'] ?? null,
            'template_id' => $payload['template_id'] ?? null,
            'is_answered' => filter_var($payload['is_answered'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'status' => $payload['status'] ?? null,
            'submitted_at' => $payload['submitted_at'] ?? null,
            'answers_json' => $answers,
            'headers_json' => request()->headers->all(),
            'raw_payload' => $payload,
        ]);

        return response()->json([
            'message' => 'Callback stored',
            'id' => $callback->id,
            'qnr_id' => $callback->qnr_id,
            'external_id' => $callback->external_id,
            'status' => $callback->status,
        ], 201);
    }


    /**
     * GET /api/v1/callbacks
     * Query params (opsional):
     * - search        (cari di qnr_id / external_id / status)
     * - qnr_id
     * - external_id
     * - status
     * - answered      (1/0)
     * - from, to      (YYYY-MM-DD) filter submitted_at
     * - per_page      (default 20)
     */
    public function index(Request $req)
    {
        $q = QuestionnaireCallback::query()
            ->when($req->filled('search'), function ($qq) use ($req) {
                $s = $req->string('search');
                $qq->where(function ($w) use ($s) {
                    $w->where('qnr_id', 'like', "%{$s}%")
                        ->orWhere('external_id', 'like', "%{$s}%")
                        ->orWhere('status', 'like', "%{$s}%");
                });
            })
            ->when($req->filled('qnr_id'), fn($qq) => $qq->where('qnr_id', $req->qnr_id))
            ->when($req->filled('external_id'), fn($qq) => $qq->where('external_id', $req->external_id))
            ->when($req->filled('status'), fn($qq) => $qq->where('status', $req->status))
            ->when($req->filled('answered'), fn($qq) => $qq->where('is_answered', (bool) $req->answered))
            ->when($req->filled('from') || $req->filled('to'), function ($qq) use ($req) {
                $from = $req->date('from', now()->subYear());
                $to = $req->date('to', now());
                $qq->whereBetween('submitted_at', [$from, $to]);
            })
            ->orderBy('id', 'asc');

        return $q->paginate($req->integer('per_page', 20));
    }

    public function show($id)
    {
        return QuestionnaireCallback::findOrFail($id);
    }

    public function showByQnr(string $qnrId)
    {
        $row = QuestionnaireCallback::where('qnr_id', $qnrId)
            ->orderByDesc('id')
            ->firstOrFail();

        return $row;
    }
}
