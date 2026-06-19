<?php

namespace App\Services\Training;

use App\Contracts\TrainingFeedbackGenerator;
use App\Data\Training\TrainingFeedbackResult;
use App\Exceptions\LlmRequestFailedException;
use App\Models\LlmCall;
use App\Models\LlmProvider;
use App\Models\TrainingSession;
use App\Services\Llm\LlmClientManager;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use JsonException;
use Throwable;
use UnexpectedValueException;

class LlmTrainingFeedbackGenerator implements TrainingFeedbackGenerator
{
    public function __construct(
        private readonly LlmClientManager $llmClientManager,
        private readonly TrainingFeedbackPromptBuilder $promptBuilder,
        private readonly FakeTrainingFeedbackGenerator $fallbackGenerator,
    ) {}

    public function generate(TrainingSession $trainingSession): TrainingFeedbackResult
    {
        $provider = $this->activeProvider();

        if ($provider === null) {
            return $this->fallbackGenerator->generate($trainingSession);
        }

        $startedAt = hrtime(true);

        try {
            $request = $this->promptBuilder->build($trainingSession);
            $response = $this->llmClientManager->complete($provider, $request);
            $feedback = $this->parseFeedback($response->content);

            $this->recordCall(
                trainingSession: $trainingSession,
                provider: $provider,
                status: LlmCall::STATUS_SUCCEEDED,
                startedAt: $startedAt,
                inputTokens: $response->inputTokens,
                outputTokens: $response->outputTokens,
            );

            return new TrainingFeedbackResult(
                feedback: $feedback,
                provider: $provider->provider,
                model: (string) $provider->default_model,
                promptVersion: TrainingFeedbackPromptBuilder::VERSION,
            );
        } catch (Throwable $exception) {
            $this->recordCall(
                trainingSession: $trainingSession,
                provider: $provider,
                status: LlmCall::STATUS_FAILED,
                startedAt: $startedAt,
                exception: $exception,
            );

            Log::warning('LLM training feedback failed; using rule-based fallback.', [
                'training_session_id' => $trainingSession->id,
                'llm_provider_id' => $provider->id,
                'llm_provider' => $provider->provider,
                'llm_model' => $provider->default_model,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            $fallback = $this->fallbackGenerator->generate($trainingSession);

            return new TrainingFeedbackResult(
                feedback: [
                    ...$fallback->feedback,
                    'source_notice' => 'AI 服务暂时不可用，本次已使用本地沟通规则生成反馈。',
                ],
                provider: 'fake-fallback',
                model: $fallback->model,
                promptVersion: TrainingFeedbackPromptBuilder::VERSION,
            );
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
            Log::warning('Unable to record LLM call metadata.', [
                'training_session_id' => $trainingSession->id,
                'exception' => $loggingException::class,
            ]);
        }
    }

    /**
     * @return array{
     *     safety_level: string,
     *     strength: string,
     *     improvement: string,
     *     rewrite_hint: string,
     *     suggested_response: string,
     *     next_step: string,
     *     dimensions: array<string, int>
     * }
     *
     * @throws JsonException
     */
    private function parseFeedback(string $content): array
    {
        $decoded = $this->decodeJsonObject($content);

        $validator = Validator::make($decoded, [
            'strength' => ['required', 'string', 'max:500'],
            'improvement' => ['required', 'string', 'max:500'],
            'rewrite_hint' => ['required', 'string', 'max:500'],
            'suggested_response' => ['required', 'string', 'max:500'],
            'next_step' => ['required', 'string', 'max:500'],
            'dimensions' => ['required', 'array'],
            'dimensions.fact_description' => ['required', 'integer', 'between:0,3'],
            'dimensions.emotion_expression' => ['required', 'integer', 'between:0,3'],
            'dimensions.specific_request' => ['required', 'integer', 'between:0,3'],
            'dimensions.tone_stability' => ['required', 'integer', 'between:0,3'],
            'dimensions.boundary_expression' => ['required', 'integer', 'between:0,3'],
        ]);

        if ($validator->fails()) {
            throw new UnexpectedValueException('The LLM feedback response did not match the required schema.');
        }

        $validated = $validator->validated();

        return [
            'safety_level' => 'normal',
            'strength' => $validated['strength'],
            'improvement' => $validated['improvement'],
            'rewrite_hint' => $validated['rewrite_hint'],
            'suggested_response' => $validated['suggested_response'],
            'next_step' => $validated['next_step'],
            'dimensions' => $validated['dimensions'],
        ];
    }

    /**
     * @return array<string, mixed>
     *
     * @throws JsonException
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
