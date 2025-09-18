<?php

namespace App\Jobs;

use App\Models\QuestionnaireAnswer;
use App\Models\QuestionnaireInstance;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

class GeneratePdfJob implements ShouldQueue
{
    use Queueable, Dispatchable, InteractsWithQueue, SerializesModels;

    public $qnrId;
    public $fileName;

    /**
     * Create a new job instance.
     */
    public function __construct($qnrId, $fileName)
    {
        $this->qnrId = $qnrId;
        $this->fileName = $fileName;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $instance = QuestionnaireInstance::with('questionnaire')
            ->where('qnr_id', $this->qnrId)
            ->first();

        if (!$instance || !$instance->questionnaire) {
            Log::warning("Instance tidak ditemukan untuk QNR ID: {$this->qnrId}");
            return;
        }

        $answer = QuestionnaireAnswer::where('qnr_id', $this->qnrId)->first();
        if (!$answer) {
            Log::warning("Jawaban tidak ditemukan untuk QNR ID: {$this->qnrId}");
            return;
        }

        Carbon::setLocale('id');
        $formattedDate = Carbon::now()->translatedFormat('d F Y') . ' pukul ' . Carbon::now()->format('H:i');

        // Pastikan answers berupa array
        $answers = $answer->answers_json;
        if (is_string($answers)) {
            $answers = json_decode($answers, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::error("answers_json invalid JSON untuk QNR ID: {$this->qnrId}", [
                    'raw' => Str::limit((string) $answer->answers_json, 500),
                ]);
                $answers = [];
            }
        } elseif (!is_array($answers)) {
            $answers = [];
        }

        $data = [
            'qnr_id' => $instance->qnr_id,
            'questionnaire_name' => $instance->questionnaire->questionnaire_name,
            'questionnaire_description' => $instance->questionnaire->questionnaire_description ?? '-',
            'answers' => $answers,
            'formatted_date' => $formattedDate,
        ];

        // === Lokasi penyimpanan: KONSISTEN dengan controller download ===
        $storagePath = public_path('pdf');                 // <- kamu saat ini baca dari sini
        File::ensureDirectoryExists($storagePath, 0755, true);

        $fileName = "{$this->fileName}.pdf";               // ex: QNR-00082.pdf
        $pdfPath = $storagePath . '/' . $fileName;

        if (File::exists($pdfPath)) {
            File::delete($pdfPath);
        }

        try {
            // Preflight: render Blade ke HTML dulu biar error kebaca jelas di log
            $html = view('pdf.questionnaire', $data)->render();

            // Opsi yang bikin dompdf lebih stabil
            Pdf::setOptions([
                'isRemoteEnabled' => true,
                'isHtml5ParserEnabled' => true,
                'chroot' => base_path(), // amanin path
                // 'tempDir'           => storage_path('app/temp'), // opsional
            ]);

            $pdf = Pdf::loadHTML($html)->setPaper('A4', 'portrait');

            // Simpan dengan output() (lebih kompatibel lintas versi)
            File::put($pdfPath, $pdf->output());

            Log::info("PDF sukses digenerate", [
                'qnr_id' => $this->qnrId,
                'path' => $pdfPath,
            ]);
        } catch (\Throwable $e) {
            Log::error("Gagal generate PDF untuk QNR ID: {$this->qnrId}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            // Boleh throw lagi kalau mau mem-fail job
            // throw $e;
        }
    }
}
