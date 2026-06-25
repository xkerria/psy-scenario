<?php

namespace App\Services\Prompt\Concerns;

use App\Models\PromptTestCase;
use App\Models\TrainingRound;
use App\Models\TrainingScenario;
use App\Models\TrainingSession;
use Illuminate\Database\Eloquent\Collection;

trait BuildsFakeTrainingData
{
    private function buildFakeTrainingSession(PromptTestCase $case): TrainingSession
    {
        $input = $case->input;

        $session = new TrainingSession;
        $session->forceFill([
            'concern' => $input['concern'] ?? null,
            'goal' => $input['goal'] ?? null,
            'goal_options' => [
                ['value' => 'make_impact_known', 'label' => '先让对方知道我被影响了', 'description' => '练习用具体事实说明这件事如何影响你。'],
                ['value' => 'change_behavior', 'label' => '希望对方调整具体行为', 'description' => '练习提出清楚、可执行的行为调整请求。'],
                ['value' => 'make_room_rules', 'label' => '一起制定寝室规则', 'description' => '练习和对方协商双方都能执行的共同规则。'],
                ['value' => 'state_boundary', 'label' => '表达我的底线', 'description' => '练习稳定说明不能接受的行为和个人边界。'],
            ],
            'max_rounds' => $input['max_rounds'] ?? 5,
            'completed_rounds' => $input['completed_rounds'] ?? 0,
            'end_reason' => $input['end_reason'] ?? null,
        ]);

        $scenario = new TrainingScenario;
        $scenario->forceFill([
            'title' => $input['scenario_title'] ?? '',
            'situation_prompt' => $input['situation_prompt'] ?? '',
        ]);
        $session->setRelation('scenario', $scenario);

        $previousRounds = new Collection;
        foreach (($input['previous_rounds'] ?? []) as $roundData) {
            if (! is_array($roundData)) {
                continue;
            }
            $prevRound = new TrainingRound;
            $prevRound->forceFill([
                'round_number' => $roundData['round'] ?? 1,
                'status' => TrainingRound::STATUS_COMPLETED,
                'user_message' => $roundData['learner'] ?? '',
                'roleplay_response' => $roundData['roommate'] ?? '',
                'coach_feedback' => $roundData['coach_feedback'] ?? null,
            ]);
            $previousRounds->add($prevRound);
        }
        $session->setRelation('rounds', $previousRounds);

        return $session;
    }

    private function buildFakeTrainingRound(PromptTestCase $case): TrainingRound
    {
        $input = $case->input;

        $round = new TrainingRound;
        $round->forceFill([
            'user_message' => $input['learner_message'] ?? '',
            'round_number' => $input['round_number'] ?? 1,
            'status' => TrainingRound::STATUS_PROCESSING,
        ]);

        return $round;
    }

    private function buildFakeTrainingSessionWithRounds(PromptTestCase $case): TrainingSession
    {
        $session = $this->buildFakeTrainingSession($case);

        $rounds = new Collection;
        $roundsData = (array) ($case->input['rounds'] ?? []);

        foreach ($roundsData as $roundData) {
            if (! is_array($roundData)) {
                continue;
            }
            $round = new TrainingRound;
            $round->forceFill([
                'round_number' => $roundData['round'] ?? 1,
                'status' => TrainingRound::STATUS_COMPLETED,
                'user_message' => $roundData['learner'] ?? '',
                'roleplay_response' => $roundData['roommate'] ?? '',
                'coach_feedback' => $roundData['coach_feedback'] ?? null,
            ]);
            $rounds->add($round);
        }

        $session->setRelation('rounds', $rounds);

        return $session;
    }
}
