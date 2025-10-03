<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\QuestionnaireInstance;
use Illuminate\Support\Facades\Log;

class ExpireQuestionnaireInstances extends Command
{
    protected $signature = 'questionnaire:expire-instances 
                            {--chunk=500 : chunk size for processing} 
                            {--max_batches=null : optional max batches to run}';
    protected $description = 'Mark questionnaire instances as expired when expired_at <= now() and status is pending';

    public function handle()
    {
        $this->info('Expire job started at ' . now()->toDateTimeString());
        $chunk = (int) $this->option('chunk') ?: 500;
        $maxBatches = $this->option('max_batches') ? (int) $this->option('max_batches') : null;
        $batches = 0;

        QuestionnaireInstance::query()
            ->where('status', 'pending')
            ->whereNotNull('expired_at')
            ->where('expired_at', '<=', now())
            ->select('id') // only ids to reduce memory
            ->orderBy('id')
            ->chunkById($chunk, function ($rows) use (&$batches, $maxBatches) {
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
                $this->info(sprintf("Expired %d records (batch #%d)", count($ids), $batches));
                Log::info('questionnaire:expired-batch', ['batch' => $batches, 'count' => count($ids)]);

                if ($maxBatches !== null && $batches >= $maxBatches) {
                    // break chunking by throwing an exception that chunkById will not catch
                    throw new \Exception('Max batches reached');
                }
            });

        $this->info('Expire job finished at ' . now()->toDateTimeString());
        return 0;
    }
}
