<?php

namespace App\Services\Training;

use App\Data\Llm\LlmChatRequest;
use App\Models\PromptTemplate;
use App\Models\TrainingRound;
use App\Models\TrainingSession;
use App\PromptType;
use App\Support\Training\DormitoryTrainingContent;
use JsonException;

class TrainingConversationPromptBuilder
{
    /**
     * Hardcoded fallbacks used when no active template exists in DB.
     */
    private const FALLBACKS = [
        PromptType::Goals->value => [
            'system_prompt' => <<<'PROMPT'
你是一名中国高校寝室沟通训练教练。请根据具体冲突情境和学习者的心理卡点，设计 4 个可供选择的沟通训练目标。

要求：
1. 每个目标必须具体、可训练、能在一次角色扮演中观察。
2. 目标之间应有明显区别，例如说明影响、提出请求、协商规则、表达边界或修复关系。
3. 不进行心理诊断，不使用羞辱、威胁或操控策略。
4. 使用自然、简洁的中文。

只输出合法 JSON，不要输出 Markdown：
{
  "goals": [
    {
      "value": "goal_1",
      "label": "不超过20字的目标名称",
      "description": "不超过60字的训练说明"
    }
  ]
}
PROMPT,
            'user_prompt_template' => "训练上下文：\n{context}",
        ],
        PromptType::Round->value => [
            'system_prompt' => <<<'PROMPT'
你同时承担两个明确区分的角色：
1. "室友角色"：根据寝室冲突情境自然回应学习者。回应应真实但不过度敌意，并推动沟通继续。
2. "沟通教练"：只评价学习者本轮表达，给出简短、可执行的反馈。

评分维度为事实描述、影响或感受表达、具体请求、语气稳定、边界表达，每项 0 到 3 分。总分为 0 到 10 的整数。

规则：
- 不替学习者完成所有表达，重点给出下一轮方向。
- 不进行心理诊断。
- 不鼓励报复、羞辱、威胁、操控或冲突升级。
- 如果这是最后一轮，室友回应应自然收尾，不再提出需要学习者继续回答的新问题。
- 使用适合中国大学生日常交流的简洁中文。

只输出合法 JSON，不要输出 Markdown：
{
  "roleplay_response": "室友的回应",
  "coach_feedback": {
    "score": 0,
    "strength": "本轮做得好的一点",
    "improvement": "最优先改进的一点",
    "next_hint": "下一轮可以怎样表达；最后一轮则给出收尾建议",
    "dimensions": {
      "fact_description": 0,
      "emotion_expression": 0,
      "specific_request": 0,
      "tone_stability": 0,
      "boundary_expression": 0
    }
  }
}
PROMPT,
            'user_prompt_template' => "完整训练上下文：\n{context}",
        ],
        PromptType::Report->value => [
            'system_prompt' => <<<'PROMPT'
你是一名沟通训练教练。请根据完整的多轮角色扮演记录生成本次训练报告。

要求：
1. 总结学习者围绕训练目标的实际表现，不进行心理诊断。
2. 指出具体进步、仍需练习的能力和一条关键对话复盘。
3. 给出下一次可执行的练习建议。
4. 如果只有少量轮次，应明确报告依据有限，不夸大结论。
5. 使用简洁、支持性但不过度表扬的中文。

只输出合法 JSON，不要输出 Markdown：
{
  "summary": "本次训练总结",
  "strengths": ["优势1", "优势2"],
  "improvements": ["改进点1", "改进点2"],
  "score_progress": {
    "first": 0,
    "last": 0,
    "average": 0
  },
  "dimension_averages": {
    "fact_description": 0,
    "emotion_expression": 0,
    "specific_request": 0,
    "tone_stability": 0,
    "boundary_expression": 0
  },
  "key_moment": "关键对话复盘",
  "practice_suggestion": "下一次训练建议"
}
PROMPT,
            'user_prompt_template' => "训练记录：\n{context}",
        ],
    ];

    /**
     * @throws JsonException
     */
    public function goals(
        TrainingSession $trainingSession,
        ?PromptTemplate $promptTemplate = null,
    ): LlmChatRequest {
        $trainingSession->loadMissing(['scenario']);

        $template = $this->resolveTemplate(PromptType::Goals, $promptTemplate);

        $context = $this->encode([
            'scenario' => $trainingSession->scenario->title,
            'situation' => $trainingSession->scenario->situation_prompt,
            'concern' => $this->concernLabel($trainingSession),
        ]);

        return new LlmChatRequest(
            systemPrompt: $template['system_prompt'],
            userPrompt: str_replace('{context}', $context, $template['user_prompt_template']),
            maxTokens: (int) config('llm.max_tokens'),
            promptVersion: $template['version'],
        );
    }

    /**
     * @throws JsonException
     */
    public function round(
        TrainingSession $trainingSession,
        TrainingRound $round,
        ?PromptTemplate $promptTemplate = null,
    ): LlmChatRequest {
        $trainingSession->loadMissing(['scenario', 'rounds']);

        $template = $this->resolveTemplate(PromptType::Round, $promptTemplate);

        $history = $trainingSession->rounds
            ->where('status', TrainingRound::STATUS_COMPLETED)
            ->map(fn (TrainingRound $completedRound): array => [
                'round' => $completedRound->round_number,
                'learner' => $completedRound->user_message,
                'roommate' => $completedRound->roleplay_response,
                'coach_feedback' => $completedRound->coach_feedback,
            ])
            ->values()
            ->all();

        $context = $this->encode([
            'scenario' => $trainingSession->scenario->title,
            'situation' => $trainingSession->scenario->situation_prompt,
            'concern' => $this->concernLabel($trainingSession),
            'goal' => $this->goalLabel($trainingSession),
            'round' => $round->round_number,
            'max_rounds' => $trainingSession->max_rounds,
            'is_final_round' => $round->round_number >= $trainingSession->max_rounds,
            'previous_rounds' => $history,
            'learner_message' => $round->user_message,
        ]);

        return new LlmChatRequest(
            systemPrompt: $template['system_prompt'],
            userPrompt: str_replace('{context}', $context, $template['user_prompt_template']),
            maxTokens: (int) config('llm.max_tokens'),
            promptVersion: $template['version'],
        );
    }

    /**
     * @throws JsonException
     */
    public function report(
        TrainingSession $trainingSession,
        ?PromptTemplate $promptTemplate = null,
    ): LlmChatRequest {
        $trainingSession->loadMissing(['scenario', 'rounds']);

        $template = $this->resolveTemplate(PromptType::Report, $promptTemplate);

        $context = $this->encode([
            'scenario' => $trainingSession->scenario->title,
            'situation' => $trainingSession->scenario->situation_prompt,
            'concern' => $this->concernLabel($trainingSession),
            'goal' => $this->goalLabel($trainingSession),
            'end_reason' => $trainingSession->end_reason,
            'completed_rounds' => $trainingSession->completed_rounds,
            'rounds' => $trainingSession->rounds
                ->where('status', TrainingRound::STATUS_COMPLETED)
                ->map(fn (TrainingRound $round): array => [
                    'round' => $round->round_number,
                    'learner' => $round->user_message,
                    'roommate' => $round->roleplay_response,
                    'coach_feedback' => $round->coach_feedback,
                ])
                ->values()
                ->all(),
        ]);

        return new LlmChatRequest(
            systemPrompt: $template['system_prompt'],
            userPrompt: str_replace('{context}', $context, $template['user_prompt_template']),
            maxTokens: (int) config('llm.max_tokens'),
            promptVersion: $template['version'],
        );
    }

    /**
     * Resolve the template for a given type — DB first, hardcoded fallback second.
     *
     * @return array{system_prompt: string, user_prompt_template: string, version: string}
     */
    private function resolveTemplate(PromptType $type, ?PromptTemplate $promptTemplate = null): array
    {
        if ($promptTemplate !== null) {
            if ($promptTemplate->type !== $type->value) {
                throw new \InvalidArgumentException('Prompt template type does not match the requested operation.');
            }

            return [
                'system_prompt' => $promptTemplate->system_prompt,
                'user_prompt_template' => $promptTemplate->user_prompt_template,
                'version' => $promptTemplate->version,
            ];
        }

        $dbTemplate = PromptTemplate::activeFor($type);

        if ($dbTemplate !== null) {
            return [
                'system_prompt' => $dbTemplate->system_prompt,
                'user_prompt_template' => $dbTemplate->user_prompt_template,
                'version' => $dbTemplate->version,
            ];
        }

        $fallback = match ($type) {
            PromptType::Goals => self::FALLBACKS[PromptType::Goals->value],
            PromptType::Round => self::FALLBACKS[PromptType::Round->value],
            PromptType::Report => self::FALLBACKS[PromptType::Report->value],
            PromptType::Safety, PromptType::SafetySeed => throw new \InvalidArgumentException(
                "Prompt type [{$type->value}] is not a conversation prompt.",
            ),
        };

        return [
            'system_prompt' => $fallback['system_prompt'],
            'user_prompt_template' => $fallback['user_prompt_template'],
            'version' => PromptTemplate::fallbackVersion($type),
        ];
    }

    /**
     * @param  array<string, mixed>  $value
     *
     * @throws JsonException
     */
    private function encode(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    private function concernLabel(TrainingSession $trainingSession): string
    {
        return DormitoryTrainingContent::concerns()[$trainingSession->concern] ?? (string) $trainingSession->concern;
    }

    private function goalLabel(TrainingSession $trainingSession): string
    {
        $option = collect($trainingSession->goal_options)->firstWhere('value', $trainingSession->goal);

        return is_array($option) ? $option['label'] : (string) $trainingSession->goal;
    }
}
