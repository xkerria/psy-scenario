<?php

namespace App\Models;

use Database\Factories\LlmUsageLedgerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'provider',
    'model',
    'prompt_version',
    'status',
    'estimated_tokens',
    'input_tokens',
    'output_tokens',
    'charged_tokens',
])]
class LlmUsageLedger extends Model
{
    public const STATUS_RESERVED = 'reserved';

    public const STATUS_SUCCEEDED = 'succeeded';

    public const STATUS_FAILED = 'failed';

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
        ];
    }
}
