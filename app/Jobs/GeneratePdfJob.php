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

        // 👉 AMBIL SCHEMA (questionnaire_json) DARI TEMPLATE
        $schema = json_decode($instance->questionnaire->questionnaire_json ?? '[]', true);

        // 👉 JAWABAN
        $answers = json_decode($answer->answers_json ?? '[]', true);

        $data = [
            'qnr_id' => $instance->qnr_id,
            'questionnaire_name' => $instance->questionnaire->questionnaire_name,
            'questionnaire_description' => $instance->questionnaire->questionnaire_description ?? '-',
            'formatted_date' => $formattedDate,

            // === PENTING: kirim ke view ===
            'schema' => $schema,
            'answers' => $answers,
            'questionnaire' => $instance->questionnaire,
            'instance' => $instance,
            'title' => 'Questionnaire Asuransi Ciputra Life',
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
            $pdf = Pdf::loadView('pdf.questionnaire', $data)
                ->setPaper('A4', 'portrait');

            $pdf->save($pdfPath);
        } catch (\Throwable $e) {
            Log::error("Gagal generate PDF untuk QNR ID: {$this->qnrId}", [
                'error' => $e->getMessage(),
            ]);
        }
    }

}
