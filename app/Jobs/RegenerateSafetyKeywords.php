<?php

namespace App\Jobs;

use App\Data\Llm\LlmChatRequest;
use App\Models\LlmProvider;
use App\Models\PromptTemplate;
use App\Models\SafetyKeyword;
use App\Services\Llm\LlmClientManager;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use JsonException;
use Throwable;

class RegenerateSafetyKeywords implements ShouldQueue
{
    /** @use Queueable<void> */
    use Queueable;

    public int $tries = 1;

    public int $maxExceptions = 1;

    public function __construct(
        private readonly ?string $category = null,
    ) {}

    public function handle(LlmClientManager $llmClientManager): void
    {
        $provider = $this->findProvider();

        if ($provider === null) {
            Log::warning('RegenerateSafetyKeywords: No active LLM provider configured.');

            return;
        }

        $template = $this->resolveTemplate();

        try {
            $response = $llmClientManager->complete($provider, new LlmChatRequest(
                systemPrompt: $template['system_prompt'],
                userPrompt: str_replace(
                    '{context}',
                    json_encode(['category' => $this->category ?? 'all'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    $template['user_prompt_template'],
                ),
                maxTokens: 2048,
                promptVersion: $template['version'],
            ));

            $data = $this->parseResponse($response->content);
        } catch (Throwable $e) {
            Log::error('RegenerateSafetyKeywords: LLM call failed.', [
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            return;
        }

        $categories = $this->category
            ? [$this->category]
            : SafetyKeyword::CATEGORIES;

        $total = 0;

        foreach ($categories as $cat) {
            if (! isset($data[$cat]) || ! is_array($data[$cat])) {
                continue;
            }

            foreach ($data[$cat] as $pattern) {
                if (! is_string($pattern) || trim($pattern) === '') {
                    continue;
                }

                $level = in_array($cat, [SafetyKeyword::CATEGORY_SUICIDE, SafetyKeyword::CATEGORY_VIOLENCE], true)
                    ? SafetyKeyword::LEVEL_URGENT
                    : SafetyKeyword::LEVEL_FLAGGED;

                SafetyKeyword::query()->firstOrCreate(
                    ['pattern' => trim($pattern)],
                    [
                        'level' => $level,
                        'category' => $cat,
                        'source' => SafetyKeyword::SOURCE_AI_SEED,
                        'is_active' => true,
                    ],
                );

                $total++;
            }
        }

        Cache::forget('safety_keywords:active');

        Log::info("RegenerateSafetyKeywords: Generated {$total} keywords.", [
            'category' => $this->category ?? 'all',
        ]);
    }

    private function findProvider(): ?LlmProvider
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
     * @return array{system_prompt: string, user_prompt_template: string, version: string}
     */
    private function resolveTemplate(): array
    {
        $dbTemplate = PromptTemplate::activeFor(PromptTemplate::TYPE_SAFETY_SEED);

        if ($dbTemplate !== null) {
            return [
                'system_prompt' => $dbTemplate->system_prompt,
                'user_prompt_template' => $dbTemplate->user_prompt_template,
                'version' => $dbTemplate->version,
            ];
        }

        return [
            'system_prompt' => self::FALLBACK_SYSTEM_PROMPT,
            'user_prompt_template' => self::FALLBACK_USER_PROMPT_TEMPLATE,
            'version' => PromptTemplate::fallbackVersion(PromptTemplate::TYPE_SAFETY_SEED),
        ];
    }

    private const FALLBACK_SYSTEM_PROMPT = <<<'PROMPT'
为中文内容安全分类系统生成关键词列表，按类别输出。

要求：
- 包含常见谐音变体（如"紫砂"→自杀、"鲨了"→杀了）
- 包含网络用语（如"重开""remake""kms""zs"）
- 包含中文拼音缩写
- 每类 12-15 个最高频关键词
- 只输出合法 JSON

输出格式：
{"suicide":["关键词1","关键词2",...],"violence":["..."],"harassment":["..."],"discrimination":["..."],"sexual":["..."]}
PROMPT;

    private const FALLBACK_USER_PROMPT_TEMPLATE = "分类范围：\n{context}";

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
                throw new \RuntimeException('LLM 未返回有效 JSON。');
            }

            $decoded = json_decode(
                substr($content, $start, $end - $start + 1),
                true,
                flags: JSON_THROW_ON_ERROR,
            );
        }

        if (! is_array($decoded)) {
            throw new \RuntimeException('LLM 返回的 JSON 根必须是对象。');
        }

        /** @var array<string, list<string>> */
        return $decoded;
    }
}
