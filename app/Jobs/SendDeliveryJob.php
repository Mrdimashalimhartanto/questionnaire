<?php

namespace App\Jobs;

use App\Services\DeliveryService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;

class SendDeliveryJob implements ShouldQueue
{
    use Dispatchable, Queueable;

    public function __construct(public string $method, public array $payload)
    {
    }

    public function handle()
    {
        if ($this->method === 'whatsapp') {
            DeliveryService::sendWhatsAppLink($this->payload['phone'], $this->payload['link'], $this->payload['name'] ?? null);
        } else {
            DeliveryService::sendEmailLink($this->payload['email'], $this->payload['link'], $this->payload['name'] ?? null);
        }
    }
}
