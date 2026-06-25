<?php

namespace App\Actions\Training;

use App\Models\TrainingScenario;
use App\Models\TrainingTopic;
use App\Support\Training\DormitoryTrainingContent;

class EnsureDefaultTrainingCatalog
{
    public function __invoke(): TrainingTopic
    {
        TrainingTopic::query()
            ->where('slug', DormitoryTrainingContent::topicSlug())
            ->where('version', '!=', DormitoryTrainingContent::topicVersion())
            ->update(['is_active' => false]);

        $topic = TrainingTopic::query()->updateOrCreate(
            [
                'slug' => DormitoryTrainingContent::topicSlug(),
                'version' => DormitoryTrainingContent::topicVersion(),
            ],
            [
                'title' => '寝室同学相处与沟通训练',
                'description' => '通过具体寝室冲突情境，练习事实描述、情绪表达、具体请求和边界表达。',
                'is_active' => true,
            ],
        );

        foreach (DormitoryTrainingContent::scenarios() as $index => $scenario) {
            TrainingScenario::query()->updateOrCreate(
                [
                    'training_topic_id' => $topic->id,
                    'slug' => $scenario['slug'],
                ],
                [
                    'title' => $scenario['title'],
                    'description' => $scenario['description'],
                    'situation_prompt' => $scenario['situation_prompt'],
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ],
            );
        }

        return $topic->load(['scenarios' => fn ($query) => $query->orderBy('sort_order')]);
    }
}
