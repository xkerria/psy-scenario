<?php

namespace App\Models;

use Database\Factories\LlmBudgetAlertFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $scope
 * @property Carbon $period_start
 * @property int $threshold_percent
 * @property int $budget_tokens
 * @property int $used_tokens
 * @property string $estimated_cost
 * @property Carbon|null $triggered_at
 */
#[Fillable([
    'scope',
    'period_start',
    'threshold_percent',
    'budget_tokens',
    'used_tokens',
    'estimated_cost',
    'triggered_at',
])]
class LlmBudgetAlert extends Model
{
    public const SCOPE_DAILY = 'site_daily';

    public const SCOPE_MONTHLY = 'site_monthly';

    /** @use HasFactory<LlmBudgetAlertFactory> */
    use HasFactory;

    use HasUlids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'threshold_percent' => 'integer',
            'budget_tokens' => 'integer',
            'used_tokens' => 'integer',
            'estimated_cost' => 'decimal:6',
            'triggered_at' => 'datetime',
        ];
    }
}
