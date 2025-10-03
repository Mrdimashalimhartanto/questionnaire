<?php

namespace App\Helpers;

use App\Models\QuestionnaireAnswer;
use App\Models\QuestionnaireInstance;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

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

    /**
     * Kirim callback ke sistem eksternal (broker)
     */
    public static function sendCallbackToBroker(QuestionnaireInstance $instance, ?QuestionnaireAnswer $answer = null): void
    {
        if (empty($instance->callback_url)) {
            Log::warning("⚠️ Callback URL kosong untuk QNR ID: " . $instance->qnr_id);
            return;
        }

        // Ambil jawaban dari table Questionnaire Answer
        // $answer = QuestionnaireAnswer::where('qnr_id', $instance->qnr_id)->first();
        $answer ??= QuestionnaireAnswer::where('qnr_id', $instance->qnr_id)->first();
        $decodeAnswers = $answer ? json_decode($answer->answers_json, true) : [];


        // Debug log sebelum di kirim
        Log::debug('📦 Callback payload (before send)', [
            'qnr_id' => $instance->qnr_id,
            'submitted_at' => optional($instance->answered_at)->toISOString(),
            'answers_json_raw' => $answer->answers_json ?? null,
            'answers_json_decoded' => $decodeAnswers,
        ]);

        $payload = [
            'qnr_id' => $instance->qnr_id,
            'external_id' => $instance->external_id,
            'template_id' => $instance->template_id,
            'is_answered' => $instance->is_answered,
            'answers_json' => $decodeAnswers,
            'submitted_at' => optional($instance->answered_at)->toISOString() ?? now()->toISOString(),
        ];

        try {
            $response = Http::timeout(10)->post($instance->callback_url, $payload);

            // ✅ Log success
            LogHelper::logQuestionnaireChange(
                questionnaireIdOrCode: $instance->template_id,
                action: 'callback_success',
                oldData: null,
                newData: [
                    'callback_url' => $instance->callback_url,
                    'payload' => $payload,
                    'response' => $response->body(),
                    'status' => $response->status(),
                ]
            );

            Log::info("✅ Callback berhasil untuk QNR ID {$instance->qnr_id}", [
                'url' => $instance->callback_url,
                'payload' => $payload,
                'response' => $response->body(),
            ]);
        } catch (\Exception $e) {
            // ✅ Log failure
            LogHelper::logQuestionnaireChange(
                questionnaireIdOrCode: $instance->template_id,
                action: 'callback_failed',
                oldData: null,
                newData: [
                    'callback_url' => $instance->callback_url,
                    'error' => $e->getMessage(),
                ]
            );

            Log::error("❌ Gagal mengirim callback untuk QNR ID {$instance->qnr_id}", [
                'error' => $e->getMessage(),
            ]);
        }
    }

    // public static function sendWhatsAppLink(string $phoneNumber, string $link, ?string $name = null): array
    // {
    //     try {
    //         $message = "Halo Bapak / Ibu, silakan mengisi Questionnaire Anda melalui link" . ($name ? " $name" : "") . ", silakan isi questionnaire Anda di sini. Terima Kasih:\n$link";

    //         $instanceId = config('services.ultramsg.instance_id');
    //         $token = config('services.ultramsg.token');

    //         $url = "https://api.ultramsg.com/{$instanceId}/messages/chat";

    //         $response = Http::asForm()->post($url, [
    //             'token' => $token,
    //             'to' => $phoneNumber,
    //             'body' => $message,
    //         ]);

    //         $statusCode = $response->status();
    //         $json = $response->json() ?? [];

    //         if ($response->successful()) {
    //             Log::info('✅ WhatsApp berhasil dikirim via UltraMsg', [
    //                 'phone' => $phoneNumber,
    //                 'message' => $message,
    //                 'status' => $statusCode,
    //                 'response' => $json
    //             ]);

    //             return [
    //                 'success' => true,
    //                 'status' => $statusCode,
    //                 'response' => $json,
    //             ];
    //         }

    //         Log::error('❌ Gagal kirim WhatsApp via UltraMsg', [
    //             'phone' => $phoneNumber,
    //             'message' => $message,
    //             'status' => $statusCode,
    //             'response' => $json
    //         ]);

    //         return [
    //             'success' => false,
    //             'status' => $statusCode,
    //             'response' => $json,
    //         ];
    //     } catch (\Throwable $e) {
    //         Log::error('🚨 Exception UltraMsg', [
    //             'phone' => $phoneNumber,
    //             'link' => $link,
    //             'error' => $e->getMessage(),
    //         ]);

    //         return [
    //             'success' => false,
    //             'error' => $e->getMessage(),
    //         ];
    //     }
    // }
}
