<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Models\QuestionnaireInstance;

class ExpireQuestionnaireMiddleware
{
    protected string $lockKey = 'questionnaire:expire:lock';
    protected int $lockTtl = 30; // detik
    protected int $chunkSize = 500;
    protected ?int $maxBatches = 3; // batasi jumlah batch per request

    public function handle(Request $request, Closure $next)
    {
        // Hanya coba ambil lock singkat untuk menjalankan expire job ringan
        try {
            $lock = Cache::lock($this->lockKey, $this->lockTtl);

            if ($lock->get()) {
                try {
                    $this->runExpireJob();
                } catch (\Throwable $e) {
                    Log::error('ExpireQuestionnaireMiddleware job failed: ' . $e->getMessage(), [
                        'trace' => $e->getTraceAsString(),
                    ]);
                } finally {
                    // release lock
                    try {
                        $lock->release();
                    } catch (\Throwable $e) {
                        // ignore release error
                        Log::warning('ExpireQuestionnaireMiddleware lock release error: ' . $e->getMessage());
                    }
                }
            }
        } catch (\Throwable $e) {
            // Jika cache driver tidak support lock, jalankan fallback satu chunk
            Log::warning('ExpireQuestionnaireMiddleware lock error: ' . $e->getMessage());
            try {
                $this->runExpireJob(false);
            } catch (\Throwable $ex) {
                Log::error('ExpireQuestionnaireMiddleware fallback failed: ' . $ex->getMessage());
            }
        }

        return $next($request);
    }

    protected function runExpireJob(bool $useBatchesControl = true): void
    {
        $batches = 0;

        QuestionnaireInstance::query()
            ->where('status', 'pending')
            ->whereNotNull('expired_at')
            ->where('expired_at', '<=', now())
            ->select('id')
            ->orderBy('id')
            ->chunkById($this->chunkSize, function ($rows) use (&$batches, $useBatchesControl) {
                $ids = $rows->pluck('id')->all();
                if (empty($ids)) {
                    return;
                }

                QuestionnaireInstance::whereIn('id', $ids)
                    ->update([
                        'status' => 'expired',
                        'updated_at' => now(),
                    ]);

                $batches++;
                Log::info('ExpireQuestionnaireMiddleware: expired batch', [
                    'batch' => $batches,
                    'count' => count($ids),
                ]);

                if ($useBatchesControl && $this->maxBatches !== null && $batches >= $this->maxBatches) {
                    // Stop further chunking
                    throw new \Exception('Max batches reached in middleware expire job');
                }
            });
    }
}
