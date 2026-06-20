<?php

namespace App\Models;

use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * @property string $id
 * @property string $pattern
 * @property string $level — 'urgent' | 'flagged'
 * @property string $category — 'suicide' | 'violence' | 'harassment' | 'discrimination' | 'sexual' | 'other'
 * @property string $source — 'ai_seed' | 'manual'
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class SafetyKeyword extends Model
{
    use HasUlids;

    public const LEVEL_URGENT = 'urgent';

    public const LEVEL_FLAGGED = 'flagged';

    public const CATEGORY_SUICIDE = 'suicide';

    public const CATEGORY_VIOLENCE = 'violence';

    public const CATEGORY_HARASSMENT = 'harassment';

    public const CATEGORY_DISCRIMINATION = 'discrimination';

    public const CATEGORY_SEXUAL = 'sexual';

    public const CATEGORY_OTHER = 'other';

    public const SOURCE_AI_SEED = 'ai_seed';

    public const SOURCE_MANUAL = 'manual';

    /**
     * @var list<string>
     */
    public const LEVELS = [self::LEVEL_URGENT, self::LEVEL_FLAGGED];

    /**
     * @var list<string>
     */
    public const CATEGORIES = [
        self::CATEGORY_SUICIDE,
        self::CATEGORY_VIOLENCE,
        self::CATEGORY_HARASSMENT,
        self::CATEGORY_DISCRIMINATION,
        self::CATEGORY_SEXUAL,
        self::CATEGORY_OTHER,
    ];

    /**
     * @var list<string>
     */
    public const SOURCES = [self::SOURCE_AI_SEED, self::SOURCE_MANUAL];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'pattern',
        'level',
        'category',
        'source',
        'is_active',
    ];

    /**
     * Get all active keyword patterns, grouped by level.
     *
     * @return array{urgent: list<string>, flagged: list<string>}
     */
    public static function getActivePatterns(): array
    {
        /** @var CacheRepository $cache */
        $cache = Cache::driver();

        return $cache->remember('safety_keywords:active', now()->addMinutes(30), function (): array {
            $keywords = self::query()
                ->where('is_active', true)
                ->get(['pattern', 'level']);

            return [
                self::LEVEL_URGENT => array_values($keywords->where('level', self::LEVEL_URGENT)
                    ->map(fn (self $keyword): string => $keyword->pattern)
                    ->all()),
                self::LEVEL_FLAGGED => array_values($keywords->where('level', self::LEVEL_FLAGGED)
                    ->map(fn (self $keyword): string => $keyword->pattern)
                    ->all()),
            ];
        });
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeByLevel(Builder $query, string $level): void
    {
        $query->where('level', $level);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeByCategory(Builder $query, string $category): void
    {
        $query->where('category', $category);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
