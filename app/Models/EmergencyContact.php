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
 * @property string $region
 * @property string $country
 * @property string|null $province
 * @property string|null $city
 * @property string $name
 * @property string $phone
 * @property string $type
 * @property string|null $description
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class EmergencyContact extends Model
{
    use HasUlids;

    public const REGION_CN = 'cn';

    public const TYPE_HOTLINE = 'hotline';

    public const TYPE_MEDICAL = 'medical';

    public const TYPE_PSYCHOLOGICAL = 'psychological';

    public const TYPE_LEGAL = 'legal';

    public const TYPE_SOCIAL = 'social';

    /**
     * @var list<string>
     */
    public const TYPES = [
        self::TYPE_HOTLINE,
        self::TYPE_MEDICAL,
        self::TYPE_PSYCHOLOGICAL,
        self::TYPE_LEGAL,
        self::TYPE_SOCIAL,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'region',
        'country',
        'province',
        'city',
        'name',
        'phone',
        'type',
        'description',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeForRegion(Builder $query, string $region): void
    {
        $query->where('region', $region);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order');
    }

    /**
     * @return array{key: list<string>}
     */
    public static function getActiveForRegion(string $region): array
    {
        /** @var CacheRepository $cache */
        $cache = Cache::driver();

        return $cache->remember('emergency_contacts:region:'.$region, now()->addMinutes(30), function () use ($region): array {
            return self::query()
                ->where('region', $region)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'name', 'phone', 'type', 'description']);
        });
    }
}
