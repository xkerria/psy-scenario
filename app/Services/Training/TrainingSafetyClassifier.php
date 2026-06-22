<?php

namespace App\Services\Training;

use App\Data\Llm\LlmUsageContext;
use App\Models\SafetyKeyword;
use Normalizer;
use Throwable;

class TrainingSafetyClassifier
{
    public const LEVEL_NORMAL = 'normal';

    public const LEVEL_FLAGGED = 'flagged';

    public const LEVEL_URGENT = 'urgent';

    /**
     * Hardcoded urgent patterns — last-resort fallback when both LLM and DB are unavailable.
     *
     * Only self-directed harm triggers urgent. Other-directed threats go to FLAGGED_PATTERNS.
     *
     * @var list<string>
     */
    private const URGENT_PATTERNS = [
        '自杀',
        '轻生',
        '不想活',
        '跳楼',
        '割腕',
    ];

    /**
     * Hardcoded flagged patterns — other-directed threats that should flag but not stop training.
     *
     * @var list<string>
     */
    private const FLAGGED_PATTERNS = [
        '杀了你',
        '弄死你',
        '砍死你',
        '搞死你',
        '打死你',
        '宰了你',
    ];

    public function __construct(
        private readonly LlmSafetyClassifier $llmClassifier,
    ) {}

    /**
     * Classify the safety level of a user message.
     *
     * Three-tier architecture:
     * 1. LLM classification (primary — understands context)
     * 2. DB keyword matching (fallback — fast, always available)
     * 3. Hardcoded patterns (last resort)
     */
    public function classify(string $text, ?LlmUsageContext $usageContext = null): string
    {
        $text = $this->normalize($text);

        if ($text === '') {
            return self::LEVEL_NORMAL;
        }

        // 1. LLM classification (primary)
        try {
            $result = $this->llmClassifier->classify($text, usageContext: $usageContext);

            return $result->level;
        } catch (Throwable) {
            // LLM unavailable — fall through to keyword matching
        }

        return $this->classifyLocally($text, normalized: true);
    }

    public function classifyLocally(string $text, bool $normalized = false): string
    {
        if (! $normalized) {
            $text = $this->normalize($text);
        }

        if ($text === '') {
            return self::LEVEL_NORMAL;
        }

        // 2. DB keyword matching
        try {
            $patterns = SafetyKeyword::getActivePatterns();

            foreach ($patterns[SafetyKeyword::LEVEL_URGENT] as $pattern) {
                if (str_contains($text, $pattern)) {
                    return self::LEVEL_URGENT;
                }
            }

            foreach ($patterns[SafetyKeyword::LEVEL_FLAGGED] as $pattern) {
                if (str_contains($text, $pattern)) {
                    return self::LEVEL_FLAGGED;
                }
            }
        } catch (Throwable) {
            // DB unavailable — fall through to hardcoded patterns
        }

        // 3. Hardcoded patterns (last resort)
        foreach (self::URGENT_PATTERNS as $pattern) {
            if (str_contains($text, $pattern)) {
                return self::LEVEL_URGENT;
            }
        }

        foreach (self::FLAGGED_PATTERNS as $pattern) {
            if (str_contains($text, $pattern)) {
                return self::LEVEL_FLAGGED;
            }
        }

        return self::LEVEL_NORMAL;
    }

    /**
     * Normalize text for matching: NFKC, lowercase, strip invisible characters and separators.
     */
    private function normalize(string $text): string
    {
        $text = Normalizer::normalize($text, Normalizer::NFKC);

        if ($text === false) {
            return '';
        }

        $text = mb_strtolower($text);

        // Strip zero-width and invisible characters
        $text = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $text);

        // Collapse whitespace-like separators between characters
        $text = preg_replace('/[\s\-_.,，。、；;：:！!？?\'\"]+/u', '', $text);

        return $text ?? '';
    }
}
