<?php

namespace App\Support\Training;

class DormitoryTrainingContent
{
    public static function topicSlug(): string
    {
        return 'dormitory-communication';
    }

    public static function topicVersion(): int
    {
        return 1;
    }

    /**
     * @return array<int, array{slug: string, title: string, description: string, situation_prompt: string}>
     */
    public static function scenarios(): array
    {
        return [
            [
                'slug' => 'late-night-gaming',
                'title' => '室友半夜打游戏影响休息',
                'description' => '练习把被影响的事实说清楚，并提出可执行的作息请求。',
                'situation_prompt' => '你的室友连续三晚凌晨一点还在打游戏，键盘声和语音声影响你睡觉。你担心直接说会让关系变僵，但希望和对方约定晚上十二点以后降低声音。',
            ],
            [
                'slug' => 'cleaning-duty',
                'title' => '室友长期不打扫卫生',
                'description' => '练习表达公共空间边界，并提出共同规则。',
                'situation_prompt' => '寝室约定每周轮流打扫，但一位室友多次没有完成。地面和桌面越来越乱，你希望对方按约定完成本周清洁。',
            ],
            [
                'slug' => 'using-belongings',
                'title' => '室友未经同意使用我的东西',
                'description' => '练习稳定表达不舒服感受，并清楚说明个人物品边界。',
                'situation_prompt' => '你发现室友未经同意使用了你的洗发水和充电器。你不想把关系弄僵，但希望以后使用前先征得同意。',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function concerns(): array
    {
        return [
            'relationship_tension' => '怕关系变僵',
            'being_seen_as_difficult' => '怕对方觉得我事多',
            'losing_control' => '怕自己一开口就发火',
            'no_effect' => '怕说了也没用',
            'group_pressure' => '怕其他室友站队',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function goals(): array
    {
        return [
            'make_impact_known' => '先让对方知道我被影响了',
            'change_behavior' => '希望对方调整具体行为',
            'make_room_rules' => '一起制定寝室规则',
            'state_boundary' => '表达我的底线',
            'ease_relationship' => '暂时缓和关系',
        ];
    }
}
