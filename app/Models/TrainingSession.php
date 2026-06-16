<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
    'completed_at',
    'expires_at',
])]
class TrainingSession extends Model
{
    use HasUlids;

    public const STATUS_FEEDBACK_READY = 'feedback_ready';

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
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'feedback' => 'array',
            'report' => 'array',
            'completed_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }
}
