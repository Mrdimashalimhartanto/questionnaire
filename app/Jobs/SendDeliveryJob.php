<?php

namespace App\Jobs;

use App\Services\DeliveryService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendDeliveryJob implements ShouldQueue
{
    use Dispatchable, Queueable, InteractsWithQueue, SerializesModels;

    public function __construct(
        public string $method,
        public array $payload
    ) {
    }

    public function handle()
    {
        Log::info('SendDeliveryJob started', [
            'method' => $this->method,
            'payload' => $this->payload,
        ]);

        try {
            if ($this->method === 'whatsapp') {
                $phone = $this->payload['phone'] ?? null;
                $link = $this->payload['link'] ?? null;
                $name = $this->payload['name'] ?? null;

                if (!$phone || !$link) {
                    throw new \Exception("Missing phone or link for WhatsApp delivery");
                }

                $result = DeliveryService::sendWhatsAppLink($phone, $link, $name);
                Log::info('SendDeliveryJob WhatsApp result', ['result' => $result]);

            } else {
                $email = $this->payload['email'] ?? null;
                $link = $this->payload['link'] ?? null;
                $name = $this->payload['name'] ?? null;

                if (!$email || !$link) {
                    throw new \Exception("Missing email or link for Email delivery");
                }

                $result = DeliveryService::sendEmailLink($email, $link, $name);
                Log::info('SendDeliveryJob Email result', ['result' => $result]);
            }
        } catch (\Throwable $e) {
            Log::error('SendDeliveryJob failed', [
                'method' => $this->method,
                'payload' => $this->payload,
                'error' => $e->getMessage(),
            ]);

            // lempar lagi biar job bisa retry / masuk failed_jobs
            throw $e;
        }
    }
}
