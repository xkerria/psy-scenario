<?php

namespace App\Data\Training;

final readonly class SafetyKeywordGenerationResult
{
    /**
     * @param  array<string, list<string>>  $keywords
     */
    public function __construct(
        public array $keywords,
        public string $promptVersion,
        public string $provider,
        public string $model,
    ) {}

    /**
     * @return array<string, int>
     */
    public function keywordCounts(): array
    {
        $counts = [];

        foreach ($this->keywords as $category => $keywords) {
            $counts[$category] = count($keywords);
        }

        return $counts;
    }
}
