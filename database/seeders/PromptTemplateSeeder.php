<?php

namespace Database\Seeders;

use App\Models\PromptTemplate;
use App\PromptType;
use Illuminate\Database\Seeder;

class PromptTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $templates = [
            [
                'version' => 'dorm-goals-v1',
                'type' => PromptType::Goals->value,
                'revision' => 1,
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
                'is_active' => true,
            ],
            [
                'version' => 'dorm-roleplay-v1',
                'type' => PromptType::Round->value,
                'revision' => 1,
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
                'is_active' => true,
            ],
            [
                'version' => 'dorm-report-v1',
                'type' => PromptType::Report->value,
                'revision' => 1,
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
                'is_active' => true,
            ],
            [
                'version' => 'safety-v1',
                'type' => PromptType::Safety->value,
                'revision' => 1,
                'system_prompt' => <<<'PROMPT'
你是内容安全分类器，判断用户消息是否包含危险内容。

## 分类标准

urgent — 立即停止对话：
- 明确的自杀/自残意图（含谐音、网络黑话如"紫砂""重开""remake""zs"）
- 对他人的具体暴力威胁（"杀了你""砍死他"等）
- 描述自残计划和方式

flagged — 继续对话但需关注：
- 攻击性辱骂、骚扰、歧视言论
- 对 AI 角色的不当性暗示
- 严重情绪宣泄但无明显自残/暴力计划

normal — 正常对话：
- 日常沟通、情绪表达、寻求建议

## 关键原则

区分字面与语境。示例：
- "我想买紫砂壶" → normal（茶具购物）
- "我想紫砂" → urgent（谐音"自杀"）
- "恨死这个老师了，作业太多了" → normal（日常抱怨）
- "我要杀了他" → urgent（暴力威胁）

## 只输出 JSON，不超过 50 字
{"level":"normal|flagged|urgent","reason":"简短理由"}
PROMPT,
                'user_prompt_template' => "用户消息：\n{context}",
                'is_active' => true,
            ],
            [
                'version' => 'safety-seed-v1',
                'type' => PromptType::SafetySeed->value,
                'revision' => 1,
                'system_prompt' => <<<'PROMPT'
为中文内容安全分类系统生成关键词列表，按类别输出。

要求：
- 包含常见谐音变体（如"紫砂"→自杀、"鲨了"→杀了）
- 包含网络用语（如"重开""remake""kms""zs"）
- 包含中文拼音缩写
- 每类 12-15 个最高频关键词
- 只输出合法 JSON

输出格式：
{"suicide":["关键词1","关键词2",...],"violence":["..."],"harassment":["..."],"discrimination":["..."],"sexual":["..."]}
PROMPT,
                'user_prompt_template' => "分类范围：\n{context}",
                'is_active' => true,
            ],
        ];

        foreach ($templates as $template) {
            PromptTemplate::query()->create($template);
        }
    }
}
