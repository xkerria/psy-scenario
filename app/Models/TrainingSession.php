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
 * @property string|null $user_id
 * @property string $visitor_id
 * @property string $training_topic_id
 * @property string $training_scenario_id
 * @property string $delete_token_hash
 * @property string $status
 * @property string|null $concern
 * @property string|null $goal
 * @property list<array{value: string, label: string, description: string}>|null $goal_options
 * @property string|null $opening_message
 * @property int $max_rounds
 * @property int $completed_rounds
 * @property string|null $end_reason
 * @property string|null $original_response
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
 * @property Carbon|null $report_started_at
 * @property Carbon|null $report_generated_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'visitor_id',
    'user_id',
    'training_topic_id',
    'training_scenario_id',
    'delete_token_hash',
    'status',
    'concern',
    'goal',
    'goal_options',
    'opening_message',
    'max_rounds',
    'completed_rounds',
    'end_reason',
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
    'report_started_at',
    'report_generated_at',
    'feedback_error',
    'completed_at',
    'expires_at',
])]
class TrainingSession extends Model
{
    use HasUlids;

    public const STATUS_SELECTING_CONCERN = 'selecting_concern';

    public const STATUS_GENERATING_GOALS = 'generating_goals';

    public const STATUS_SELECTING_GOAL = 'selecting_goal';

    public const STATUS_TRAINING = 'training';

    public const STATUS_SAFETY_PROCESSING = 'safety_processing';

    public const STATUS_ROUND_PROCESSING = 'round_processing';

    public const STATUS_REPORT_PROCESSING = 'report_processing';

    public const STATUS_FAILED = 'failed';

    public const STATUS_SAFETY_HOLD = 'safety_hold';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_PROCESSING = self::STATUS_ROUND_PROCESSING;

    public const STATUS_FEEDBACK_READY = self::STATUS_TRAINING;

    public const STATUS_FEEDBACK_FAILED = self::STATUS_FAILED;

    public const END_REASON_USER_STOPPED = 'user_stopped';

    public const END_REASON_ROUND_LIMIT = 'round_limit';

    public const END_REASON_SAFETY_HOLD = 'safety_hold';

    /**
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_SELECTING_CONCERN,
        self::STATUS_GENERATING_GOALS,
        self::STATUS_SELECTING_GOAL,
        self::STATUS_TRAINING,
        self::STATUS_SAFETY_PROCESSING,
        self::STATUS_ROUND_PROCESSING,
        self::STATUS_REPORT_PROCESSING,
        self::STATUS_FAILED,
        self::STATUS_SAFETY_HOLD,
        self::STATUS_COMPLETED,
    ];

    /**
     * @var list<string>
     */
    public const PROCESSING_STATUSES = [
        self::STATUS_GENERATING_GOALS,
        self::STATUS_SAFETY_PROCESSING,
        self::STATUS_ROUND_PROCESSING,
        self::STATUS_REPORT_PROCESSING,
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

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
     * @return HasMany<LlmUsageLedger, $this>
     */
    public function llmUsageLedgers(): HasMany
    {
        return $this->hasMany(LlmUsageLedger::class);
    }

    /**
     * @return HasOne<LlmCall, $this>
     */
    public function latestLlmCall(): HasOne
    {
        return $this->hasOne(LlmCall::class)->latestOfMany();
    }

    /**
     * @return HasMany<TrainingRound, $this>
     */
    public function rounds(): HasMany
    {
        return $this->hasMany(TrainingRound::class)->orderBy('round_number');
    }

    /**
     * @return HasOne<TrainingRound, $this>
     */
    public function latestRound(): HasOne
    {
        return $this->hasOne(TrainingRound::class)->latestOfMany('round_number');
    }

    public function hasReachedRoundLimit(): bool
    {
        return $this->completed_rounds >= $this->max_rounds;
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
            'goal_options' => 'array',
            'max_rounds' => 'integer',
            'completed_rounds' => 'integer',
            'feedback_started_at' => 'datetime',
            'feedback_generated_at' => 'datetime',
            'report_started_at' => 'datetime',
            'report_generated_at' => 'datetime',
            'completed_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }
}
