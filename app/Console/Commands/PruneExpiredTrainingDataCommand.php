<?php

namespace App\Console\Commands;

use App\Models\LlmUsageLedger;
use App\Models\TrainingRound;
use App\Models\TrainingSession;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('training:prune-expired {--dry-run : Only report how many records would be deleted}')]
#[Description('Prune expired training sessions and unlink their LLM usage ledgers.')]
class PruneExpiredTrainingDataCommand extends Command
{
    public function handle(): int
    {
        $expiredQuery = TrainingSession::query()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now());

        $skippedProcessingCount = (clone $expiredQuery)
            ->whereIn('status', TrainingSession::PROCESSING_STATUSES)
            ->count();

        $sessionIds = (clone $expiredQuery)
            ->whereNotIn('status', TrainingSession::PROCESSING_STATUSES)
            ->pluck('id');

        if ($this->option('dry-run')) {
            $this->components->info("将删除 {$sessionIds->count()} 条过期训练记录。");
            $this->components->info("处理中跳过 {$skippedProcessingCount} 条。");

            return self::SUCCESS;
        }

        $deletedCount = DB::transaction(function () use ($sessionIds): int {
            if ($sessionIds->isEmpty()) {
                return 0;
            }

            $roundIds = TrainingRound::query()
                ->whereIn('training_session_id', $sessionIds)
                ->pluck('id');

            LlmUsageLedger::query()
                ->where(function ($query) use ($sessionIds, $roundIds): void {
                    $query->whereIn('training_session_id', $sessionIds);

                    if ($roundIds->isNotEmpty()) {
                        $query->orWhereIn('training_round_id', $roundIds);
                    }
                })
                ->update([
                    'user_id' => null,
                    'training_session_id' => null,
                    'training_round_id' => null,
                ]);

            return TrainingSession::query()
                ->whereKey($sessionIds)
                ->delete();
        });

        $this->components->info("已删除 {$deletedCount} 条过期训练记录。");
        $this->components->info("处理中跳过 {$skippedProcessingCount} 条。");

        return self::SUCCESS;
    }
}
