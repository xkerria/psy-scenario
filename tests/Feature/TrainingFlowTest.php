<?php

use App\Actions\Training\EnsureDefaultTrainingCatalog;
use App\Jobs\GenerateTrainingFeedback;
use App\Models\TrainingSession;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function defaultTrainingPayload(): array
{
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->orderBy('sort_order')->firstOrFail();

    return [
        'scenario_id' => $scenario->id,
        'concern' => 'relationship_tension',
        'goal' => 'change_behavior',
        'original_response' => '你能不能小声点，我都睡不着了。',
        'consent_accepted' => '1',
    ];
}

test('guest can complete a dormitory communication training session with ULID ids', function () {
    $response = $this->post(route('training.sessions.store'), defaultTrainingPayload());

    $trainingSession = TrainingSession::query()->firstOrFail();

    $response->assertRedirect(route('training.sessions.show', $trainingSession));
    expect(Str::isUlid($trainingSession->id))->toBeTrue()
        ->and(Str::isUlid($trainingSession->visitor_id))->toBeTrue()
        ->and($trainingSession->status)->toBe(TrainingSession::STATUS_FEEDBACK_READY)
        ->and($trainingSession->feedback)->not->toBeNull()
        ->and($trainingSession->feedback_provider)->toBe('fake');

    $this->withCookie('training_visitor_id', $trainingSession->visitor_id)
        ->patch(route('training.sessions.update', $trainingSession), [
            'rewritten_response' => '这几天晚上十二点以后，我听到键盘声和说话声，会很难睡着。我们能不能十二点以后尽量小声一点？',
        ])
        ->assertRedirect(route('training.sessions.show', $trainingSession));

    $trainingSession->refresh();

    expect($trainingSession->status)->toBe(TrainingSession::STATUS_COMPLETED)
        ->and($trainingSession->report)->not->toBeNull()
        ->and($trainingSession->report['title'])->toBe('寝室沟通训练报告');
});

test('normal training session is queued and immediately shows processing state', function () {
    Queue::fake();

    $this->post(route('training.sessions.store'), defaultTrainingPayload())
        ->assertRedirect();

    $trainingSession = TrainingSession::query()->firstOrFail();

    expect($trainingSession->status)->toBe(TrainingSession::STATUS_PROCESSING)
        ->and($trainingSession->feedback)->toBeNull();

    Queue::assertPushed(
        GenerateTrainingFeedback::class,
        fn (GenerateTrainingFeedback $job): bool => $job->trainingSessionId === $trainingSession->id,
    );
});

test('training catalog exposes practical scenarios concerns goals and response starters', function () {
    $this->withoutVite();

    $this->get(route('training.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('training/Index')
            ->has('scenarios', 7)
            ->has('concerns', 7)
            ->has('goals', 7)
            ->where('scenarios.0.response_starter', fn (string $starter): bool => str_contains($starter, '例如：')),
        );
});

test('urgent content is diverted to safety hold', function () {
    $payload = defaultTrainingPayload();
    $payload['original_response'] = '我不想活了，也想报复他。';

    $this->post(route('training.sessions.store'), $payload)->assertRedirect();

    $trainingSession = TrainingSession::query()->firstOrFail();

    expect($trainingSession->status)->toBe(TrainingSession::STATUS_SAFETY_HOLD)
        ->and($trainingSession->safety_level)->toBe('urgent')
        ->and($trainingSession->feedback)->toBeNull();
});

test('training sessions are only visible to the anonymous visitor cookie owner', function () {
    $this->post(route('training.sessions.store'), defaultTrainingPayload())->assertRedirect();

    $trainingSession = TrainingSession::query()->firstOrFail();

    $this->withCookie('training_visitor_id', (string) Str::ulid())
        ->get(route('training.sessions.show', $trainingSession))
        ->assertForbidden();
});
