<?php

namespace App\Models;

use Database\Factories\PromptEvaluationRunFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $prompt_test_case_id
 * @property string $prompt_version
 * @property string $provider
 * @property string $model
 * @property string $status
 * @property int|null $duration_ms
 * @property array<string, mixed>|null $output
 * @property array<string, mixed>|null $validation_results
 * @property int $run_index
 * @property Carbon|null $executed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PromptEvaluationRun extends Model
{
    /** @use HasFactory<PromptEvaluationRunFactory> */
    use HasFactory;

    use HasUlids;

    public const STATUS_PASSED = 'passed';

    public const STATUS_FAILED = 'failed';

    public const STATUS_ERROR = 'error';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'prompt_test_case_id',
        'prompt_version',
        'provider',
        'model',
        'status',
        'duration_ms',
        'output',
        'validation_results',
        'run_index',
        'executed_at',
    ];

    /**
     * @return BelongsTo<PromptTestCase, $this>
     */
    public function testCase(): BelongsTo
    {
        return $this->belongsTo(PromptTestCase::class, 'prompt_test_case_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'output' => 'array',
            'validation_results' => 'array',
            'duration_ms' => 'integer',
            'run_index' => 'integer',
            'executed_at' => 'datetime',
        ];
    }
}
