<?php

namespace App\Http\Controllers;

use App\Models\QuestionnaireAnswer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class QuestionnaireAnswerController extends Controller
{
    public function store(Request $request)
    {
        // ✅ Validasi request hanya berdasarkan questionnaire_id dan answers_json
        $validator = Validator::make($request->all(), [
            'questionnaire_id' => 'required|exists:questionnaires,questionnaire_id',
            'answers_json' => 'required|json',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        // ✅ Simpan jawaban ke database
        $answer = QuestionnaireAnswer::create([
            'questionnaire_id' => $request->questionnaire_id,
            'answers_json' => $request->answers_json,
            // ❌ Tidak ada 'user_id' disini
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Jawaban berhasil disimpan',
            'data' => $answer
        ], 201);
    }

    public function getByQnrId($qnr_id)
    {
        // 🔍 Validasi format QNR ID
        if (!preg_match('/^QNR-\d{5}$/', $qnr_id)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Format QNR ID tidak valid. Contoh: QNR-00047',
            ], 400);
        }

        // 🔍 Ambil data berdasarkan QNR ID
        $answers = QuestionnaireAnswer::where('qnr_id', $qnr_id)->get();

        if ($answers->isEmpty()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Jawaban tidak ditemukan untuk QNR ID tersebut.',
            ], 404);
        }

        // ✅ Response sukses
        return response()->json([
            'status' => 'success',
            'qnr_id' => $qnr_id,
            'answers' => $answers,
        ]);
    }
}
