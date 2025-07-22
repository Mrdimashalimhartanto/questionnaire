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
use Spatie\Browsershot\Browsershot;

class PDFGeneratorController extends Controller
{
    public function generatePDF(Request $request)
    {
        // ✅ Validasi input dari request
        $request->validate([
            'qnr_id' => 'required|string|exists:questionnaire_instances,qnr_id',
            'file_name' => 'required|string',
        ]);

        // ✅ Ambil data instance dan relasi templatenya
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

        // ✅ Ambil data jawaban dari tabel questionnaire_answers
        $answer = QuestionnaireAnswer::where('qnr_id', $request->qnr_id)->first();
        if (!$answer) {
            return response()->json([
                'code' => 404,
                'status' => 'error',
                'message' => 'Jawaban untuk questionnaire ini belum tersedia.'
            ], 404);
        }

        // ✅ Format tanggal
        Carbon::setLocale('id');
        $formattedDate = Carbon::now()->translatedFormat('d F Y') . ' pukul ' . Carbon::now()->format('H:i');

        // ✅ Siapkan data untuk Blade
        $data = [
            'qnr_id' => $instance->qnr_id,
            'questionnaire_name' => $instance->questionnaire->questionnaire_name,
            'questionnaire_description' => $instance->questionnaire->questionnaire_description ?? '-',
            'answers' => json_decode($answer->answers_json, true),
            'formatted_date' => $formattedDate,
        ];

        // ✅ Render view blade jadi HTML
        try {
            $html = view('pdf.questionnaire', $data)->render();
        } catch (\Throwable $e) {
            return response()->json([
                'code' => 500,
                'status' => 'error',
                'message' => 'Gagal me-render blade ke HTML: ' . $e->getMessage()
            ], 500);
        }

        // ✅ Path penyimpanan
        $storagePath = storage_path('app/pdf');
        if (!File::exists($storagePath)) {
            File::makeDirectory($storagePath, 0755, true);
        }

        $fileName = $request->qnr_id . '.pdf';
        $fullPath = $storagePath . '/' . $fileName;

        // ✅ Hapus jika sudah ada
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }

        // ✅ Generate PDF dengan Browsershot
        try {
            Browsershot::html($html)
                ->noSandbox() // penting di Windows
                ->showBackground()
                ->format('A4')
                ->timeout(120) // Naikkan timeout jadi 60 detik
                ->timeout(300) // Naikkan timeout jadi 60 detik
                ->noSandbox()
                ->save($fullPath);
        } catch (\Throwable $e) {
            return response()->json([
                'code' => 500,
                'status' => 'error',
                'message' => 'Gagal generate PDF: ' . $e->getMessage()
            ], 500);
        }

        // ✅ Kembalikan respon sukses + base64 file
        return response()->json([
            'code' => 200,
            'status' => 'success',
            'message' => 'PDF berhasil dibuat',
            'file_name' => $fileName,
            'base64_pdf' => base64_encode(File::get($fullPath)),
        ]);
    }

    public function downloadPDF(Request $request, $qnr_id)
    {
        // ✅ Pastikan QNR ID valid
        $instance = QuestionnaireInstance::where('qnr_id', $qnr_id)->first();
        if (!$instance) {
            return response()->json([
                'code' => 404,
                'status' => 'error',
                'message' => 'QNR ID not found.'
            ], 404);
        }

        $storagePath = storage_path('app/pdf');

        // ✅ Cek jika user kirim file_name
        if ($request->has('file_name')) {
            $fileName = $request->query('file_name') . '.pdf';
            $filePath = $storagePath . '/' . $fileName;

            if (!File::exists($filePath)) {
                return response()->json([
                    'code' => 404,
                    'status' => 'error',
                    'message' => "PDF file not found for file name: $fileName"
                ], 404);
            }

            return response()->download($filePath, $fileName, [
                'Content-Type' => 'application/pdf',
            ]);
        }

        // ✅ Cari file yang mengandung QNR ID
        $matchedFile = collect(File::files($storagePath))->first(callback: function ($file) use ($qnr_id) {
            return stripos($file->getFilename(), $qnr_id) !== false;
        });

        if (!$matchedFile) {
            return response()->json([
                'code' => 404,
                'status' => 'error',
                'message' => "PDF file not found for QNR ID: $qnr_id"
            ], 404);
        }

        return response()->download($matchedFile->getRealPath(), $matchedFile->getFilename(), [
            'Content-Type' => 'application/pdf',
        ]);
    }


    // public function downloadPDF(Request $request, $qnr_id)
    // {
    //     // Cek apakah QNR ID valid dan ada di database
    //     $instance = QuestionnaireInstance::where('qnr_id', $qnr_id)->first();

    //     if (!$instance) {
    //         Log::warning("Download PDF gagal: QNR ID tidak ditemukan", ['qnr_id' => $qnr_id]);
    //         return response()->json([
    //             'code' => 404,
    //             'status' => 'error',
    //             'message' => "QNR ID {$qnr_id} tidak ditemukan."
    //         ], 404);
    //     }

    //     // Path ke folder PDF
    //     $storagePath = public_path('pdf');

    //     // Jika file_name diberikan, gunakan langsung
    //     if ($request->has('file_name')) {
    //         $fileName = $request->query('file_name') . '.pdf';
    //         $filePath = $storagePath . '/' . $fileName;

    //         if (!File::exists($filePath)) {
    //             Log::warning("File PDF tidak ditemukan berdasarkan nama file", ['file_name' => $fileName]);
    //             return response()->json([
    //                 'code' => 404,
    //                 'status' => 'error',
    //                 'message' => "PDF file dengan nama {$fileName} tidak ditemukan."
    //             ], 404);
    //         }

    //         return response()->download($filePath, $fileName, [
    //             'Content-Type' => 'application/pdf',
    //         ]);
    //     }

    //     // Jika file_name tidak diberikan, cari berdasarkan QNR ID di nama file
    //     $matchedFile = collect(File::files($storagePath))->first(function ($file) use ($qnr_id) {
    //         return str_contains(strtolower($file->getFilename()), strtolower($qnr_id));
    //     });

    //     if (!$matchedFile) {
    //         Log::warning("File PDF tidak ditemukan berdasarkan QNR ID", ['qnr_id' => $qnr_id]);
    //         return response()->json([
    //             'code' => 404,
    //             'status' => 'error',
    //             'message' => "PDF file tidak ditemukan untuk QNR ID: {$qnr_id}."
    //         ], 404);
    //     }

    //     return response()->download($matchedFile->getRealPath(), $matchedFile->getFilename(), [
    //         'Content-Type' => 'application/pdf',
    //     ]);
    // }

}
