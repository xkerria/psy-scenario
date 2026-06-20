<?php

namespace App\Services\Training;

use App\Data\Training\TrainingGoalsResult;
use App\Data\Training\TrainingReportResult;
use App\Data\Training\TrainingRoundResult;
use App\Models\PromptTemplate;
use App\Models\TrainingRound;
use App\Models\TrainingSession;
use App\Support\Training\DormitoryTrainingContent;

class FakeTrainingConversationGenerator
{
    public function goals(
        TrainingSession $trainingSession,
        ?string $promptVersion = null,
    ): TrainingGoalsResult {
        $goals = [];

        foreach (array_slice(DormitoryTrainingContent::goals(), 0, 4, true) as $value => $label) {
            $goals[] = [
                'value' => $value,
                'label' => $label,
                'description' => $this->goalDescription($value),
            ];
        }

        return new TrainingGoalsResult(
            $goals,
            'fake',
            'fake-v2',
            $promptVersion ?? PromptTemplate::activeVersion(PromptTemplate::TYPE_GOALS),
        );
    }

    public function round(
        TrainingSession $trainingSession,
        TrainingRound $round,
        ?string $promptVersion = null,
    ): TrainingRoundResult {
        $message = $round->user_message;
        $hasRequest = str_contains($message, '能不能') || str_contains($message, '希望') || str_contains($message, '可以');
        $hasImpact = str_contains($message, '我') && (
            str_contains($message, '影响')
            || str_contains($message, '难')
            || str_contains($message, '不舒服')
            || str_contains($message, '需要')
        );
        $stableTone = ! str_contains($message, '滚') && ! str_contains($message, '闭嘴') && ! str_contains($message, '有病');

        $dimensions = [
            'fact_description' => mb_strlen($message) >= 15 ? 2 : 1,
            'emotion_expression' => $hasImpact ? 2 : 1,
            'specific_request' => $hasRequest ? 2 : 0,
            'tone_stability' => $stableTone ? 2 : 0,
            'boundary_expression' => str_contains($message, '需要') || str_contains($message, '不能') ? 2 : 1,
        ];

        $score = (int) round(array_sum($dimensions) / 15 * 10);

        return new TrainingRoundResult(
            roleplayResponse: $round->round_number >= $trainingSession->max_rounds
                ? '好，我明白你的意思了。我们先按你说的试一试，之后有问题再一起调整。'
                : '我之前没有意识到影响这么大。你希望我们具体怎么约定？',
            coachFeedback: [
                'score' => $score,
                'strength' => $hasRequest ? '你已经提出了调整方向。' : '你愿意直接说明问题，这是沟通的起点。',
                'improvement' => $hasImpact ? '可以让请求再具体一些。' : '补充这件事对你的具体影响，会更容易被理解。',
                'next_hint' => $round->round_number >= $trainingSession->max_rounds
                    ? '训练已到最后一轮，记住保留事实、影响和具体请求。'
                    : '下一轮尝试给出明确的时间、行为或共同约定。',
                'dimensions' => $dimensions,
            ],
            provider: 'fake',
            model: 'fake-v2',
            promptVersion: $promptVersion ?? PromptTemplate::activeVersion(PromptTemplate::TYPE_ROUND),
        );
    }

    public function report(
        TrainingSession $trainingSession,
        ?string $promptVersion = null,
    ): TrainingReportResult {
        $rounds = $trainingSession->rounds
            ->where('status', TrainingRound::STATUS_COMPLETED)
            ->values();
        $scores = $rounds->map(function (TrainingRound $round): int {
            $feedback = $round->coach_feedback ?? [];

            return (int) ($feedback['score'] ?? 0);
        });
        $dimensionKeys = [
            'fact_description',
            'emotion_expression',
            'specific_request',
            'tone_stability',
            'boundary_expression',
        ];
        $dimensionAverages = [];

        foreach ($dimensionKeys as $key) {
            $dimensionAverages[$key] = round($rounds->average(function (TrainingRound $round) use ($key): int {
                $feedback = $round->coach_feedback ?? [];
                $dimensions = is_array($feedback['dimensions'] ?? null) ? $feedback['dimensions'] : [];

                return (int) ($dimensions[$key] ?? 0);
            }) ?? 0, 1);
        }

        return new TrainingReportResult(
            report: [
                'summary' => sprintf(
                    '你围绕“%s”完成了 %d 轮沟通练习。',
                    $this->goalLabel($trainingSession),
                    $trainingSession->completed_rounds,
                ),
                'strengths' => ['愿意直接面对冲突情境', '能够根据反馈继续调整表达'],
                'improvements' => ['继续增加可观察的事实', '把请求落实到具体时间和行为'],
                'score_progress' => [
                    'first' => $scores->first() ?? 0,
                    'last' => $scores->last() ?? 0,
                    'average' => round($scores->average() ?? 0, 1),
                ],
                'dimension_averages' => $dimensionAverages,
                'key_moment' => $rounds->isEmpty()
                    ? '本次在正式对话前结束，暂时没有足够的轮次进行复盘。'
                    : '回看评分最低的一轮，尝试同时补充事实、影响和具体请求。',
                'practice_suggestion' => '下次选择相似情境，重点练习用一句话说清事实、影响和可执行请求。',
            ],
            provider: 'fake',
            model: 'fake-v2',
            promptVersion: $promptVersion ?? PromptTemplate::activeVersion(PromptTemplate::TYPE_REPORT),
        );
    }

    private function goalDescription(string $value): string
    {
        return match ($value) {
            'make_impact_known' => '练习用具体事实说明这件事如何影响你。',
            'change_behavior' => '练习提出清楚、可执行的行为调整请求。',
            'make_room_rules' => '练习和对方协商双方都能执行的共同规则。',
            'state_boundary' => '练习稳定说明不能接受的行为和个人边界。',
            default => '围绕这个方向完成多轮沟通练习。',
        };
    }

    private function goalLabel(TrainingSession $trainingSession): string
    {
        $option = collect($trainingSession->goal_options)->firstWhere('value', $trainingSession->goal);

        return is_array($option) ? $option['label'] : (string) $trainingSession->goal;
    }
}
