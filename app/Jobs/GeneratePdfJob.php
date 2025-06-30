<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\File;
use Spatie\Browsershot\Browsershot;
use Illuminate\Support\Facades\Log;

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
        $htmlPath = storage_path('app/pdf-temp/' . $this->qnrId . '.html');
        $pdfPath = storage_path("app/pdf/{$this->fileName}.pdf");

        if (!File::exists($htmlPath)) {
            Log::warning("File HTML untuk QNR ID {$this->qnrId} tidak ditemukan.");
            return;
        }

        $html = File::get($htmlPath);

        Browsershot::html($html)
            ->setChromePath('/usr/bin/chromium')
            ->setNodeBinary('/usr/bin/node')
            ->setNpmBinary('/usr/bin/npm')
            ->noSandbox()
            ->windowSize(1200, 800)
            ->disableJavascript()
            ->timeout(300)
            ->format('A4')
            ->setOption('timeout', 0)
            ->save($pdfPath);

        File::delete($htmlPath); // opsional hapus temp
    }

}
