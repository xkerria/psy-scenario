<?php

namespace App\Services\Training;

use App\Data\Llm\LlmUsageContext;
use App\Data\Training\TrainingGoalsResult;
use App\Data\Training\TrainingReportResult;
use App\Data\Training\TrainingRoundResult;
use App\Exceptions\LlmRequestFailedException;
use App\Models\LlmCall;
use App\Models\LlmProvider;
use App\Models\PromptTemplate;
use App\Models\TrainingRound;
use App\Models\TrainingSession;
use App\Services\Llm\LlmClientManager;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use JsonException;
use Throwable;
use UnexpectedValueException;

class LlmTrainingConversationGenerator
{
    public function __construct(
        private readonly LlmClientManager $llmClientManager,
        private readonly TrainingConversationPromptBuilder $promptBuilder,
        private readonly FakeTrainingConversationGenerator $fallbackGenerator,
    ) {}

    public function goals(
        TrainingSession $trainingSession,
        ?PromptTemplate $promptTemplate = null,
        ?LlmUsageContext $usageContext = null,
    ): TrainingGoalsResult {
        $provider = $this->activeProvider();

        if ($provider === null) {
            return $this->fallbackGenerator->goals($trainingSession, $promptTemplate?->version);
        }

        $startedAt = hrtime(true);

        try {
            $request = $this->promptBuilder->goals($trainingSession, $promptTemplate);
            $response = $this->llmClientManager->complete($provider, $request, $usageContext);
            $goals = $this->parseGoals($response->content);

            $this->recordCall(
                $trainingSession,
                $provider,
                LlmCall::STATUS_SUCCEEDED,
                $startedAt,
                $response->inputTokens,
                $response->outputTokens,
            );

            return new TrainingGoalsResult(
                $goals,
                $provider->provider,
                (string) $provider->default_model,
                $request->promptVersion,
            );
        } catch (Throwable $exception) {
            $this->recordCall(
                $trainingSession,
                $provider,
                LlmCall::STATUS_FAILED,
                $startedAt,
                exception: $exception,
            );
            $this->logFallback($trainingSession, $provider, 'goals', $exception);

            return $this->fallbackGenerator->goals($trainingSession, $promptTemplate?->version);
        }
    }

    public function round(
        TrainingSession $trainingSession,
        TrainingRound $round,
        ?PromptTemplate $promptTemplate = null,
        ?LlmUsageContext $usageContext = null,
    ): TrainingRoundResult {
        $provider = $this->activeProvider();

        if ($provider === null) {
            return $this->fallbackGenerator->round($trainingSession, $round, $promptTemplate?->version);
        }

        $startedAt = hrtime(true);

        try {
            $request = $this->promptBuilder->round($trainingSession, $round, $promptTemplate);
            $response = $this->llmClientManager->complete($provider, $request, $usageContext);
            $parsed = $this->parseRound($response->content);

            $this->recordCall(
                $trainingSession,
                $provider,
                LlmCall::STATUS_SUCCEEDED,
                $startedAt,
                $response->inputTokens,
                $response->outputTokens,
            );

            return new TrainingRoundResult(
                $parsed['roleplay_response'],
                $parsed['coach_feedback'],
                $provider->provider,
                (string) $provider->default_model,
                $request->promptVersion,
            );
        } catch (Throwable $exception) {
            $this->recordCall(
                $trainingSession,
                $provider,
                LlmCall::STATUS_FAILED,
                $startedAt,
                exception: $exception,
            );
            $this->logFallback($trainingSession, $provider, 'round', $exception);

            return $this->fallbackGenerator->round($trainingSession, $round, $promptTemplate?->version);
        }
    }

    public function report(
        TrainingSession $trainingSession,
        ?PromptTemplate $promptTemplate = null,
        ?LlmUsageContext $usageContext = null,
    ): TrainingReportResult {
        $provider = $this->activeProvider();

        if ($provider === null) {
            return $this->fallbackGenerator->report($trainingSession, $promptTemplate?->version);
        }

        $startedAt = hrtime(true);

        try {
            $request = $this->promptBuilder->report($trainingSession, $promptTemplate);
            $response = $this->llmClientManager->complete($provider, $request, $usageContext);
            $report = $this->parseReport($response->content);

            $this->recordCall(
                $trainingSession,
                $provider,
                LlmCall::STATUS_SUCCEEDED,
                $startedAt,
                $response->inputTokens,
                $response->outputTokens,
            );

            return new TrainingReportResult(
                $report,
                $provider->provider,
                (string) $provider->default_model,
                $request->promptVersion,
            );
        } catch (Throwable $exception) {
            $this->recordCall(
                $trainingSession,
                $provider,
                LlmCall::STATUS_FAILED,
                $startedAt,
                exception: $exception,
            );
            $this->logFallback($trainingSession, $provider, 'report', $exception);

            return $this->fallbackGenerator->report($trainingSession, $promptTemplate?->version);
        }
    }

    private function activeProvider(): ?LlmProvider
    {
        return LlmProvider::query()
            ->where('is_default', true)
            ->where('is_enabled', true)
            ->whereNotNull('api_key')
            ->whereNotNull('base_url')
            ->whereNotNull('default_model')
            ->first();
    }

    private function recordCall(
        TrainingSession $trainingSession,
        LlmProvider $provider,
        string $status,
        int $startedAt,
        ?int $inputTokens = null,
        ?int $outputTokens = null,
        ?Throwable $exception = null,
    ): void {
        try {
            LlmCall::query()->create([
                'training_session_id' => $trainingSession->id,
                'llm_provider_id' => $provider->id,
                'provider' => $provider->provider,
                'model' => (string) $provider->default_model,
                'status' => $status,
                'duration_ms' => (int) round((hrtime(true) - $startedAt) / 1_000_000),
                'input_tokens' => $inputTokens,
                'output_tokens' => $outputTokens,
                'error_type' => $exception !== null ? $exception::class : null,
                'http_status' => $exception instanceof LlmRequestFailedException
                    ? $exception->status
                    : null,
            ]);
        } catch (Throwable $loggingException) {
            Log::warning('Unable to record training conversation LLM metadata.', [
                'training_session_id' => $trainingSession->id,
                'exception' => $loggingException::class,
            ]);
        }
    }

    private function logFallback(
        TrainingSession $trainingSession,
        LlmProvider $provider,
        string $operation,
        Throwable $exception,
    ): void {
        Log::warning('Training conversation LLM operation failed; using local fallback.', [
            'training_session_id' => $trainingSession->id,
            'llm_provider_id' => $provider->id,
            'operation' => $operation,
            'exception' => $exception::class,
        ]);
    }

    /**
     * @return list<array{value: string, label: string, description: string}>
     */
    private function parseGoals(string $content): array
    {
        $decoded = $this->decodeJsonObject($content);
        $validator = Validator::make($decoded, [
            'goals' => ['required', 'array', 'min:3', 'max:5'],
            'goals.*.value' => ['required', 'string', 'regex:/^[a-z0-9_\\-]+$/', 'max:40', 'distinct'],
            'goals.*.label' => ['required', 'string', 'max:40'],
            'goals.*.description' => ['required', 'string', 'max:160'],
        ]);

        if ($validator->fails()) {
            throw new UnexpectedValueException('The goal response did not match the required schema.');
        }

        return array_values($validator->validated()['goals']);
    }

    /**
     * @return array{
     *     roleplay_response: string,
     *     coach_feedback: array{
     *         score: int,
     *         strength: string,
     *         improvement: string,
     *         next_hint: string,
     *         dimensions: array<string, int>
     *     }
     * }
     */
    private function parseRound(string $content): array
    {
        $decoded = $this->decodeJsonObject($content);
        $validator = Validator::make($decoded, [
            'roleplay_response' => ['required', 'string', 'max:600'],
            'coach_feedback' => ['required', 'array'],
            'coach_feedback.score' => ['required', 'integer', 'between:0,10'],
            'coach_feedback.strength' => ['required', 'string', 'max:300'],
            'coach_feedback.improvement' => ['required', 'string', 'max:300'],
            'coach_feedback.next_hint' => ['required', 'string', 'max:300'],
            'coach_feedback.dimensions' => ['required', 'array'],
            'coach_feedback.dimensions.fact_description' => ['required', 'integer', 'between:0,3'],
            'coach_feedback.dimensions.emotion_expression' => ['required', 'integer', 'between:0,3'],
            'coach_feedback.dimensions.specific_request' => ['required', 'integer', 'between:0,3'],
            'coach_feedback.dimensions.tone_stability' => ['required', 'integer', 'between:0,3'],
            'coach_feedback.dimensions.boundary_expression' => ['required', 'integer', 'between:0,3'],
        ]);

        if ($validator->fails()) {
            throw new UnexpectedValueException('The training round response did not match the required schema.');
        }

        $validated = $validator->validated();

        return [
            'roleplay_response' => $validated['roleplay_response'],
            'coach_feedback' => [
                'score' => $validated['coach_feedback']['score'],
                'strength' => $validated['coach_feedback']['strength'],
                'improvement' => $validated['coach_feedback']['improvement'],
                'next_hint' => $validated['coach_feedback']['next_hint'],
                'dimensions' => $validated['coach_feedback']['dimensions'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function parseReport(string $content): array
    {
        $decoded = $this->decodeJsonObject($content);
        $validator = Validator::make($decoded, [
            'summary' => ['required', 'string', 'max:1000'],
            'strengths' => ['required', 'array', 'min:1', 'max:5'],
            'strengths.*' => ['required', 'string', 'max:300'],
            'improvements' => ['required', 'array', 'min:1', 'max:5'],
            'improvements.*' => ['required', 'string', 'max:300'],
            'score_progress' => ['required', 'array'],
            'score_progress.first' => ['required', 'numeric', 'between:0,10'],
            'score_progress.last' => ['required', 'numeric', 'between:0,10'],
            'score_progress.average' => ['required', 'numeric', 'between:0,10'],
            'dimension_averages' => ['required', 'array'],
            'dimension_averages.fact_description' => ['required', 'numeric', 'between:0,3'],
            'dimension_averages.emotion_expression' => ['required', 'numeric', 'between:0,3'],
            'dimension_averages.specific_request' => ['required', 'numeric', 'between:0,3'],
            'dimension_averages.tone_stability' => ['required', 'numeric', 'between:0,3'],
            'dimension_averages.boundary_expression' => ['required', 'numeric', 'between:0,3'],
            'key_moment' => ['required', 'string', 'max:1000'],
            'practice_suggestion' => ['required', 'string', 'max:600'],
        ]);

        if ($validator->fails()) {
            throw new UnexpectedValueException('The training report response did not match the required schema.');
        }

        return $validator->validated();
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJsonObject(string $content): array
    {
        try {
            $decoded = json_decode(trim($content), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $start = strpos($content, '{');
            $end = strrpos($content, '}');

            if ($start === false || $end === false || $end <= $start) {
                throw new UnexpectedValueException('The LLM response did not contain a JSON object.');
            }

            $decoded = json_decode(
                substr($content, $start, $end - $start + 1),
                true,
                flags: JSON_THROW_ON_ERROR,
            );
        }

        if (! is_array($decoded)) {
            throw new UnexpectedValueException('The LLM response JSON root must be an object.');
        }

        return $decoded;
    }
}
