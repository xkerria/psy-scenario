<?php

namespace App\Models;

use Database\Factories\PromptTemplateFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * @property string $id
 * @property string $version
 * @property string $type
 * @property string $system_prompt
 * @property string $user_prompt_template
 * @property bool $is_active
 */
class PromptTemplate extends Model
{
    /** @use HasFactory<PromptTemplateFactory> */
    use HasFactory;

    use HasUlids;

    public const TYPE_GOALS = 'goals';

    public const TYPE_ROUND = 'round';

    public const TYPE_REPORT = 'report';

    /**
     * @var list<string>
     */
    public const TYPES = [
        self::TYPE_GOALS,
        self::TYPE_ROUND,
        self::TYPE_REPORT,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'version',
        'type',
        'system_prompt',
        'user_prompt_template',
        'is_active',
    ];

    /**
     * Get the active template for a given type.
     */
    public static function activeFor(string $type): ?self
    {
        return static::query()
            ->where('type', $type)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Get the active version string for a given type, falling back to hardcoded defaults.
     */
    public static function activeVersion(string $type): string
    {
        $template = static::activeFor($type);

        if ($template !== null) {
            return $template->version;
        }

        return static::fallbackVersion($type);
    }

    /**
     * Get the hardcoded fallback version for a given type.
     */
    public static function fallbackVersion(string $type): string
    {
        return match ($type) {
            self::TYPE_GOALS => 'dorm-goals-v1',
            self::TYPE_ROUND => 'dorm-roleplay-v1',
            self::TYPE_REPORT => 'dorm-report-v1',
            default => throw new \InvalidArgumentException("Unknown prompt template type: {$type}"),
        };
    }

    /**
     * Build the full user prompt by interpolating context into the template.
     *
     * @param  array<string, mixed>  $context
     */
    public function buildUserPrompt(array $context): string
    {
        $json = json_encode($context, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        return str_replace('{context}', $json, $this->user_prompt_template);
    }

    /**
     * Mark this template as the active one for its type, deactivating all others of the same type.
     */
    public function markAsActive(): void
    {
        DB::transaction(function (): void {
            static::query()
                ->where('type', $this->type)
                ->where('id', '!=', $this->id)
                ->update(['is_active' => false]);

            $this->forceFill(['is_active' => true])->save();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
