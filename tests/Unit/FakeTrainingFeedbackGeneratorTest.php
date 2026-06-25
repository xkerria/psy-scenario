<?php

use App\Models\TrainingSession;
use App\Services\Training\FakeTrainingFeedbackGenerator;

test('fake feedback rewards specific communication requests', function () {
    $trainingSession = new TrainingSession([
        'original_response' => '这几天晚上十二点以后，我听到键盘声，会睡不着。我们能不能十二点以后小声一点？',
    ]);

    $result = (new FakeTrainingFeedbackGenerator)->generate($trainingSession);
    $feedback = $result->feedback;

    expect($feedback['safety_level'])->toBe('normal')
        ->and($feedback['dimensions']['fact_description'])->toBe(3)
        ->and($feedback['dimensions']['specific_request'])->toBe(2)
        ->and($feedback['rewrite_hint'])->toContain('事实 + 感受 + 具体请求')
        ->and($result->provider)->toBe('fake');
});

test('fake feedback handles aggressive tone', function () {
    $trainingSession = new TrainingSession([
        'original_response' => '你烦死了，能不能闭嘴',
    ]);

    $feedback = (new FakeTrainingFeedbackGenerator)
        ->generate($trainingSession)
        ->feedback;

    // Aggressive tone → tone_stability = 0, but safety_level is always 'normal'
    // (safety classification is handled upstream in TrainingRoundController)
    expect($feedback['safety_level'])->toBe('normal')
        ->and($feedback['dimensions']['tone_stability'])->toBe(0);
});
