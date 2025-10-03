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

    public string $url;
    public array $payload;
    public array $headers;

    /**
     * Max attempt: 3x
     */
    public $tries = 3;

    /**
     * Retry delay (detik)
     * → 10 menit, 20 menit, 30 menit
     */
    public $backoff = [600, 1200, 1800];

    public function __construct(string $url, array $payload, array $headers = [])
    {
        $this->url = $url;
        $this->payload = $payload;
        $this->headers = $headers;
    }

    public function handle()
    {
        $response = Http::withHeaders($this->headers)
            ->timeout(15)
            ->post($this->url, $this->payload);

        // Simpan hasil ke CallbackLog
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
            'notes' => $response->successful()
                ? 'Callback success'
                : 'Callback failed: ' . $response->body(),
        ]);

        // Kalau status bukan 2xx → lempar exception biar auto retry
        if (!$response->successful()) {
            throw new \Exception("HTTP Error: " . $response->status());
        }
    }

    public function failed(Throwable $exception)
    {
        // Catat kalau sudah final gagal setelah semua retry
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
            'notes' => 'Final failed after retries: ' . $exception->getMessage(),
        ]);
    }
}
