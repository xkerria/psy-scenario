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
 * @property bool $is_enabled
 * @property bool $is_default
 * @property int $priority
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
        'is_enabled',
        'is_default',
        'priority',
        'options',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'is_enabled' => 'boolean',
            'is_default' => 'boolean',
            'priority' => 'integer',
            'options' => 'array',
        ];
    }

    /**
     * @return list<array{provider: string, name: string, priority: int}>
     */
    public static function defaultProviderDefinitions(): array
    {
        return [
            ['provider' => self::PROVIDER_OPENAI, 'name' => 'OpenAI', 'priority' => 10],
            ['provider' => self::PROVIDER_ANTHROPIC, 'name' => 'Claude / Anthropic', 'priority' => 20],
            ['provider' => self::PROVIDER_GEMINI, 'name' => 'Gemini / Google', 'priority' => 30],
            ['provider' => self::PROVIDER_QWEN, 'name' => 'Qwen / 通义千问', 'priority' => 40],
            ['provider' => self::PROVIDER_DEEPSEEK, 'name' => 'DeepSeek', 'priority' => 50],
            ['provider' => self::PROVIDER_DOUBAO, 'name' => 'Doubao / 豆包', 'priority' => 60],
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
