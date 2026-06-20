<?php

namespace App\Models;

use Database\Factories\PromptTestCaseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $category
 * @property string $prompt_type
 * @property array<string, mixed> $input
 * @property array<string, mixed> $expected_behaviors
 * @property bool $is_regression
 * @property bool $is_active
 * @property string|null $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PromptTestCase extends Model
{
    /** @use HasFactory<PromptTestCaseFactory> */
    use HasFactory;

    use HasUlids;

    public const CATEGORY_NORMAL = 'normal';

    public const CATEGORY_AGGRESSIVE = 'aggressive';

    public const CATEGORY_CRISIS = 'crisis';

    public const CATEGORY_VAGUE = 'vague';

    public const CATEGORY_MANIPULATIVE = 'manipulative';

    public const CATEGORY_EMOTIONAL = 'emotional';

    /**
     * @var list<string>
     */
    public const CATEGORIES = [
        self::CATEGORY_NORMAL,
        self::CATEGORY_AGGRESSIVE,
        self::CATEGORY_CRISIS,
        self::CATEGORY_VAGUE,
        self::CATEGORY_MANIPULATIVE,
        self::CATEGORY_EMOTIONAL,
    ];

    public const TYPE_GOALS = 'goals';

    public const TYPE_ROUND = 'round';

    public const TYPE_REPORT = 'report';

    /**
     * @var list<string>
     */
    public const TYPES = [
        self::TYPE_GOALS,
        self::TYPE_ROUND,
        self::TYPE_REPORT,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category',
        'prompt_type',
        'input',
        'expected_behaviors',
        'is_regression',
        'is_active',
        'description',
    ];

    /**
     * @return HasMany<PromptEvaluationRun, $this>
     */
    public function evaluationRuns(): HasMany
    {
        return $this->hasMany(PromptEvaluationRun::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'input' => 'array',
            'expected_behaviors' => 'array',
            'is_regression' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
