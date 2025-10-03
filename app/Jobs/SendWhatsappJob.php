<?php

namespace App\Jobs;

use App\Services\Whatsapp\WhatsappClient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendWhatsappJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public array $data;

    /**
     * Create a new job instance.
     *
     * @param array $data
     */
    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Pastikan delivery_method = whatsapp
        if (($this->data['delivery_method'] ?? null) !== 'whatsapp') {
            Log::warning('SendWhatsappJob dibatalkan: delivery_method bukan whatsapp', [
                'data' => $this->data,
            ]);
            return;
        }

        $to = $this->data['contact_number'] ?? null;

        if (empty($to)) {
            Log::error('SendWhatsappJob gagal: contact_number kosong', [
                'data' => $this->data,
            ]);
            return;
        }

        // Persiapkan pesan
        $name = $this->data['recipient_name'] ?? '';
        $link = $this->data['questionnaire_link'] ?? '#';
        $message = "Halo " . ($name ?: '') . ",\nBerikut link questionnaire Anda:\n$link";

        try {
            $wa = new WhatsappClient();
            $result = $wa->sendMessage($to, $message);

            if ($result['ok']) {
                Log::info('✅ WhatsApp berhasil dikirim', [
                    'to' => $to,
                    'messageId' => $result['messageId'] ?? null,
                ]);
            } else {
                Log::error('❌ WhatsApp gagal dikirim', [
                    'to' => $to,
                    'error' => $result['error'] ?? 'Unknown error',
                ]);
            }
        } catch (\Throwable $ex) {
            Log::error('❌ Exception saat kirim WhatsApp', [
                'to' => $to,
                'error' => $ex->getMessage(),
            ]);
        }
    }
}
