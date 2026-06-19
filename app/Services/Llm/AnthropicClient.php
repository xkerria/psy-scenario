<?php

namespace App\Services\Llm;

use App\Contracts\LlmClient;
use App\Data\Llm\LlmChatRequest;
use App\Data\Llm\LlmChatResponse;
use App\Exceptions\LlmRequestFailedException;
use App\Models\LlmProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class AnthropicClient implements LlmClient
{
    public function complete(LlmProvider $provider, LlmChatRequest $request): LlmChatResponse
    {
        $endpoint = Str::of((string) $provider->base_url)
            ->rtrim('/')
            ->append('/v1/messages')
            ->toString();

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withHeaders([
                    'x-api-key' => (string) $provider->api_key,
                    'anthropic-version' => '2023-06-01',
                ])
                ->connectTimeout((int) config('llm.connect_timeout'))
                ->timeout((int) config('llm.timeout'))
                ->retry(
                    config('llm.retry_delays'),
                    0,
                    fn (Throwable $exception): bool => $this->shouldRetry($exception),
                )
                ->post($endpoint, [
                    'model' => $provider->default_model,
                    'system' => $request->systemPrompt,
                    'messages' => [
                        ['role' => 'user', 'content' => $request->userPrompt],
                    ],
                    'max_tokens' => $request->maxTokens,
                ])
                ->throw();
        } catch (Throwable $exception) {
            $status = $exception instanceof RequestException
                ? $exception->response->status()
                : null;

            throw new LlmRequestFailedException(
                provider: $provider->provider,
                model: (string) $provider->default_model,
                message: 'The Anthropic LLM request failed.',
                status: $status,
                previous: $exception,
            );
        }

        $contentParts = $response->json('content', []);
        $content = '';

        if (is_array($contentParts)) {
            foreach ($contentParts as $part) {
                if (
                    is_array($part)
                    && ($part['type'] ?? null) === 'text'
                    && is_string($part['text'] ?? null)
                ) {
                    $content .= $part['text'];
                }
            }
        }

        if ($content === '') {
            throw new LlmRequestFailedException(
                provider: $provider->provider,
                model: (string) $provider->default_model,
                message: 'The Anthropic LLM response did not contain text.',
            );
        }

        return new LlmChatResponse(
            content: trim($content),
            inputTokens: $this->nullableInteger($response->json('usage.input_tokens')),
            outputTokens: $this->nullableInteger($response->json('usage.output_tokens')),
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

    private function nullableInteger(mixed $value): ?int
    {
        return is_int($value) ? $value : null;
    }
}
