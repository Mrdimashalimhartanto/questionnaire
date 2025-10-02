<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use App\Models\CallbackLog;
use Throwable;
use Illuminate\Queue\InteractsWithQueue;

class SendCallbackJob implements ShouldQueue
{
    use Dispatchable, Queueable, SerializesModels, InteractsWithQueue;

    public $url;
    public $payload; // array
    public $headers; // array
    public $tries = 3;
    public $backoff = [5, 30, 120];

    public function __construct(string $url, array $payload, array $headers = [])
    {
        $this->url = $url;
        $this->payload = $payload;
        $this->headers = $headers;
    }

    public function handle()
    {
        // set reasonable timeout and retry at client level too
        $response = Http::withHeaders($this->headers)
            ->timeout(10)
            ->retry(2, 100) // optional client retry
            ->post($this->url, $this->payload);

        // log the request+response to DB (CallbackLog model assumed)
        CallbackLog::create([
            'external_id' => $this->payload['external_id'] ?? null,
            'method' => 'POST',
            'path' => parse_url($this->url, PHP_URL_PATH) ?: null,
            'query' => json_encode([]),
            'headers' => json_encode($this->headers),
            'payload' => json_encode($this->payload),
            'ip' => null,
            'user_agent' => null,
            'response_status' => $response->status(),
            'notes' => $response->body(),
        ]);
    }

    public function failed(Throwable $exception)
    {
        // Log failure as well so kita bisa inspect later
        CallbackLog::create([
            'external_id' => $this->payload['external_id'] ?? null,
            'method' => 'POST',
            'path' => parse_url($this->url, PHP_URL_PATH) ?: null,
            'query' => json_encode([]),
            'headers' => json_encode($this->headers),
            'payload' => json_encode($this->payload),
            'ip' => null,
            'user_agent' => null,
            'response_status' => 0,
            'notes' => $exception->getMessage(),
        ]);
    }
}
