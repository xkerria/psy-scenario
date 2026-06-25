<?php

namespace App\Http\Controllers\Training;

use App\Actions\Analytics\RecordProductEvent;
use App\Actions\Training\RecoverStaleTrainingSession;
use App\Http\Controllers\Controller;
use App\Http\Requests\Training\StoreTrainingSessionRequest;
use App\Models\SafetyReview;
use App\Models\TrainingRound;
use App\Models\TrainingScenario;
use App\Models\TrainingSession;
use App\Models\TrainingSetting;
use App\Services\EmergencyContactService;
use App\Services\RegionConfigService;
use App\Services\Training\TrainingUsageGuard;
use App\Services\Training\TrainingUsageSummary;
use App\Support\Training\DormitoryTrainingContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class TrainingSessionController extends Controller
{
    private const VISITOR_COOKIE = 'training_visitor_id';

    public function index(
        Request $request,
        TrainingUsageSummary $trainingUsageSummary,
    ): Response {
        Gate::authorize('viewAny', TrainingSession::class);

        $sessions = TrainingSession::query()
            ->whereBelongsTo($request->user())
            ->with(['topic:id,title', 'scenario:id,title'])
            ->latest()
            ->paginate(12)
            ->through(fn (TrainingSession $trainingSession): array => [
                'id' => $trainingSession->id,
                'status' => $trainingSession->status,
                'topic' => $trainingSession->topic->title,
                'scenario' => $trainingSession->scenario->title,
                'completed_rounds' => $trainingSession->completed_rounds,
                'max_rounds' => $trainingSession->max_rounds,
                'created_at' => $trainingSession->created_at?->toISOString(),
                'updated_at' => $trainingSession->updated_at?->toISOString(),
            ]);

        return Inertia::render('training/Sessions', [
            'sessions' => $sessions,
            'usage' => $trainingUsageSummary->forUser($request->user()),
        ]);
    }

    public function store(
        StoreTrainingSessionRequest $request,
        TrainingUsageGuard $trainingUsageGuard,
        RecordProductEvent $recordProductEvent,
    ): RedirectResponse {
        $trainingUsageGuard->ensureCanCreateSession($request->user(), $request->ip());

        $scenario = TrainingScenario::query()
            ->with('topic')
            ->whereKey($request->validated('scenario_id'))
            ->firstOrFail();

        $visitorId = $this->visitorId($request);
        $deleteToken = Str::random(48);
        $setting = TrainingSetting::current();

        $trainingSession = TrainingSession::query()->create([
            'user_id' => $request->user()->id,
            'visitor_id' => $visitorId,
            'training_topic_id' => $scenario->training_topic_id,
            'training_scenario_id' => $scenario->id,
            'delete_token_hash' => hash('sha256', $deleteToken),
            'status' => TrainingSession::STATUS_SELECTING_CONCERN,
            'safety_level' => 'normal',
            'max_rounds' => $setting->max_rounds,
            'expires_at' => now()->addDays(30),
        ]);

        Cookie::queue(self::VISITOR_COOKIE, $visitorId, 60 * 24 * 30);

        $recordProductEvent(
            event: 'training.session_created',
            user: $request->user(),
            metadata: [
                'training_session_id' => $trainingSession->id,
                'scenario_id' => $scenario->id,
            ],
            request: $request,
            visitorId: $visitorId,
        );

        return redirect()
            ->route('training.sessions.show', $trainingSession)
            ->with('deleteToken', $deleteToken);
    }

    public function show(
        Request $request,
        TrainingSession $trainingSession,
        RecoverStaleTrainingSession $recoverStaleTrainingSession,
        EmergencyContactService $emergencyContactService,
        RegionConfigService $regionConfigService,
    ): Response {
        Gate::authorize('view', $trainingSession);

        $trainingSession = $recoverStaleTrainingSession($trainingSession);
        $trainingSession->load(['topic', 'scenario', 'rounds']);

        $props = [
            'trainingSession' => $this->serializeTrainingSession($trainingSession),
            'concerns' => DormitoryTrainingContent::concerns(),
        ];

        if ($trainingSession->status === TrainingSession::STATUS_SAFETY_HOLD) {
            $region = $regionConfigService->detectRegion($request);
            $props['emergency_contacts'] = $emergencyContactService->getByRegion($region);

            $safetyReview = SafetyReview::query()
                ->where('training_session_id', $trainingSession->id)
                ->first();

            if ($safetyReview !== null) {
                $props['appeal'] = [
                    'appealed' => $safetyReview->isAppealed(),
                    'appeal_reason' => $safetyReview->appeal_reason,
                    'status' => $safetyReview->status,
                    'resolution' => $safetyReview->resolution,
                ];
            }
        }

        return Inertia::render('training/Show', $props);
    }

    private function visitorId(Request $request): string
    {
        $visitorId = $request->cookie(self::VISITOR_COOKIE);

        if (is_string($visitorId) && Str::isUlid($visitorId)) {
            return $visitorId;
        }

        return (string) Str::ulid();
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeTrainingSession(TrainingSession $trainingSession): array
    {
        $goalOption = collect($trainingSession->goal_options)->firstWhere('value', $trainingSession->goal);

        return [
            'id' => $trainingSession->id,
            'status' => $trainingSession->status,
            'safety_level' => $trainingSession->safety_level,
            'topic' => [
                'title' => $trainingSession->topic->title,
                'version' => $trainingSession->topic->version,
            ],
            'scenario' => [
                'title' => $trainingSession->scenario->title,
                'description' => $trainingSession->scenario->description,
                'situation_prompt' => $trainingSession->scenario->situation_prompt,
            ],
            'concern' => $trainingSession->concern,
            'concern_label' => DormitoryTrainingContent::concerns()[$trainingSession->concern] ?? $trainingSession->concern,
            'goal' => $trainingSession->goal,
            'goal_label' => is_array($goalOption) ? $goalOption['label'] : $trainingSession->goal,
            'goal_options' => $trainingSession->goal_options ?? [],
            'opening_message' => $trainingSession->opening_message,
            'max_rounds' => $trainingSession->max_rounds,
            'completed_rounds' => $trainingSession->completed_rounds,
            'end_reason' => $trainingSession->end_reason,
            'rounds' => $trainingSession->rounds->map(fn (TrainingRound $round): array => [
                'id' => $round->id,
                'round_number' => $round->round_number,
                'status' => $round->status,
                'user_message' => $round->user_message,
                'roleplay_response' => $round->roleplay_response,
                'coach_feedback' => $round->coach_feedback,
                'error' => $round->error,
                'generated_at' => $round->generated_at?->toISOString(),
            ])->values(),
            'report' => $trainingSession->report,
            'feedback_provider' => $trainingSession->feedback_provider,
            'feedback_model' => $trainingSession->feedback_model,
            'prompt_version' => $trainingSession->prompt_version,
            'feedback_error' => $trainingSession->feedback_error,
            'can_retry' => $trainingSession->status === TrainingSession::STATUS_FAILED
                && (
                    ($trainingSession->concern !== null && $trainingSession->goal_options === null)
                    || ($trainingSession->end_reason !== null && $trainingSession->report === null)
                ),
            'report_started_at' => $trainingSession->report_started_at?->toISOString(),
            'report_generated_at' => $trainingSession->report_generated_at?->toISOString(),
        ];
    }
}
