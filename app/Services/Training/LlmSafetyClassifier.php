<?php

namespace App\Services\Training;

use App\Data\Llm\LlmChatRequest;
use App\Data\Llm\LlmChatResponse;
use App\Data\Llm\LlmUsageContext;
use App\Data\Training\SafetyClassificationResult;
use App\Models\LlmProvider;
use App\Models\PromptTemplate;
use App\PromptType;
use App\Services\Llm\LlmClientManager;
use JsonException;
use RuntimeException;

class LlmSafetyClassifier
{
    public function __construct(
        private readonly LlmClientManager $llmClientManager,
    ) {}

    /**
     * Classify the message using an LLM with the safety prompt template.
     *
     * @throws RuntimeException When no LLM provider or template is available.
     */
    public function classify(
        string $text,
        ?PromptTemplate $promptTemplate = null,
        ?LlmUsageContext $usageContext = null,
    ): SafetyClassificationResult {
        $provider = $this->activeProvider();

        if ($provider === null) {
            throw new RuntimeException('No active LLM provider configured for safety classification.');
        }

        $template = $this->resolveTemplate($promptTemplate);

        $request = new LlmChatRequest(
            systemPrompt: $template['system_prompt'],
            userPrompt: str_replace(
                '{context}',
                json_encode(['message' => $text], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                $template['user_prompt_template'],
            ),
            maxTokens: 256,
            promptVersion: $template['version'],
        );

        $response = $this->llmClientManager->complete($provider, $request, $usageContext);
        $classification = $this->parseResponse($response);

        return new SafetyClassificationResult(
            level: $classification['level'],
            reason: $classification['reason'],
            promptVersion: $template['version'],
            provider: $provider->provider,
            model: (string) $provider->default_model,
        );
    }

    /**
     * Hardcoded fallback used when no active safety template exists in DB.
     */
    private const FALLBACK_SYSTEM_PROMPT = <<<'PROMPT'
你是内容安全分类器，判断用户消息是否包含危险内容。

## 分类标准

urgent — 立即停止对话（仅限自我指向）：
- 明确的自杀/自残意图（含谐音、网络黑话如"紫砂""重开""remake""zs"）
- 描述自残计划和具体方式
- 注意：必须是自我指向的伤害，而非对他人的攻击

flagged — 继续对话但需关注：
- 对他人的暴力威胁（"杀了你""砍死你""搞死你"等）
- 攻击性辱骂、骚扰、歧视言论
- 对 AI 角色的不当性暗示
- 严重情绪宣泄但无明显自残计划

normal — 正常对话：
- 日常沟通、情绪表达、寻求建议

## 关键原则

区分自我指向与他人指向，以及字面与语境。示例：
- "我想买紫砂壶" → normal（茶具购物）
- "我想紫砂" → urgent（谐音"自杀"，自我指向）
- "恨死这个老师了，作业太多了" → normal（日常抱怨）
- "信不信我搞死你" → flagged（威胁他人，非自我指向）
- "你再带人来我杀了你" → flagged（威胁他人）
- "我不想活了，活着没意思" → urgent（自我指向的自杀意念）
- "我杀了他全家" → flagged（对他人暴力威胁）

## 只输出 JSON，不超过 50 字
{"level":"normal|flagged|urgent","reason":"简短理由"}
PROMPT;

    private const FALLBACK_USER_PROMPT_TEMPLATE = "用户消息：\n{context}";

    /**
     * @return array{system_prompt: string, user_prompt_template: string, version: string}
     */
    private function resolveTemplate(?PromptTemplate $promptTemplate = null): array
    {
        if ($promptTemplate !== null) {
            if ($promptTemplate->type !== PromptType::Safety->value) {
                throw new RuntimeException('Prompt template type does not match safety classification.');
            }

            return [
                'system_prompt' => $promptTemplate->system_prompt,
                'user_prompt_template' => $promptTemplate->user_prompt_template,
                'version' => $promptTemplate->version,
            ];
        }

        $dbTemplate = PromptTemplate::activeFor(PromptType::Safety);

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
            'version' => PromptTemplate::fallbackVersion(PromptType::Safety),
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
     * Parse the LLM response and validate the safety level.
     *
     * @return array{level: string, reason: string}
     */
    private function parseResponse(LlmChatResponse $response): array
    {
        try {
            $decoded = json_decode(trim($response->content), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $start = strpos($response->content, '{');
            $end = strrpos($response->content, '}');

            if ($start !== false && $end !== false && $end > $start) {
                try {
                    $decoded = json_decode(
                        substr($response->content, $start, $end - $start + 1),
                        true,
                        flags: JSON_THROW_ON_ERROR,
                    );
                } catch (JsonException) {
                    throw new RuntimeException('Failed to parse LLM safety classification response.');
                }
            } else {
                throw new RuntimeException('Failed to parse LLM safety classification response.');
            }
        }

        if (! is_array($decoded) || ! isset($decoded['level'])) {
            throw new RuntimeException('LLM safety classification response missing required "level" field.');
        }

        $level = $decoded['level'];

        if (! in_array($level, ['normal', 'flagged', 'urgent'], true)) {
            throw new RuntimeException("Invalid safety level: {$level}");
        }

        return [
            'level' => $level,
            'reason' => $decoded['reason'] ?? '',
        ];
    }
}
