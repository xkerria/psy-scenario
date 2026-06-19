<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $visitor_id
 * @property string $training_topic_id
 * @property string $training_scenario_id
 * @property string $delete_token_hash
 * @property string $status
 * @property string $concern
 * @property string $goal
 * @property string $original_response
 * @property string|null $rewritten_response
 * @property string $safety_level
 * @property array<string, mixed>|null $feedback
 * @property array<string, mixed>|null $report
 * @property string $feedback_provider
 * @property string $feedback_model
 * @property string $prompt_version
 * @property string|null $feedback_error
 * @property Carbon|null $feedback_started_at
 * @property Carbon|null $feedback_generated_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'visitor_id',
    'training_topic_id',
    'training_scenario_id',
    'delete_token_hash',
    'status',
    'concern',
    'goal',
    'original_response',
    'rewritten_response',
    'safety_level',
    'feedback',
    'report',
    'feedback_provider',
    'feedback_model',
    'prompt_version',
    'feedback_started_at',
    'feedback_generated_at',
    'feedback_error',
    'completed_at',
    'expires_at',
])]
class TrainingSession extends Model
{
    use HasUlids;

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_FEEDBACK_READY = 'feedback_ready';

    public const STATUS_FEEDBACK_FAILED = 'feedback_failed';

    public const STATUS_SAFETY_HOLD = 'safety_hold';

    public const STATUS_COMPLETED = 'completed';

    /**
     * @return BelongsTo<TrainingTopic, $this>
     */
    public function topic(): BelongsTo
    {
        return $this->belongsTo(TrainingTopic::class, 'training_topic_id');
    }

    /**
     * @return BelongsTo<TrainingScenario, $this>
     */
    public function scenario(): BelongsTo
    {
        return $this->belongsTo(TrainingScenario::class, 'training_scenario_id');
    }

    /**
     * @return HasMany<LlmCall, $this>
     */
    public function llmCalls(): HasMany
    {
        return $this->hasMany(LlmCall::class);
    }

    /**
     * @return HasOne<LlmCall, $this>
     */
    public function latestLlmCall(): HasOne
    {
        return $this->hasOne(LlmCall::class)->latestOfMany();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'feedback' => 'array',
            'report' => 'array',
            'feedback_started_at' => 'datetime',
            'feedback_generated_at' => 'datetime',
            'completed_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }
}
