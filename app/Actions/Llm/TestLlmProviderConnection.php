<?php

namespace App\Actions\Llm;

use App\Data\Llm\LlmChatRequest;
use App\Data\Llm\LlmConnectionTestResult;
use App\Exceptions\LlmRequestFailedException;
use App\Models\LlmProvider;
use App\Services\Llm\LlmClientManager;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;
use Throwable;

class TestLlmProviderConnection
{
    public function __construct(private readonly LlmClientManager $llmClientManager) {}

    public function __invoke(LlmProvider $provider): LlmConnectionTestResult
    {
        $configurationError = $this->configurationError($provider);

        if ($configurationError !== null) {
            return $configurationError;
        }

        $startedAt = hrtime(true);

        try {
            $this->llmClientManager->complete(
                $provider,
                new LlmChatRequest(
                    systemPrompt: 'You are a connection health check. Follow the user instruction exactly.',
                    userPrompt: 'Reply with OK only.',
                    maxTokens: 128,
                ),
            );

            return new LlmConnectionTestResult(
                successful: true,
                message: '连接测试成功。',
                provider: $provider->name,
                model: (string) $provider->default_model,
                durationMs: $this->durationMs($startedAt),
                statusCode: 200,
            );
        } catch (Throwable $exception) {
            $result = $this->failureResult($provider, $exception, $startedAt);

            Log::warning('LLM provider connection test failed.', [
                'llm_provider_id' => $provider->id,
                'provider' => $provider->provider,
                'model' => $provider->default_model,
                'duration_ms' => $result->durationMs,
                'error_code' => $result->errorCode,
                'http_status' => $exception instanceof LlmRequestFailedException
                    ? $exception->status
                    : null,
                'exception' => $exception::class,
            ]);

            return $result;
        }
    }

    private function configurationError(LlmProvider $provider): ?LlmConnectionTestResult
    {
        if (! $provider->hasApiKey()) {
            return $this->configurationFailure($provider, '请先保存 API Key。', 'missing_api_key');
        }

        if (blank($provider->base_url)) {
            return $this->configurationFailure($provider, '请先保存 Base URL。', 'missing_base_url');
        }

        if (blank($provider->default_model)) {
            return $this->configurationFailure($provider, '请先选择并保存默认模型。', 'missing_model');
        }

        return null;
    }

    private function configurationFailure(
        LlmProvider $provider,
        string $message,
        string $errorCode,
    ): LlmConnectionTestResult {
        return new LlmConnectionTestResult(
            successful: false,
            message: $message,
            provider: $provider->name,
            model: (string) $provider->default_model,
            durationMs: 0,
            statusCode: 400,
            errorCode: $errorCode,
        );
    }

    private function failureResult(
        LlmProvider $provider,
        Throwable $exception,
        int $startedAt,
    ): LlmConnectionTestResult {
        $status = $exception instanceof LlmRequestFailedException
            ? $exception->status
            : null;
        $previous = $exception->getPrevious();

        [$message, $errorCode] = match (true) {
            in_array($status, [401, 403], true) => ['身份验证失败，请检查 API Key。', 'authentication_failed'],
            $status === 404 => ['接口或模型不存在，请检查 Base URL 和默认模型。', 'not_found'],
            $status === 429 => ['提供商请求频率受限，请稍后重试。', 'rate_limited'],
            is_int($status) && $status >= 500 => ['提供商服务暂时不可用，请稍后重试。', 'provider_unavailable'],
            $previous instanceof ConnectionException => ['无法连接到提供商，请检查网络和 Base URL。', 'connection_failed'],
            default => ['提供商返回了无效响应，请检查接口兼容性和模型配置。', 'invalid_response'],
        };

        return new LlmConnectionTestResult(
            successful: false,
            message: $message,
            provider: $provider->name,
            model: (string) $provider->default_model,
            durationMs: $this->durationMs($startedAt),
            statusCode: 502,
            errorCode: $errorCode,
        );
    }

    private function durationMs(int $startedAt): int
    {
        return (int) round((hrtime(true) - $startedAt) / 1_000_000);
    }
}
