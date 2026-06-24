<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $training_session_id
 * @property int $round_number
 * @property string $status
 * @property string $user_message
 * @property string|null $roleplay_response
 * @property array<string, mixed>|null $coach_feedback
 * @property string|null $feedback_provider
 * @property string|null $feedback_model
 * @property string|null $prompt_version
 * @property string|null $error
 * @property Carbon|null $generated_at
 */
#[Fillable([
    'training_session_id',
    'round_number',
    'status',
    'user_message',
    'roleplay_response',
    'coach_feedback',
    'feedback_provider',
    'feedback_model',
    'prompt_version',
    'error',
    'generated_at',
])]
class TrainingRound extends Model
{
    use HasUlids;

    public const STATUS_SAFETY_PROCESSING = 'safety_processing';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    public const STATUS_SAFETY_HOLD = 'safety_hold';

    /**
     * @return BelongsTo<TrainingSession, $this>
     */
    public function trainingSession(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class);
    }

    /**
     * @return HasMany<LlmUsageLedger, $this>
     */
    public function llmUsageLedgers(): HasMany
    {
        return $this->hasMany(LlmUsageLedger::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'round_number' => 'integer',
            'coach_feedback' => 'array',
            'generated_at' => 'datetime',
        ];
    }
}
