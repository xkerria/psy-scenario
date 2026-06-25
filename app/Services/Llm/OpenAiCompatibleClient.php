<?php

namespace App\Services\Llm;

use App\Contracts\LlmClient;
use App\Data\Llm\LlmChatRequest;
use App\Data\Llm\LlmChatResponse;
use App\Exceptions\LlmRequestFailedException;
use App\Models\LlmProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class OpenAiCompatibleClient implements LlmClient
{
    public function complete(LlmProvider $provider, LlmChatRequest $request): LlmChatResponse
    {
        $endpoint = Str::of((string) $provider->base_url)
            ->rtrim('/')
            ->append('/chat/completions')
            ->toString();

        try {
            $payload = [
                'model' => $provider->default_model,
                'messages' => [
                    ['role' => 'system', 'content' => $request->systemPrompt],
                    ['role' => 'user', 'content' => $request->userPrompt],
                ],
            ];

            if ($provider->provider === LlmProvider::PROVIDER_OPENAI) {
                $payload['max_completion_tokens'] = $request->maxTokens;
            } else {
                $payload['max_tokens'] = $request->maxTokens;
            }

            $response = Http::acceptJson()
                ->asJson()
                ->withToken((string) $provider->api_key)
                ->connectTimeout((int) config('llm.connect_timeout'))
                ->timeout((int) config('llm.timeout'))
                ->retry(
                    config('llm.retry_delays'),
                    0,
                    fn (Throwable $exception): bool => $this->shouldRetry($exception),
                )
                ->post($endpoint, $payload)
                ->throw();
        } catch (Throwable $exception) {
            $status = $exception instanceof RequestException
                ? $exception->response->status()
                : null;

            throw new LlmRequestFailedException(
                provider: $provider->provider,
                model: (string) $provider->default_model,
                message: 'The OpenAI-compatible LLM request failed.',
                status: $status,
                previous: $exception,
            );
        }

        $content = $this->contentFromResponse($response->json());

        if ($content === '') {
            throw new LlmRequestFailedException(
                provider: $provider->provider,
                model: (string) $provider->default_model,
                message: 'The OpenAI-compatible LLM response did not contain text.',
            );
        }

        return new LlmChatResponse(
            content: $content,
            inputTokens: $this->nullableInteger($response->json('usage.prompt_tokens')),
            outputTokens: $this->nullableInteger($response->json('usage.completion_tokens')),
        );
    }

    private function shouldRetry(Throwable $exception): bool
    {
        if ($exception instanceof ConnectionException) {
            return true;
        }

        if (! $exception instanceof RequestException) {
            return false;
        }

        return $exception->response->status() === 429
            || $exception->response->serverError();
    }

    private function contentFromResponse(mixed $payload): string
    {
        if (! is_array($payload)) {
            return '';
        }

        $content = Arr::get($payload, 'choices.0.message.content');

        if (is_string($content)) {
            return trim($content);
        }

        if (! is_array($content)) {
            return '';
        }

        return collect($content)
            ->filter(fn (mixed $part): bool => is_array($part) && is_string($part['text'] ?? null))
            ->pluck('text')
            ->implode('');
    }

    private function nullableInteger(mixed $value): ?int
    {
        return is_int($value) ? $value : null;
    }
}
