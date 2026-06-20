<?php

namespace App\Models;

use Database\Factories\PromptTemplateFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * @property string $id
 * @property string $version
 * @property string $type
 * @property int|null $revision
 * @property string|null $source_template_id
 * @property string $system_prompt
 * @property string $user_prompt_template
 * @property bool $is_active
 * @property Carbon|null $archived_at
 */
class PromptTemplate extends Model
{
    /** @use HasFactory<PromptTemplateFactory> */
    use HasFactory;

    use HasUlids;

    public const TYPE_GOALS = 'goals';

    public const TYPE_ROUND = 'round';

    public const TYPE_REPORT = 'report';

    public const TYPE_SAFETY = 'safety';

    public const TYPE_SAFETY_SEED = 'safety_seed';

    /**
     * @var list<string>
     */
    public const TYPES = [
        self::TYPE_GOALS,
        self::TYPE_ROUND,
        self::TYPE_REPORT,
        self::TYPE_SAFETY,
        self::TYPE_SAFETY_SEED,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'version',
        'type',
        'revision',
        'source_template_id',
        'system_prompt',
        'user_prompt_template',
        'is_active',
        'archived_at',
    ];

    /**
     * Get the active template for a given type.
     */
    public static function activeFor(string $type): ?self
    {
        return static::query()
            ->where('type', $type)
            ->where('is_active', true)
            ->whereNull('archived_at')
            ->first();
    }

    /**
     * Get the active version string for a given type, falling back to hardcoded defaults.
     */
    public static function activeVersion(string $type): string
    {
        $template = static::activeFor($type);

        if ($template !== null) {
            return $template->version;
        }

        return static::fallbackVersion($type);
    }

    /**
     * Get the hardcoded fallback version for a given type.
     */
    public static function fallbackVersion(string $type): string
    {
        return match ($type) {
            self::TYPE_GOALS => 'dorm-goals-v1',
            self::TYPE_ROUND => 'dorm-roleplay-v1',
            self::TYPE_REPORT => 'dorm-report-v1',
            self::TYPE_SAFETY => 'safety-v1',
            self::TYPE_SAFETY_SEED => 'safety-seed-v1',
            default => throw new InvalidArgumentException("Unknown prompt template type: {$type}"),
        };
    }

    /**
     * @param  array{system_prompt: string, user_prompt_template: string}  $attributes
     */
    public function createNextVersion(array $attributes): self
    {
        return DB::transaction(function () use ($attributes): self {
            $templates = self::query()
                ->where('type', $this->type)
                ->lockForUpdate()
                ->get();

            $nextRevision = ((int) $templates->max('revision')) + 1;

            return self::query()->create([
                'version' => self::versionFor($this->type, $nextRevision),
                'type' => $this->type,
                'revision' => $nextRevision,
                'source_template_id' => $this->id,
                'system_prompt' => $attributes['system_prompt'],
                'user_prompt_template' => $attributes['user_prompt_template'],
                'is_active' => false,
            ]);
        }, attempts: 3);
    }

    public static function versionFor(string $type, int $revision): string
    {
        $prefix = match ($type) {
            self::TYPE_GOALS => 'dorm-goals',
            self::TYPE_ROUND => 'dorm-roleplay',
            self::TYPE_REPORT => 'dorm-report',
            self::TYPE_SAFETY => 'safety',
            self::TYPE_SAFETY_SEED => 'safety-seed',
            default => throw new InvalidArgumentException("Unknown prompt template type: {$type}"),
        };

        return "{$prefix}-v{$revision}";
    }

    public function nextVersion(): string
    {
        $nextRevision = ((int) self::query()->where('type', $this->type)->max('revision')) + 1;

        return self::versionFor($this->type, $nextRevision);
    }

    /**
     * @return HasMany<PromptEvaluationBatch, $this>
     */
    public function evaluationBatches(): HasMany
    {
        return $this->hasMany(PromptEvaluationBatch::class);
    }

    /**
     * @return HasMany<PromptEvaluationRun, $this>
     */
    public function evaluationRuns(): HasMany
    {
        return $this->hasMany(PromptEvaluationRun::class);
    }

    /**
     * @return BelongsTo<PromptTemplate, $this>
     */
    public function sourceTemplate(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_template_id');
    }

    /**
     * @return HasMany<PromptTemplate, $this>
     */
    public function childVersions(): HasMany
    {
        return $this->hasMany(self::class, 'source_template_id');
    }

    public function canBeActivated(): bool
    {
        if ($this->archived_at !== null) {
            return false;
        }

        return $this->evaluationBatches()
            ->where('status', PromptEvaluationBatch::STATUS_COMPLETED)
            ->where('mode', PromptEvaluationBatch::MODE_LIVE)
            ->whereColumn('passed_cases', 'total_cases')
            ->where('total_cases', '>', 0)
            ->exists();
    }

    public function archive(): void
    {
        if ($this->is_active) {
            throw ValidationException::withMessages([
                'template' => '激活中的模板不能归档，请先激活同类型的其他版本。',
            ]);
        }

        $this->forceFill(['archived_at' => now()])->save();
    }

    public function restore(): void
    {
        $this->forceFill(['archived_at' => null])->save();
    }

    public function hasTrainingUsage(): bool
    {
        return TrainingSession::query()->where('prompt_version', $this->version)->exists()
            || TrainingRound::query()->where('prompt_version', $this->version)->exists();
    }

    public function hasRunningEvaluation(): bool
    {
        return $this->evaluationBatches()
            ->whereIn('status', [
                PromptEvaluationBatch::STATUS_PENDING,
                PromptEvaluationBatch::STATUS_RUNNING,
            ])
            ->exists();
    }

    public function evaluationBatchCount(): int
    {
        return $this->evaluationBatches()->count();
    }

    public function evaluationRunCount(): int
    {
        $batchIds = $this->evaluationBatches()->select('id');

        return PromptEvaluationRun::query()
            ->where(function (Builder $query) use ($batchIds): void {
                $query
                    ->where('prompt_template_id', $this->id)
                    ->orWhereIn('prompt_evaluation_batch_id', $batchIds);
            })
            ->count();
    }

    public function canBePermanentlyDeleted(): bool
    {
        return ! $this->is_active
            && ! $this->hasTrainingUsage()
            && ! $this->hasRunningEvaluation()
            && ! $this->childVersions()->exists();
    }

    public function permanentDeletionBlockReason(): ?string
    {
        if ($this->is_active) {
            return '激活中的模板不能删除。';
        }

        if ($this->childVersions()->exists()) {
            return '该模板已有后续版本，只能归档。';
        }

        if ($this->hasTrainingUsage()) {
            return '该模板已用于真实训练，只能归档。';
        }

        if ($this->hasRunningEvaluation()) {
            return '该模板仍有评估任务正在处理，请等待完成后再删除。';
        }

        return null;
    }

    /**
     * @param  Builder<PromptTemplate>  $query
     */
    public function scopeVisible(Builder $query, bool $showArchived = false): void
    {
        if (! $showArchived) {
            $query->whereNull('archived_at');
        }
    }

    /**
     * Build the full user prompt by interpolating context into the template.
     *
     * @param  array<string, mixed>  $context
     */
    public function buildUserPrompt(array $context): string
    {
        $json = json_encode($context, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        return str_replace('{context}', $json, $this->user_prompt_template);
    }

    /**
     * Mark this template as the active one for its type, deactivating all others of the same type.
     */
    public function markAsActive(): void
    {
        if ($this->archived_at !== null) {
            throw ValidationException::withMessages([
                'template' => '已归档模板不能激活，请先恢复。',
            ]);
        }

        DB::transaction(function (): void {
            static::query()
                ->where('type', $this->type)
                ->where('id', '!=', $this->id)
                ->update(['is_active' => false]);

            $this->forceFill(['is_active' => true])->save();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'revision' => 'integer',
            'is_active' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }
}
