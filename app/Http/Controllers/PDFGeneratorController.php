<?php

namespace App\Http\Controllers;

use App\Models\QuestionnaireInstance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;

class PDFGeneratorController extends Controller
{

    public function generatePDF(Request $request)
    {
        // ✅ Validasi input
        $request->validate([
            'qnr_id' => 'required|string|exists:questionnaire_instances,qnr_id',
            'file_name' => 'required|string',
        ]);

        // ✅ Ambil data questionnaire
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

        // ✅ Format tanggal
        Carbon::setLocale('id');
        $formattedDate = Carbon::now()->translatedFormat('d F Y') . ' pukul ' . Carbon::now()->format('H:i');

        // ✅ Siapkan data untuk view Blade
        $data = [
            'qnr_id' => $instance->qnr_id,
            'questionnaire_name' => $instance->questionnaire->questionnaire_name,
            'questionnaire_description' => $instance->questionnaire->questionnaire_description ?? '-',
            'answers' => json_decode($instance->answers_json, true),
            'formatted_date' => $formattedDate,
        ];

        // ✅ Generate PDF dari Blade
        try {
            $pdf = Pdf::loadView('pdf.questionnaire', $data);
        } catch (\Throwable $e) {
            return response()->json([
                'code' => 500,
                'status' => 'error',
                'message' => 'Failed to load PDF view: ' . $e->getMessage()
            ], 500);
        }

        // ✅ Buat folder jika belum ada
        $storagePath = storage_path('app/pdf');
        if (!File::exists($storagePath)) {
            File::makeDirectory($storagePath, 0755, true);
        }

        // ✅ Simpan dengan nama file custom (tanpa _qnr_id kalau lo mau bebas)
        $fileName = $request->file_name . '.pdf';
        $fullPath = $storagePath . '/' . $fileName;

        // ✅ Hapus file lama jika ada
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }

        // ✅ Simpan file PDF ke disk
        try {
            File::put($fullPath, $pdf->output());
        } catch (\Throwable $e) {
            return response()->json([
                'code' => 500,
                'status' => 'error',
                'message' => 'Failed to write PDF to disk: ' . $e->getMessage()
            ], 500);
        }

        // ✅ Pastikan file tersimpan
        if (!File::exists($fullPath)) {
            return response()->json([
                'code' => 500,
                'status' => 'error',
                'message' => 'Failed to store PDF file.'
            ], 500);
        }

        // ✅ Encode base64
        $base64 = base64_encode(File::get($fullPath));

        // ✅ Return JSON response
        return response()->json([
            'code' => 200,
            'status' => 'success',
            'message' => 'PDF generated successfully',
            'file_name' => $fileName,
            'base64_pdf' => $base64,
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

        // ✅ Path folder PDF
        $storagePath = storage_path('app/pdf');

        // ✅ Kalau user kirim file_name (manual via query)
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

        // ✅ Kalau tidak ada file_name → cari file yang mengandung qnr_id di namanya
        $matchedFile = collect(File::files($storagePath))->first(function ($file) use ($qnr_id) {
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
}
