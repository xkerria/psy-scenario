<?php

namespace App\Models;

use Database\Factories\LlmUsageLedgerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'llm_provider_id',
    'user_id',
    'training_session_id',
    'training_round_id',
    'operation',
    'reservation_key',
    'ip_address_hash',
    'provider',
    'model',
    'prompt_version',
    'status',
    'estimated_tokens',
    'reserved_tokens',
    'input_tokens',
    'output_tokens',
    'charged_tokens',
    'duration_ms',
    'attempt',
    'error_type',
    'http_status',
    'fallback_type',
    'fallback_reason',
    'input_token_price_per_million',
    'output_token_price_per_million',
    'pricing_currency',
    'estimated_cost',
])]
class LlmUsageLedger extends Model
{
    public const STATUS_RESERVED = 'reserved';

    public const STATUS_SUCCEEDED = 'succeeded';

    public const STATUS_FAILED = 'failed';

    public const STATUS_RETRYING = 'retrying';

    public const STATUS_FALLBACK = 'fallback';

    public const STATUS_RELEASED = 'released';

    public const FALLBACK_LOCAL = 'local';

    public const FALLBACK_KEYWORDS = 'keywords';

    public const FALLBACK_HARDCODED = 'hardcoded';

    /** @use HasFactory<LlmUsageLedgerFactory> */
    use HasFactory;

    use HasUlids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estimated_tokens' => 'integer',
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'charged_tokens' => 'integer',
            'reserved_tokens' => 'integer',
            'duration_ms' => 'integer',
            'attempt' => 'integer',
            'http_status' => 'integer',
            'input_token_price_per_million' => 'decimal:6',
            'output_token_price_per_million' => 'decimal:6',
            'estimated_cost' => 'decimal:6',
        ];
    }

    /**
     * @return BelongsTo<LlmProvider, $this>
     */
    public function llmProvider(): BelongsTo
    {
        return $this->belongsTo(LlmProvider::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<TrainingSession, $this>
     */
    public function trainingSession(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class);
    }

    /**
     * @return BelongsTo<TrainingRound, $this>
     */
    public function trainingRound(): BelongsTo
    {
        return $this->belongsTo(TrainingRound::class);
    }
}
