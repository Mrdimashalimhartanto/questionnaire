<?php

namespace App\Http\Controllers;

use App\Jobs\GeneratePdfJob;
use App\Models\Questionnaire;
use App\Models\QuestionnaireAnswer;
use App\Models\QuestionnaireInstance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class PDFGeneratorController extends Controller
{
    public function generatePDF(Request $request)
    {
        $request->validate([
            'qnr_id' => 'required|string|exists:questionnaire_instances,qnr_id',
            'file_name' => 'required|string',
        ]);

        $instance = QuestionnaireInstance::with('questionnaire')
            ->where('qnr_id', $request->qnr_id)
            ->first();

        if (!$instance || !$instance->questionnaire) {
            return response()->json([
                'code' => 404,
                'status' => 'error',
                'message' => 'Questionnaire data not found.'
            ], 404);
        }

        $answer = QuestionnaireAnswer::where('qnr_id', $request->qnr_id)->first();
        if (!$answer) {
            return response()->json([
                'code' => 404,
                'status' => 'error',
                'message' => 'Jawaban untuk questionnaire ini belum tersedia.'
            ], 404);
        }

        try {
            // Kirim proses ke queue
            GeneratePdfJob::dispatch($request->qnr_id, $request->file_name);
        } catch (\Throwable $e) {
            Log::error('Gagal dispatch GeneratePdfJob', ['error' => $e->getMessage()]);
            return response()->json([
                'code' => 500,
                'status' => 'error',
                'message' => 'Gagal mengirim proses PDF ke background job.',
            ], 500);
        }

        return response()->json([
            'code' => 200,
            'status' => 'success',
            'message' => 'PDF sedang diproses di background.',
        ]);
    }


    public function downloadPDF(Request $request, $qnr_id)
    {
        // Cek apakah QNR ID valid dan ada di database
        $instance = QuestionnaireInstance::where('qnr_id', $qnr_id)->first();

        if (!$instance) {
            Log::warning("Download PDF gagal: QNR ID tidak ditemukan", ['qnr_id' => $qnr_id]);
            return response()->json([
                'code' => 404,
                'status' => 'error',
                'message' => "QNR ID {$qnr_id} tidak ditemukan."
            ], 404);
        }

        // Path ke folder PDF
        $storagePath = public_path('pdf');

        // Jika file_name diberikan, gunakan langsung
        if ($request->has('file_name')) {
            $fileName = $request->query('file_name') . '.pdf';
            $filePath = $storagePath . '/' . $fileName;

            if (!File::exists($filePath)) {
                Log::warning("File PDF tidak ditemukan berdasarkan nama file", ['file_name' => $fileName]);
                return response()->json([
                    'code' => 404,
                    'status' => 'error',
                    'message' => "PDF file dengan nama {$fileName} tidak ditemukan."
                ], 404);
            }

            return response()->download($filePath, $fileName, [
                'Content-Type' => 'application/pdf',
            ]);
        }

        // Jika file_name tidak diberikan, cari berdasarkan QNR ID di nama file
        $matchedFile = collect(File::files($storagePath))->first(function ($file) use ($qnr_id) {
            return str_contains(strtolower($file->getFilename()), strtolower($qnr_id));
        });

        if (!$matchedFile) {
            Log::warning("File PDF tidak ditemukan berdasarkan QNR ID", ['qnr_id' => $qnr_id]);
            return response()->json([
                'code' => 404,
                'status' => 'error',
                'message' => "PDF file tidak ditemukan untuk QNR ID: {$qnr_id}."
            ], 404);
        }

        return response()->download($matchedFile->getRealPath(), $matchedFile->getFilename(), [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function previewPDF($qnr_id)
    {
        // Ambil data questionnaire berdasarkan ID
        $data = QuestionnaireInstance::where('qnr_id', $qnr_id)->with('answers')->firstOrFail();

        return view('pdf.questionnaire', [
            'answers' => $data->answers, // sesuaikan struktur datanya
            'qnr_id' => $qnr_id
        ]);
    }

}
