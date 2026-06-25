<?php

namespace App\Services\Training;

use App\Data\Llm\LlmChatRequest;
use App\Models\TrainingSession;
use App\Support\Training\DormitoryTrainingContent;
use JsonException;

class TrainingFeedbackPromptBuilder
{
    public const VERSION = 'dorm-feedback-v2';

    /**
     * @throws JsonException
     */
    public function build(TrainingSession $trainingSession): LlmChatRequest
    {
        $trainingSession->loadMissing(['topic', 'scenario']);

        $context = json_encode([
            'training_topic' => $trainingSession->topic->title,
            'scenario_title' => $trainingSession->scenario->title,
            'scenario_description' => $trainingSession->scenario->situation_prompt,
            'learner_concern' => DormitoryTrainingContent::concerns()[$trainingSession->concern] ?? $trainingSession->concern,
            'communication_goal' => DormitoryTrainingContent::goals()[$trainingSession->goal] ?? $trainingSession->goal,
            'learner_response' => $trainingSession->original_response,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        return new LlmChatRequest(
            systemPrompt: <<<'PROMPT'
你是一名面向中国高校学生的沟通技能训练教练。你的任务是评估一句寝室冲突沟通表达，帮助学习者形成清楚、尊重、可执行的表达。

评估原则：
1. 只做沟通技能训练，不进行心理诊断，不判断人格，不替代心理咨询。
2. 聚焦“可观察事实、个人感受或影响、具体请求、稳定语气、清楚边界”。
3. 不鼓励报复、羞辱、威胁、操控或激化冲突。
4. 建议必须贴合给定情境、心理卡点和沟通目标，避免空泛说教。
5. 使用简洁、自然、适合大学生日常交流的中文，每段尽量不超过两句话。
6. 不复述或扩散输入中可能存在的身份信息。

只输出一个合法 JSON 对象，不要输出 Markdown、代码围栏或额外解释。JSON 必须严格包含：
{
  "strength": "指出一个真实优点",
  "improvement": "指出最值得优先改进的一点及原因",
  "rewrite_hint": "给出可直接操作的改写方法",
  "suggested_response": "一段自然、可直接参考但不强迫照抄的示范表达",
  "next_step": "如果对方没有立即配合，下一步可以怎么沟通",
  "dimensions": {
    "fact_description": 0到3的整数,
    "emotion_expression": 0到3的整数,
    "specific_request": 0到3的整数,
    "tone_stability": 0到3的整数,
    "boundary_expression": 0到3的整数
  }
}
PROMPT,
            userPrompt: "请根据以下训练上下文生成反馈：\n".$context,
            maxTokens: (int) config('llm.max_tokens'),
        );
    }
}
