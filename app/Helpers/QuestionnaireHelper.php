<?php

namespace App\Helpers;

class QuestionnaireHelper
{
    public static function generateAnswerJsonFromQuestionnaire($questionnaireJson)
    {
        $questions = is_array($questionnaireJson)
            ? $questionnaireJson
            : json_decode($questionnaireJson, true);

        if (!is_array($questions)) {
            return json_encode([]);
        }

        $answers = [];

        foreach ($questions as $question) {
            $item = [];

            $item['key'] = $question['key'] ?? null;
            $item['question'] = $question['question_desc'] ?? '';
            $item['type'] = $question['question_type'] ?? null;

            switch ((int) $item['type']) {
                case 1:
                    $item['answer'] = 'Contoh jawaban teks';
                    break;
                case 2:
                    $item['answer'] = date('Y-m-d');
                    break;
                case 3:
                    $item['answer'] = $question['single_choice_options'][0]['option_text'] ?? null;
                    break;
                case 4:
                    $item['answer'] = array_map(fn($opt) => $opt['option_text'], array_slice($question['multiple_choice_options'] ?? [], 0, 2));
                    break;
                case 5:
                    $item['answer'] = 'yes';
                    $item['additional_answer'] = 'Tambahan';
                    $item['additional_type'] = $question['question_additional_type'] ?? 'simple_text';
                    break;
                case 6:
                    $item['answer'] = 'Child answer';
                    break;
                case 7:
                    $item['answer'] = 'yes';
                    break;
                default:
                    $item['answer'] = null;
            }

            $answers[] = $item;
        }

        return json_encode($answers, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

}
