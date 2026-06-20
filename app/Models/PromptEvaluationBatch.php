<?php

namespace App\Models;

use Database\Factories\PromptEvaluationBatchFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class PromptEvaluationBatch extends Model
{
    /** @use HasFactory<PromptEvaluationBatchFactory> */
    use HasFactory;

    use HasUlids;

    public const MODE_FAKE = 'fake';

    public const MODE_LIVE = 'live';

    public const SCOPE_REGRESSION = 'regression';

    public const SCOPE_ALL = 'all';

    public const STATUS_PENDING = 'pending';

    public const STATUS_RUNNING = 'running';

    public const STATUS_COMPLETED = 'completed';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'prompt_template_id',
        'mode',
        'scope',
        'status',
        'total_cases',
        'completed_cases',
        'passed_cases',
        'failed_cases',
        'error_cases',
        'started_at',
        'completed_at',
    ];

    /**
     * @return BelongsTo<PromptTemplate, $this>
     */
    public function promptTemplate(): BelongsTo
    {
        return $this->belongsTo(PromptTemplate::class);
    }

    /**
     * @return HasMany<PromptEvaluationRun, $this>
     */
    public function runs(): HasMany
    {
        return $this->hasMany(PromptEvaluationRun::class);
    }

    public function recordRun(PromptEvaluationRun $run): void
    {
        DB::transaction(function () use ($run): void {
            $batch = self::query()->lockForUpdate()->findOrFail($this->id);

            if ($batch->status === self::STATUS_COMPLETED) {
                return;
            }

            $completedCases = $batch->completed_cases + 1;
            $increments = match ($run->status) {
                PromptEvaluationRun::STATUS_PASSED => ['passed_cases' => $batch->passed_cases + 1],
                PromptEvaluationRun::STATUS_FAILED => ['failed_cases' => $batch->failed_cases + 1],
                default => ['error_cases' => $batch->error_cases + 1],
            };

            $batch->forceFill([
                'status' => $completedCases >= $batch->total_cases
                    ? self::STATUS_COMPLETED
                    : self::STATUS_RUNNING,
                'completed_cases' => $completedCases,
                'started_at' => $batch->started_at ?? now(),
                'completed_at' => $completedCases >= $batch->total_cases ? now() : null,
                ...$increments,
            ])->save();
        });

        $this->refresh();
    }

    public function passed(): bool
    {
        return $this->status === self::STATUS_COMPLETED
            && $this->total_cases > 0
            && $this->passed_cases === $this->total_cases;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_cases' => 'integer',
            'completed_cases' => 'integer',
            'passed_cases' => 'integer',
            'failed_cases' => 'integer',
            'error_cases' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}
