<?php

namespace App\Models;

use Database\Factories\LlmUsageLedgerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'training_session_id',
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
])]
class LlmUsageLedger extends Model
{
    public const STATUS_RESERVED = 'reserved';

    public const STATUS_SUCCEEDED = 'succeeded';

    public const STATUS_FAILED = 'failed';

    public const STATUS_RELEASED = 'released';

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
        ];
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
}
