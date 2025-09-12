<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;


class BrokerQuestionnaireService
{
    /**
     * Ambil semua template yang pernah dibuat broker (opsional, kalau kamu pakai).
     * Return: collection of mapped rows.
     */
    public function getAllTemplates($broker)
    {
        $templates = DB::table('broker_questionnaires')
            ->where('broker_id', $broker->id)
            ->orderByDesc('created_at')
            ->get();

        $answeredQnrIds = DB::table('questionnaire_answers')
            ->whereIn('qnr_id', $templates->pluck('qnr_id'))
            ->pluck('qnr_id')
            ->toArray();

        return $templates->map(function ($item) use ($answeredQnrIds) {
            return [
                'qnr_id' => $item->qnr_id,
                'question_template_code' => $item->question_template_code,
                'external_id' => $item->external_id,
                'questionnaire_url' => $item->questionnaire_url,
                'status_template' => in_array($item->qnr_id, $answeredQnrIds) ? 'answered' : 'not answered',
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ];
        });
    }

    /**
     * Ambil daftar questionnaire instance milik broker.
     * Return: array ['empty'=>bool,'message'=>string,'data'=>array]
     */
    public function listQuestionnaireByBroker($broker)
    {
        $questionnaires = $broker->questionnaireInstances()
            ->select(
                'id',
                'qnr_id',
                'broker_id',
                'questionnaire_name',
                'questionnaire_description',
                'questionnaire_json',
                'created_at'
            )
            ->orderByDesc('created_at')
            ->get();

        if ($questionnaires->isEmpty()) {
            return [
                'empty' => true,
                'message' => 'X-Api-Key & X-Secret-Key sudah sesuai tapi broker ini belum memiliki questionnaire',
                'data' => [],
            ];
        }

        return [
            'empty' => false,
            'data' => [
                'broker_id' => $broker->id,
                'broker_name' => $broker->broker_name,
                'questionnaires' => $questionnaires->map(fn($q) => [
                    'qnr_id' => $q->qnr_id,
                    'questionnaire_name' => $q->questionnaire_name,
                    'questionnaire_description' => $q->questionnaire_description,
                    'questionnaire_json' => $q->questionnaire_json,
                    'created_at' => $q->created_at->toDateTimeString(),
                ]),
            ],
        ];
    }
}