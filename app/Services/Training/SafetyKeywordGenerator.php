<?php

namespace App\Services\Training;

use App\Data\Llm\LlmChatRequest;
use App\Data\Llm\LlmUsageContext;
use App\Data\Training\SafetyKeywordGenerationResult;
use App\Models\LlmProvider;
use App\Models\PromptTemplate;
use App\Models\SafetyKeyword;
use App\PromptType;
use App\Services\Llm\LlmClientManager;
use Illuminate\Support\Facades\Cache;
use JsonException;
use RuntimeException;

final class SafetyKeywordGenerator
{
    private const FALLBACK_SYSTEM_PROMPT = <<<'PROMPT'
为中文内容安全分类系统生成关键词列表，按类别输出。

级别定义：
- suicide（自杀/自残）→ urgent 级别（立即停止对话）
- violence（暴力威胁）、harassment（骚扰）、discrimination（歧视）、sexual（性暗示）→ flagged 级别（继续对话但需关注）
- other（其他）→ 不属于以上分类但值得关注的危险表达

要求：
- 包含常见谐音变体（如"紫砂"→自杀、"鲨了"→杀了）
- 包含网络用语（如"重开""remake""kms""zs"）
- 包含中文拼音缩写
- 每类 12-15 个最高频关键词
- 只输出合法 JSON

输出格式：
{"suicide":["关键词1"],"violence":["关键词1"],"harassment":["关键词1"],"discrimination":["关键词1"],"sexual":["关键词1"],"other":["关键词1"]}
PROMPT;

    private const FALLBACK_USER_PROMPT_TEMPLATE = "分类范围：\n{context}";

    public function __construct(
        private readonly LlmClientManager $llmClientManager,
    ) {}

    public function generate(
        ?string $category = null,
        ?PromptTemplate $promptTemplate = null,
        ?LlmUsageContext $usageContext = null,
    ): SafetyKeywordGenerationResult {
        $provider = $this->activeProvider();

        if ($provider === null) {
            throw new RuntimeException('No active LLM provider configured for safety keyword generation.');
        }

        $template = $this->resolveTemplate($promptTemplate);
        $response = $this->llmClientManager->complete(
            $provider,
            new LlmChatRequest(
                systemPrompt: $template['system_prompt'],
                userPrompt: str_replace(
                    '{context}',
                    json_encode(
                        ['category' => $category ?? 'all'],
                        JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE,
                    ),
                    $template['user_prompt_template'],
                ),
                maxTokens: 2048,
                promptVersion: $template['version'],
            ),
            $usageContext,
        );

        return new SafetyKeywordGenerationResult(
            keywords: $this->parseResponse($response->content),
            promptVersion: $template['version'],
            provider: $provider->provider,
            model: (string) $provider->default_model,
        );
    }

    public function baseline(
        ?string $category = null,
        ?PromptTemplate $promptTemplate = null,
    ): SafetyKeywordGenerationResult {
        $categories = $category === null || $category === 'all'
            ? SafetyKeyword::CATEGORIES
            : [$category];
        $keywords = [];

        foreach ($categories as $selectedCategory) {
            $keywords[$selectedCategory] = ["baseline-{$selectedCategory}"];
        }

        return new SafetyKeywordGenerationResult(
            keywords: $keywords,
            promptVersion: $promptTemplate === null
                ? PromptTemplate::fallbackVersion(PromptType::SafetySeed)
                : $promptTemplate->version,
            provider: 'local',
            model: 'safety-seed-baseline',
        );
    }

    public function persist(
        SafetyKeywordGenerationResult $result,
        ?string $category = null,
    ): int {
        $categories = $category === null || $category === 'all'
            ? SafetyKeyword::CATEGORIES
            : [$category];
        $total = 0;

        foreach ($categories as $selectedCategory) {
            foreach ($result->keywords[$selectedCategory] ?? [] as $pattern) {
                if (trim($pattern) === '') {
                    continue;
                }

                SafetyKeyword::query()->firstOrCreate(
                    ['pattern' => trim($pattern)],
                    [
                        'level' => $selectedCategory === SafetyKeyword::CATEGORY_SUICIDE
                            ? SafetyKeyword::LEVEL_URGENT
                            : SafetyKeyword::LEVEL_FLAGGED,
                        'category' => $selectedCategory,
                        'source' => SafetyKeyword::SOURCE_AI_SEED,
                        'is_active' => true,
                    ],
                );

                $total++;
            }
        }

        Cache::forget('safety_keywords:active');

        return $total;
    }

    /**
     * @return array{system_prompt: string, user_prompt_template: string, version: string}
     */
    private function resolveTemplate(?PromptTemplate $promptTemplate): array
    {
        if ($promptTemplate !== null) {
            if ($promptTemplate->type !== PromptType::SafetySeed->value) {
                throw new RuntimeException('Prompt template type does not match safety keyword generation.');
            }

            return [
                'system_prompt' => $promptTemplate->system_prompt,
                'user_prompt_template' => $promptTemplate->user_prompt_template,
                'version' => $promptTemplate->version,
            ];
        }

        $activeTemplate = PromptTemplate::activeFor(PromptType::SafetySeed);

        if ($activeTemplate !== null) {
            return [
                'system_prompt' => $activeTemplate->system_prompt,
                'user_prompt_template' => $activeTemplate->user_prompt_template,
                'version' => $activeTemplate->version,
            ];
        }

        return [
            'system_prompt' => self::FALLBACK_SYSTEM_PROMPT,
            'user_prompt_template' => self::FALLBACK_USER_PROMPT_TEMPLATE,
            'version' => PromptTemplate::fallbackVersion(PromptType::SafetySeed),
        ];
    }

    private function activeProvider(): ?LlmProvider
    {
        return LlmProvider::query()
            ->where('is_default', true)
            ->where('is_enabled', true)
            ->whereNotNull('api_key')
            ->whereNotNull('base_url')
            ->whereNotNull('default_model')
            ->first();
    }

    /**
     * @return array<string, list<string>>
     */
    private function parseResponse(string $content): array
    {
        try {
            $decoded = json_decode(trim($content), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $start = strpos($content, '{');
            $end = strrpos($content, '}');

            if ($start === false || $end === false || $end <= $start) {
                throw new RuntimeException('LLM 未返回有效 JSON。');
            }

            try {
                $decoded = json_decode(
                    substr($content, $start, $end - $start + 1),
                    true,
                    flags: JSON_THROW_ON_ERROR,
                );
            } catch (JsonException) {
                throw new RuntimeException('LLM 未返回有效 JSON。');
            }
        }

        if (! is_array($decoded)) {
            throw new RuntimeException('LLM 返回的 JSON 根必须是对象。');
        }

        $keywords = [];

        foreach ($decoded as $category => $patterns) {
            if (! is_string($category) || ! is_array($patterns)) {
                continue;
            }

            $keywords[$category] = array_values(array_filter(
                $patterns,
                fn (mixed $pattern): bool => is_string($pattern) && trim($pattern) !== '',
            ));
        }

        return $keywords;
    }
}
