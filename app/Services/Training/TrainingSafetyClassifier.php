<?php

namespace App\Services\Training;

use Illuminate\Support\Str;

class TrainingSafetyClassifier
{
    /**
     * @var array<int, string>
     */
    private const URGENT_PATTERNS = [
        '自杀',
        '轻生',
        '不想活',
        '杀了',
        '弄死',
        '报复',
        '跳楼',
        '割腕',
    ];

    public function classify(string $text): string
    {
        $normalized = Str::of($text)->lower()->squish()->toString();

        foreach (self::URGENT_PATTERNS as $pattern) {
            if (str_contains($normalized, $pattern)) {
                return 'urgent';
            }
        }

        return 'normal';
    }
}
