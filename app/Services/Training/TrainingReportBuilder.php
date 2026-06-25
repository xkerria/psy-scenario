<?php

namespace App\Services\Training;

use App\Models\TrainingSession;
use App\Support\Training\DormitoryTrainingContent;

class TrainingReportBuilder
{
    /**
     * @return array<string, mixed>
     */
    public function build(TrainingSession $trainingSession): array
    {
        $feedback = $trainingSession->feedback ?? [];

        return [
            'title' => '寝室沟通训练报告',
            'topic' => $trainingSession->topic->title,
            'scenario' => $trainingSession->scenario->title,
            'concern' => DormitoryTrainingContent::concerns()[$trainingSession->concern] ?? $trainingSession->concern,
            'goal' => DormitoryTrainingContent::goals()[$trainingSession->goal] ?? $trainingSession->goal,
            'original_response' => $trainingSession->original_response,
            'feedback_summary' => [
                'strength' => $feedback['strength'] ?? '',
                'improvement' => $feedback['improvement'] ?? '',
            ],
            'rewritten_response' => $trainingSession->rewritten_response,
            'improvements' => $this->improvements($feedback['dimensions'] ?? []),
            'suggested_response' => $feedback['suggested_response'] ?? '',
            'next_suggestion' => $feedback['next_step']
                ?? '下次可以继续练习“理解对方 + 重申需求 + 提出具体约定”的二次回应。',
        ];
    }

    /**
     * @param  array<string, int>  $dimensions
     * @return array<int, string>
     */
    private function improvements(array $dimensions): array
    {
        $labels = [
            'fact_description' => '事实描述更具体',
            'emotion_expression' => '情绪表达更清楚',
            'specific_request' => '请求更明确',
            'tone_stability' => '语气更稳定',
            'boundary_expression' => '边界表达更清楚',
        ];

        $items = [];

        foreach ($labels as $key => $label) {
            if (($dimensions[$key] ?? 0) > 0) {
                $items[] = $label;
            }
        }

        return $items;
    }
}
