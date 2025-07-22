<?php

namespace App\Services\Questionnaire;

use App\Models\QuestionnaireInstance;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class QuestionnaireCancellationService
{
    public function cancel(string $qnr_id, string $cancelReason): string
    {
        $questionnaire = QuestionnaireInstance::where('qnr_id', $qnr_id)->first();

        if (!$questionnaire) {
            throw new ModelNotFoundException('Questionnaire not found.');
        }

        // Jika sudah dijawab, hanya simpan cancel_reason
        if ($questionnaire->status === 'answered') {
            $questionnaire->cancel_reason = 'User sudah menjawab questionnaire';
            $questionnaire->save();

            return 'answered';
        }

        // Jika belum dijawab, batalkan
        $questionnaire->update([
            'status' => 'cancelled',
            'cancel_reason' => $cancelReason,
            'cancelled_at' => now(),
        ]);

        return 'cancelled';
    }
}