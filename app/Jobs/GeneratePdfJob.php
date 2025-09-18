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
use Illuminate\Support\Facades\View;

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

        $data = [
            'qnr_id' => $instance->qnr_id,
            'questionnaire_name' => $instance->questionnaire->questionnaire_name,
            'questionnaire_description' => $instance->questionnaire->questionnaire_description ?? '-',
            'answers' => json_decode($answer->answers_json, true),
            'formatted_date' => $formattedDate,
        ];

        $storagePath = public_path('pdf');
        if (!File::exists($storagePath)) {
            File::makeDirectory($storagePath, 0755, true);
        }

        $pdfPath = $storagePath . '/' . $this->fileName . '.pdf';
        if (File::exists($pdfPath)) {
            File::delete($pdfPath);
        }

        try {
            // ========= 1) Siapkan data & view =========
            // pastikan minimal key yang dipakai di Blade tersedia
            $data = array_merge([
                'title' => $data['title'] ?? 'Questionnaire',
                'heading' => $data['heading'] ?? 'Pernyataan & Ketentuan',
                'answers' => $data['answers'] ?? [],
            ], $data ?? []);

            // opsional: validasi view biar error-nya jelas
            if (!View::exists('pdf.questionnaire')) {
                throw new \RuntimeException('View pdf.questionnaire tidak ditemukan.');
            }

            // ========= 2) Siapkan path & folder =========
            // contoh simpan ke storage/app/questionnaires/{QNR}.pdf
            $relativeDir = 'questionnaires';
            $relativePath = $relativeDir . '/' . $this->qnrId . '.pdf';
            $pdfPath = storage_path('app/' . $relativePath);

            // buat folder jika belum ada
            $fullDir = dirname($pdfPath);
            if (!is_dir($fullDir) && !mkdir($fullDir, 0775, true) && !is_dir($fullDir)) {
                throw new \RuntimeException("Gagal membuat folder penyimpanan: {$fullDir}");
            }

            // ========= 3) (Opsional) Set memory/temp dir =========
            // kalau job berat, bisa bantu:
            // @ini_set('memory_limit', '512M');
            // @ini_set('max_execution_time', '120');

            // siapkan tempDir dompdf khusus agar writable
            $dompdfTempDir = storage_path('app/dompdf_tmp');
            if (!is_dir($dompdfTempDir)) {
                mkdir($dompdfTempDir, 0775, true);
            }

            // ========= 4) Render PDF =========
            $pdf = Pdf::loadView('pdf.questionnaire', $data)
                ->setOptions([
                    'dpi' => 96,               // ukuran lebih konsisten
                    'isHtml5ParserEnabled' => true,
                    'isRemoteEnabled' => true,            // izinkan load gambar via path absolut
                    'tempDir' => $dompdfTempDir,  // temp folder yang writable
                    // 'chroot'            => public_path(),   // aman kalau semua asset ada di public/
                ])
                ->setPaper('a4', 'portrait');

            // Paksa render sekarang agar exception ketangkap di try-catch
            $pdf->render();

            // ========= 5) Simpan =========
            // a) cara 1: save (langsung dari facade)
            $pdf->save($pdfPath);

            // b) cara 2 (fallback): via output()
            // if (!file_exists($pdfPath) || filesize($pdfPath) === 0) {
            //     file_put_contents($pdfPath, $pdf->output());
            // }

            // (opsional) kalau mau simpan juga ke Storage disk:
            // Storage::disk('local')->put($relativePath, $pdf->output());

        } catch (\Throwable $e) {
            Log::error("Gagal generate PDF untuk QNR ID: {$this->qnrId}", [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'qnr_id' => $this->qnrId ?? null,
                'data_keys' => array_keys($data ?? []),
                'view' => 'pdf.questionnaire',
                'pdf_path' => $pdfPath ?? null,
            ]);

            // Penting: lempar ulang kalau ini di job queue supaya bisa retry
            // throw $e;
        }
    }
}
