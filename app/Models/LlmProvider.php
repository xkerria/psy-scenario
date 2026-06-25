<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * @property string $id
 * @property string $provider
 * @property string $name
 * @property string|null $api_key
 * @property string|null $base_url
 * @property string|null $default_model
 * @property list<string>|null $supported_models
 * @property bool $is_enabled
 * @property bool $is_default
 * @property bool $is_custom
 * @property int $priority
 * @property int $requests_per_minute
 * @property int $max_concurrent_requests
 * @property string|null $input_token_price_per_million
 * @property string|null $output_token_price_per_million
 * @property string $pricing_currency
 * @property array<string, mixed>|null $options
 */
class LlmProvider extends Model
{
    use HasUlids;

    public const PROVIDER_OPENAI = 'openai';

    public const PROVIDER_ANTHROPIC = 'anthropic';

    public const PROVIDER_GEMINI = 'gemini';

    public const PROVIDER_QWEN = 'qwen';

    public const PROVIDER_DEEPSEEK = 'deepseek';

    public const PROVIDER_DOUBAO = 'doubao';

    /**
     * @var list<string>
     */
    public const PROVIDERS = [
        self::PROVIDER_OPENAI,
        self::PROVIDER_ANTHROPIC,
        self::PROVIDER_GEMINI,
        self::PROVIDER_QWEN,
        self::PROVIDER_DEEPSEEK,
        self::PROVIDER_DOUBAO,
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'api_key',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'provider',
        'name',
        'api_key',
        'base_url',
        'default_model',
        'supported_models',
        'is_enabled',
        'is_default',
        'is_custom',
        'priority',
        'requests_per_minute',
        'max_concurrent_requests',
        'input_token_price_per_million',
        'output_token_price_per_million',
        'pricing_currency',
        'options',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'supported_models' => 'array',
            'is_enabled' => 'boolean',
            'is_default' => 'boolean',
            'is_custom' => 'boolean',
            'priority' => 'integer',
            'requests_per_minute' => 'integer',
            'max_concurrent_requests' => 'integer',
            'input_token_price_per_million' => 'decimal:6',
            'output_token_price_per_million' => 'decimal:6',
            'options' => 'array',
        ];
    }

    /**
     * @return list<array{provider: string, name: string, base_url: string, default_model: string, supported_models: list<string>, priority: int}>
     */
    public static function defaultProviderDefinitions(): array
    {
        return [
            [
                'provider' => self::PROVIDER_OPENAI,
                'name' => 'OpenAI',
                'base_url' => 'https://api.openai.com/v1',
                'default_model' => 'gpt-5.5',
                'supported_models' => ['gpt-5.5', 'gpt-5.5-pro', 'gpt-5.4', 'gpt-5.4-mini', 'gpt-5.4-nano'],
                'priority' => 10,
            ],
            [
                'provider' => self::PROVIDER_ANTHROPIC,
                'name' => 'Claude / Anthropic',
                'base_url' => 'https://api.anthropic.com',
                'default_model' => 'claude-sonnet-4-6',
                'supported_models' => ['claude-sonnet-4-6', 'claude-opus-4-7', 'claude-haiku-4-5'],
                'priority' => 20,
            ],
            [
                'provider' => self::PROVIDER_GEMINI,
                'name' => 'Gemini / Google',
                'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai/',
                'default_model' => 'gemini-3.5-flash',
                'supported_models' => ['gemini-3.5-flash', 'gemini-3-flash', 'gemini-3.1-pro', 'gemini-3.1-flash-lite'],
                'priority' => 30,
            ],
            [
                'provider' => self::PROVIDER_QWEN,
                'name' => 'Qwen / 通义千问',
                'base_url' => 'https://dashscope-intl.aliyuncs.com/compatible-mode/v1',
                'default_model' => 'qwen-plus',
                'supported_models' => ['qwen3-max', 'qwen-plus', 'qwen-plus-latest', 'qwen-flash'],
                'priority' => 40,
            ],
            [
                'provider' => self::PROVIDER_DEEPSEEK,
                'name' => 'DeepSeek',
                'base_url' => 'https://api.deepseek.com',
                'default_model' => 'deepseek-v4-flash',
                'supported_models' => ['deepseek-v4-flash', 'deepseek-v4-pro', 'deepseek-chat', 'deepseek-reasoner'],
                'priority' => 50,
            ],
            [
                'provider' => self::PROVIDER_DOUBAO,
                'name' => 'Doubao / 豆包',
                'base_url' => 'https://ark.cn-beijing.volces.com/api/v3',
                'default_model' => 'doubao-seed-1-6-251015',
                'supported_models' => ['doubao-seed-2-0-pro-260215', 'doubao-seed-2-0-lite-260215', 'doubao-seed-1-6-251015', 'doubao-seed-1-6-flash-250828'],
                'priority' => 60,
            ],
        ];
    }

    public function hasApiKey(): bool
    {
        return filled($this->api_key);
    }

    public function apiKeyPreview(): ?string
    {
        if (! $this->hasApiKey()) {
            return null;
        }

        return '•••• '.Str::of($this->api_key)->substr(-4)->toString();
    }

    public function markAsDefault(): void
    {
        DB::transaction(function (): void {
            static::query()
                ->where('id', '!=', $this->id)
                ->update(['is_default' => false]);

            $this->forceFill([
                'is_default' => true,
                'is_enabled' => true,
            ])->save();
        });
    }
}
