<?php

namespace App;

enum PromptType: string
{
    case Goals = 'goals';
    case Round = 'round';
    case Report = 'report';
    case Safety = 'safety';
    case SafetySeed = 'safety_seed';

    public function label(): string
    {
        return match ($this) {
            self::Goals => '目标生成',
            self::Round => '对话轮次',
            self::Report => '报告生成',
            self::Safety => '安全分类',
            self::SafetySeed => '安全关键词生成',
        };
    }

    public function versionPrefix(): string
    {
        return match ($this) {
            self::Goals => 'dorm-goals',
            self::Round => 'dorm-roleplay',
            self::Report => 'dorm-report',
            self::Safety => 'safety',
            self::SafetySeed => 'safety-seed',
        };
    }

    public function fallbackVersion(): string
    {
        return "{$this->versionPrefix()}-v1";
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            fn (self $type): string => $type->value,
            self::cases(),
        );
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $type) {
            $options[$type->value] = $type->label();
        }

        return $options;
    }
}
