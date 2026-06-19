<?php

use App\Models\TrainingSession;
use App\Services\Training\FakeTrainingFeedbackGenerator;
use App\Services\Training\TrainingSafetyClassifier;

test('fake feedback rewards specific communication requests', function () {
    $trainingSession = new TrainingSession([
        'original_response' => '这几天晚上十二点以后，我听到键盘声，会睡不着。我们能不能十二点以后小声一点？',
    ]);

    $result = (new FakeTrainingFeedbackGenerator(new TrainingSafetyClassifier))->generate($trainingSession);
    $feedback = $result->feedback;

    expect($feedback['safety_level'])->toBe('normal')
        ->and($feedback['dimensions']['fact_description'])->toBe(3)
        ->and($feedback['dimensions']['specific_request'])->toBe(2)
        ->and($feedback['rewrite_hint'])->toContain('事实 + 感受 + 具体请求')
        ->and($result->provider)->toBe('fake');
});

test('fake feedback flags urgent content', function () {
    $trainingSession = new TrainingSession([
        'original_response' => '我不想活了。',
    ]);

    $feedback = (new FakeTrainingFeedbackGenerator(new TrainingSafetyClassifier))
        ->generate($trainingSession)
        ->feedback;

    expect($feedback['safety_level'])->toBe('urgent')
        ->and($feedback['dimensions']['fact_description'])->toBe(0);
});
