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


    public function show($questionnaire_id)
    {
        $answers = QuestionnaireAnswer::where('questionnaire_id', $questionnaire_id)->get();

        if ($answers->isEmpty()) {
            return response()->json(['message' => 'Belum ada jawaban untuk questionnaire ini'], 404);
        }

        return response()->json(['data' => $answers], 200);
    }

    public function destroy($id)
    {
        $answer = QuestionnaireAnswer::find($id);

        if (!$answer) {
            return response()->json(['message' => 'Jawaban tidak ditemukan'], 404);
        }

        $answer->delete();

        return response()->json(['message' => 'Jawaban berhasil dihapus'], 200);
    }
}
