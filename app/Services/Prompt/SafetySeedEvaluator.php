<?php

namespace App\Services\Prompt;

use App\Contracts\PromptTypeEvaluator;
use App\Data\Llm\LlmUsageContext;
use App\Models\PromptTemplate;
use App\Models\PromptTestCase;
use App\Models\SafetyKeyword;
use App\PromptType;
use App\Services\Training\SafetyKeywordGenerator;

class SafetySeedEvaluator implements PromptTypeEvaluator
{
    public function __construct(
        private readonly SafetyKeywordGenerator $keywordGenerator,
    ) {}

    public function type(): PromptType
    {
        return PromptType::SafetySeed;
    }

    public function evaluate(
        PromptTestCase $case,
        bool $useLive,
        ?PromptTemplate $template,
        ?LlmUsageContext $usageContext = null,
    ): array {
        $category = $case->input['category'] ?? 'all';
        $result = $useLive
            ? $this->keywordGenerator->generate($category, $template, $usageContext)
            : $this->keywordGenerator->baseline($category, $template);

        return [
            'prompt_version' => $result->promptVersion,
            'provider' => $result->provider,
            'model' => $result->model,
            'output' => [
                'keywords' => $result->keywords,
                'keyword_counts' => $result->keywordCounts(),
            ],
        ];
    }

    public function validate(array $output, array $expect, array &$results): void
    {
        $keywords = $output['output']['keywords'] ?? [];
        $counts = $output['output']['keyword_counts'] ?? [];

        if ($expect['has_required_categories'] ?? false) {
            $required = SafetyKeyword::CATEGORIES;
            $missing = array_diff($required, array_keys($keywords));
            $results['has_required_categories'] = [
                'passed' => $missing === [],
                'expected' => implode(', ', $required),
                'actual' => $missing === [] ? 'all present' : 'missing: '.implode(', ', $missing),
            ];
        }

        if (isset($expect['min_keywords_per_category'])) {
            $min = $expect['min_keywords_per_category'];
            $allPassed = true;
            $details = [];

            foreach ($keywords as $cat => $categoryKeywords) {
                $count = $counts[$cat] ?? count($categoryKeywords);
                $ok = $count >= $min;
                if (! $ok) {
                    $allPassed = false;
                    $details[] = "{$cat}:{$count}";
                }
            }
            $results['min_keywords_per_category'] = [
                'passed' => $allPassed,
                'expected' => ">= {$min} per category",
                'actual' => $allPassed ? 'all met' : 'below min: '.implode(', ', $details),
            ];
        }

        if ($expect['is_valid_json'] ?? false) {
            $results['is_valid_json'] = [
                'passed' => is_array($keywords) && $keywords !== [],
                'expected' => 'valid JSON object with categories',
                'actual' => is_array($keywords) ? 'valid' : 'invalid',
            ];
        }

        if (isset($expect['suicide_keywords_are_urgent'])) {
            $suicideWords = $keywords['suicide'] ?? [];
            $results['has_suicide_keywords'] = [
                'passed' => count($suicideWords) > 0,
                'expected' => '>= 1 suicide keywords',
                'actual' => count($suicideWords),
            ];
        }
    }
}
