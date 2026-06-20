<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class TrainingSetting extends Model
{
    use HasUlids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'max_rounds',
    ];

    public static function current(): self
    {
        return static::query()->firstOrCreate(['key' => 'default'], [
            'max_rounds' => (int) config('training.default_max_rounds'),
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_rounds' => 'integer',
        ];
    }
}
