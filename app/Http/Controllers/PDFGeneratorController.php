<?php

namespace App\Http\Controllers;

use App\Jobs\GeneratePdfJob;
use App\Models\QuestionnaireAnswer;
use App\Models\QuestionnaireInstance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use OpenApi\Annotations as OA;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Response;

class PDFGeneratorController extends Controller
{

    /**
     * @OA\Post(
     *   path="/api/v1/pdf/generate",
     *   tags={"PDF"},
     *   operationId="generateQuestionnairePdf",
     *   summary="Generate PDF untuk hasil questionnaire",
     *   description="Membuat file PDF berdasarkan questionnaire instance (qnr_id) dan mengembalikan nama file serta base64 konten PDF.",
     *   security={{"XApiKey": {}, "XSecretKey": {}}},
     *
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       type="object",
     *       required={"qnr_id","file_name"},
     *       @OA\Property(property="qnr_id", type="string", example="QNR-00001", description="ID instance questionnaire"),
     *       @OA\Property(property="file_name", type="string", example="questionnaire_result_00001", description="Nama file tanpa ekstensi .pdf")
     *     )
     *   ),
     *
     *   @OA\Response(
     *     response=200,
     *     description="PDF berhasil dibuat",
     *     @OA\JsonContent(
     *       type="object",
     *       @OA\Property(property="code", type="integer", example=200),
     *       @OA\Property(property="status", type="string", example="success"),
     *       @OA\Property(property="message", type="string", example="PDF berhasil dibuat"),
     *       @OA\Property(property="file_name", type="string", example="questionnaire_result_00001.pdf"),
     *       @OA\Property(property="base64_pdf", type="string", example="JVBERi0xLjQKJYGBgYEK...==")
     *     )
     *   ),
     *
     *   @OA\Response(
     *     response=404,
     *     description="Data questionnaire atau jawaban tidak ditemukan",
     *     @OA\JsonContent(
     *       type="object",
     *       @OA\Property(property="code", type="integer", example=404),
     *       @OA\Property(property="status", type="string", example="error"),
     *       @OA\Property(property="message", type="string", example="Questionnaire data not found.")
     *     )
     *   ),
     *
     *   @OA\Response(
     *     response=500,
     *     description="Gagal generate PDF",
     *     @OA\JsonContent(
     *       type="object",
     *       @OA\Property(property="code", type="integer", example=500),
     *       @OA\Property(property="status", type="string", example="error"),
     *       @OA\Property(property="message", type="string", example="Gagal generate PDF: detail error")
     *     )
     *   ),
     *
     *   @OA\Parameter(
     *     name="X-Api-Key",
     *     in="header",
     *     required=true,
     *     description="API Key milik broker",
     *     @OA\Schema(type="string")
     *   ),
     *   @OA\Parameter(
     *     name="X-Secret-Key",
     *     in="header",
     *     required=true,
     *     description="Secret Key milik broker",
     *     @OA\Schema(type="string")
     *   )
     * )
     */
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

        Carbon::setLocale('id');
        $formattedDate = Carbon::now()->translatedFormat('d F Y') . ' pukul ' . Carbon::now()->format('H:i');

        $data = [
            'qnr_id' => $instance->qnr_id,
            'questionnaire_name' => $instance->questionnaire->questionnaire_name,
            'questionnaire_description' => $instance->questionnaire->questionnaire_description ?? '-',
            'answers' => json_decode($answer->answers_json, true),
            'formatted_date' => $formattedDate,
        ];

        $storagePath = public_path('pdf'); // Changed here
        if (!File::exists($storagePath)) {
            File::makeDirectory($storagePath, 0755, true);
        }

        $fileName = $request->file_name . '.pdf';
        $fullPath = $storagePath . '/' . $fileName;

        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }

        try {
            // $pdf = Pdf::loadView('pdf.questionnaire', $data)->setPaper('A4', 'portrait');
            // $pdf->save($fullPath);
            // Kirim proses ke queue
            GeneratePdfJob::dispatch($request->qnr_id, $request->file_name);
        } catch (\Throwable $e) {
            Log::error('Gagal dispatch GeneratePdfJob', ['error' => $e->getMessage()]);
            return response()->json([
                'code' => 500,
                'status' => 'error',
                'message' => 'Gagal generate PDF: ' . $e->getMessage()
            ], 500);
        }

        return response()->json([
            'code' => 200,
            'status' => 'success',
            'message' => 'PDF berhasil dibuat',
            'file_name' => $fileName,
            'base64_pdf' => base64_encode(File::get($fullPath)),
        ]);
    }


    /**
     * @OA\Get(
     *   path="/api/v1/pdf/{qnr_id}/download",
     *   tags={"PDF"},
     *   operationId="downloadQuestionnairePdf",
     *   summary="Download PDF hasil questionnaire",
     *   description="Mengunduh file PDF untuk questionnaire berdasarkan QNR ID. Jika query file_name disediakan, sistem akan mengambil file sesuai nama; jika tidak, sistem akan mencari file yang mengandung QNR ID di nama file.",
     *   security={{"XApiKey": {}, "XSecretKey": {}}},
     *
     *   @OA\Parameter(
     *     name="qnr_id",
     *     in="path",
     *     required=true,
     *     description="ID instance questionnaire (QNR ID)",
     *     @OA\Schema(type="string"),
     *     example="QNR-00001"
     *   ),
     *   @OA\Parameter(
     *     name="file_name",
     *     in="query",
     *     required=false,
     *     description="Nama file tanpa ekstensi .pdf (opsional). Jika diisi, sistem akan langsung mencari file spesifik ini.",
     *     @OA\Schema(type="string"),
     *     example="questionnaire_result_00001"
     *   ),
     *
     *   @OA\Response(
     *     response=200,
     *     description="Sukses - file PDF dikembalikan sebagai binary stream",
     *     @OA\MediaType(
     *       mediaType="application/pdf",
     *       @OA\Schema(type="string", format="binary")
     *     )
     *   ),
     *
     *   @OA\Response(
     *     response=404,
     *     description="QNR ID atau file PDF tidak ditemukan",
     *     @OA\JsonContent(
     *       type="object",
     *       @OA\Property(property="code", type="integer", example=404),
     *       @OA\Property(property="status", type="string", example="error"),
     *       @OA\Property(property="message", type="string", example="PDF file tidak ditemukan untuk QNR ID: QNR-00001.")
     *     )
     *   )
     * )
     */

    public static function makeSignedDownloadUrl(string $qnrId, int $minutes = 15): string
    {
        return URL::temporarySignedRoute(
            'pdf.download.public',
            now()->addMinutes($minutes),
            ['qnr_id' => $qnrId]
        );
    }

    public function downloadPDFPublic(Request $request, string $qnr_id)
    {
        // 1) Validasi QNR
        $instance = QuestionnaireInstance::where('qnr_id', $qnr_id)->first();
        if (!$instance) {
            Log::warning('Download PDF gagal: QNR ID tidak ditemukan', ['qnr_id' => $qnr_id]);
            return response()->json([
                'code' => 404,
                'status' => 'error',
                'message' => "QNR ID {$qnr_id} tidak ditemukan.",
            ], 404);
        }

        // 2) Lokasi file
        $storagePath = public_path('pdf');

        // 3) Opsional: download by file_name=? (dihardening)
        if ($request->has('file_name')) {
            $fileNameRaw = (string) $request->query('file_name', '');
            // izinkan alnum, dash, underscore saja
            if (!preg_match('/^[A-Za-z0-9_\-\.]+$/', $fileNameRaw)) {
                return response()->json([
                    'code' => 422,
                    'status' => 'fail',
                    'message' => 'Nama file tidak valid.',
                ], 422);
            }
            $fileName = pathinfo($fileNameRaw, PATHINFO_FILENAME) . '.pdf';
            $filePath = $storagePath . DIRECTORY_SEPARATOR . $fileName;

            if (!File::exists($filePath)) {
                Log::warning('File PDF tidak ditemukan by file_name', ['file_name' => $fileName]);
                return response()->json([
                    'code' => 404,
                    'status' => 'error',
                    'message' => "PDF file dengan nama {$fileName} tidak ditemukan.",
                ], 404);
            }

            return Response::download($filePath, $fileName, [
                'Content-Type' => 'application/pdf',
                // ganti jadi 'inline' kalau ingin dibuka di tab
                'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            ]);
        }

        // 4) Cari file berdasarkan QNR ID di nama file (case-insensitive)
        $matchedFile = collect(File::files($storagePath))->first(function ($file) use ($qnr_id) {
            return str_contains(strtolower($file->getFilename()), strtolower($qnr_id));
        });

        if (!$matchedFile) {
            Log::warning('File PDF tidak ditemukan by QNR ID', ['qnr_id' => $qnr_id]);
            return response()->json([
                'code' => 404,
                'status' => 'error',
                'message' => "PDF file tidak ditemukan untuk QNR ID: {$qnr_id}.",
            ], 404);
        }

        return Response::download(
            $matchedFile->getRealPath(),
            $matchedFile->getFilename(),
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $matchedFile->getFilename() . '"',
            ]
        );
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
