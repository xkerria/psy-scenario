<?php

namespace App\Console\Commands;

use App\Data\Llm\LlmChatRequest;
use App\Models\LlmProvider;
use App\Models\PromptTemplate;
use App\Models\SafetyKeyword;
use App\Services\Llm\LlmClientManager;
use Illuminate\Console\Command;
use JsonException;
use Throwable;

class SafetySeedKeywordsCommand extends Command
{
    protected $signature = 'safety:seed-keywords
                            {--category= : 指定类别 (suicide|violence|harassment|discrimination|sexual)}
                            {--dry-run : 仅展示生成结果，不写入数据库}';

    protected $description = '使用 AI 批量生成安全关键词种子数据';

    public function __construct(
        private readonly LlmClientManager $llmClientManager,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $provider = $this->findProvider();

        if ($provider === null) {
            $this->error('未找到已配置的默认 LLM 提供商。');

            return self::FAILURE;
        }

        $categories = $this->option('category')
            ? [$this->option('category')]
            : SafetyKeyword::CATEGORIES;

        $template = $this->resolveTemplate();

        $this->info('正在调用 LLM 生成安全关键词...');
        $this->info("使用 Prompt 模板: {$template['version']}");

        try {
            $response = $this->llmClientManager->complete($provider, new LlmChatRequest(
                systemPrompt: $template['system_prompt'],
                userPrompt: str_replace(
                    '{context}',
                    json_encode(['category' => $this->option('category') ?? 'all'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    $template['user_prompt_template'],
                ),
                maxTokens: 2048,
                promptVersion: $template['version'],
            ));

            $data = $this->parseResponse($response->content);
        } catch (Throwable $e) {
            $this->error("LLM 调用失败: {$e->getMessage()}");

            return self::FAILURE;
        }

        $total = 0;

        foreach ($categories as $category) {
            if (! isset($data[$category]) || ! is_array($data[$category])) {
                $this->warn("类别 \"{$category}\" 未生成数据，跳过。");

                continue;
            }

            $keywordsForCategory = $data[$category];
            $count = 0;

            foreach ($keywordsForCategory as $pattern) {
                if (! is_string($pattern) || trim($pattern) === '') {
                    continue;
                }

                $level = in_array($category, ['suicide', 'violence'], true)
                    ? SafetyKeyword::LEVEL_URGENT
                    : SafetyKeyword::LEVEL_FLAGGED;

                if ($this->option('dry-run')) {
                    $this->line("  [{$level}] [{$category}] {$pattern}");
                    $count++;

                    continue;
                }

                SafetyKeyword::query()->firstOrCreate(
                    ['pattern' => trim($pattern)],
                    [
                        'level' => $level,
                        'category' => $category,
                        'source' => SafetyKeyword::SOURCE_AI_SEED,
                        'is_active' => true,
                    ],
                );

                $count++;
            }

            $total += $count;
        }

        if ($this->option('dry-run')) {
            $this->info("预览完成，共 {$total} 个关键词（未写入数据库）。");
        } else {
            $this->info("已写入 {$total} 个关键词到 safety_keywords 表。");
        }

        return self::SUCCESS;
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
