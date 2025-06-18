<?php

namespace App\Http\Controllers;

use App\Helpers\LogHelper;
use App\Helpers\MaskHelper;
use App\Helpers\QuestionnaireHelper;
use App\Helpers\ResponseFormatter;
use App\Models\Questionnaire;
use App\Models\QuestionnaireAnswer;
use App\Models\QuestionnaireInstance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class QuestionnaireInstanceController extends Controller
{

    public function submitAnswer(Request $request, $qnr_id)
    {
        $instance = QuestionnaireInstance::where('qnr_id', $qnr_id)->firstOrFail();

        $validated = $request->validate([
            'answers_json' => 'nullable|json',
        ]);

        $instance->answers_json = json_encode($validated['answers_json'], JSON_UNESCAPED_UNICODE);
        $instance->save();

        return ResponseFormatter::success($instance, 'Jawaban berhasil disimpan');
    }

    // TODO: submit yang digunakan oleh frontend untuk jawab questionnaire nya
    public function submitQuestionnaire(Request $request)
    {
        // ✅ Validasi hanya qnr_id & answers_json
        $validator = Validator::make($request->all(), [
            'qnr_id' => 'required|string|exists:questionnaire_instances,qnr_id',
            'answers_json' => 'nullable|json',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        // ✅ Cek apakah sudah pernah dijawab
        $existingAnswer = QuestionnaireAnswer::where('qnr_id', $request->qnr_id)->first();
        if ($existingAnswer) {
            return response()->json([
                'status' => 'error',
                'message' => 'Questionnaire ini sudah pernah dijawab.',
            ], 409); // 409 Conflict
        }

        // ✅ Ambil instance
        $instance = QuestionnaireInstance::where('qnr_id', $request->qnr_id)->first();

        if (!$instance) {
            return response()->json([
                'status' => 'error',
                'message' => 'Instance questionnaire tidak ditemukan.',
            ], 404);
        }

        // ✅ Validasi apakah instance punya template_questionnaire_id
        if (empty($instance->template_id)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Instance tidak memiliki template_questionnaire_id.',
            ], 422);
        }

        // ✅ Ambil template questionnaire
        $template = Questionnaire::where('questionnaire_id', $instance->template_id)->first();

        if (!$template) {
            return response()->json([
                'status' => 'error',
                'message' => 'Template questionnaire tidak ditemukan.',
            ], 404);
        }

        if (empty($template->questionnaire_json)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Template questionnaire tidak memiliki struktur pertanyaan (questionnaire_json kosong).',
            ], 422);
        }

        // ✅ Decode string JSON dari frontend atau generate default jika kosong
        $answersJson = $request->answers_json;

        if (empty($answersJson)) {
            $answersJson = QuestionnaireHelper::generateAnswerJsonFromQuestionnaire($template->questionnaire_json);
        }

        $decodedAnswers = json_decode($answersJson, true);

        if (!is_array($decodedAnswers) || count($decodedAnswers) < 1) {
            return response()->json([
                'status' => 'error',
                'message' => 'Isi answers_json tidak valid atau kosong.',
            ], 422);
        }

        // ✅ Validasi setiap jawaban
        foreach ($decodedAnswers as $index => $item) {
            if (!isset($item['question']) || !isset($item['answer'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => "Data jawaban ke-{$index} tidak lengkap (wajib ada 'question' dan 'answer').",
                    'errors' => $item,
                ], 422);
            }
        }

        // ✅ Validasi khusus untuk agreement & setuju_pinjaman harus bernilai true
        // $requiredAgreements = ['agreement', 'setuju_pinjaman'];
        // foreach ($requiredAgreements as $key) {
        //     $found = collect($decodedAnswers)->firstWhere('question', $key);
        //     if (!$found || $found['answer'] !== true) {
        //         return response()->json([
        //             'status' => 'error',
        //             'message' => "Pernyataan persetujuan '{$key}' wajib disetujui.",
        //         ], 422);
        //     }
        // }

        // ✅ Simpan jawaban ke database
        $answer = QuestionnaireAnswer::create([
            'qnr_id' => $request->qnr_id,
            'questionnaire_id' => $template->questionnaire_id,
            'answers_json' => json_encode($decodedAnswers),
        ]);

        // ✅ UPDATE is_answered = true di questionnaire_instances
        $previousStatus = strtolower($instance->status);
        $instance->is_answered = true;

        if ($previousStatus !== 'answered') {
            $instance->status = 'answered';
            $instance->answered_at = now(); // optional

            // ✅ Hanya set cancel_reason jika sebelumnya adalah cancelled
            if ($previousStatus === 'cancelled') {
                $instance->cancel_reason = 'User sudah menjawab questionnaire setelah sebelumnya dibatalkan.';
            }
        }

        $instance->save();

        // TODO: Kirim callback ke sistem broker setelah berhasil di submit
        QuestionnaireHelper::sendCallbackToBroker($instance);

        return response()->json([
            'status' => 'success',
            'message' => 'Jawaban berhasil disimpan',
            'data' => $answer
        ], 201);
    }


    public function getQuestionnaireId($qnr_id)
    {
        // ✅ Ambil data instance berdasarkan qnr_id
        $instance = QuestionnaireInstance::where('qnr_id', $qnr_id)->firstOrFail();

        // ✅ Cek apakah questionnaire sudah expired
        if ($instance->expired_at && now()->gt($instance->expired_at)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Questionnaire sudah expired.',
            ], 410); // 410 Gone (permanently unavailable)
        }

        // ✅ Cek apakah sudah pernah dijawab
        $isAnswered = QuestionnaireAnswer::where('qnr_id', $qnr_id)->exists();

        // ✅ Gabungkan data instance + is_answered ke dalam response
        $response = $instance->toArray();
        $response['is_answered'] = $isAnswered;

        return ResponseFormatter::success(
            data: $response,
            message: 'Instance loaded'
        );
    }


    public function cancel(Request $request, $qnr_id)
    {
        $questionnaire = QuestionnaireInstance::where('qnr_id', $qnr_id)->first();

        if (!$questionnaire) {
            return response()->json([
                'status' => 'error',
                'message' => 'Questionnaire not found.',
            ], 404);
        }

        // Tetap validasi cancel_reason agar API tidak kosong
        $cancelReason = $request->input('cancel_reason');
        if (!$cancelReason) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cancel reason is required.',
            ], 422);
        }

        // Jika sudah answered, hanya update cancel_reason (tidak ubah status/cancelled_at)
        if ($questionnaire->status === 'answered') {
            $questionnaire->cancel_reason = 'User sudah menjawab questionnaire';
            $questionnaire->save();

            return response()->json([
                'status' => 'success',
                'message' => 'Questionnaire already answered. Cancel reason updated.',
            ]);
        }

        // Jika belum dijawab, batalkan
        $questionnaire->update([
            'status' => 'cancelled',
            'cancel_reason' => $cancelReason,
            'cancelled_at' => now(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Questionnaire cancelled successfully.',
        ]);
    }


    public function getStatus($qnr_id)
    {
        $questionnaire = QuestionnaireInstance::where('qnr_id', $qnr_id)->first();

        if (!$questionnaire) {
            return response()->json([
                'status' => 'error',
                'message' => 'Questionnaire not found.'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'status_poin' => $questionnaire->status
        ]);
    }



}
