<?php

namespace App\Helpers;

use App\Models\Questionnaire;
use App\Models\QuestionnaireLog;
use Illuminate\Support\Facades\Auth;

class LogHelper
{
    /**
     * Menyimpan log untuk setiap perubahan di questionnaire
     *
     * @param string $questionnaireId
     * @param string $action (create, update, delete)
     * @param array|null $oldData
     * @param array|null $newData
     * @return void
     */
    public static function logQuestionnaireChange($questionnaireIdOrCode, $action, $oldData = null, $newData = null)
    {
        // Ambil record berdasarkan ID atau code
        $questionnaire = is_numeric($questionnaireIdOrCode)
            ? Questionnaire::find($questionnaireIdOrCode)
            : Questionnaire::where('questionnaire_id', $questionnaireIdOrCode)->first();

        if (!$questionnaire)
            return; // Jika tidak ketemu, hentikan

        QuestionnaireLog::create([
            'questionnaire_id' => $questionnaire->questionnaire_id, // <- Format QNR-00001
            'action' => $action,
            'old_data' => $oldData,
            'new_data' => $newData,
            'user_id' => Auth::id(),
        ]);
    }
}
