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
        return 2;
    }

    /**
     * @return array<int, array{slug: string, title: string, description: string, situation_prompt: string, response_starter: string}>
     */
    public static function scenarios(): array
    {
        return [
            [
                'slug' => 'late-night-gaming',
                'title' => '室友半夜打游戏影响休息',
                'description' => '练习把被影响的事实说清楚，并提出可执行的作息请求。',
                'situation_prompt' => '你的室友连续三晚凌晨一点还在打游戏，键盘声和语音声影响你睡觉。你担心直接说会让关系变僵，但希望和对方约定晚上十二点以后降低声音。',
                'response_starter' => '例如：这几天晚上十二点以后，我听到语音和键盘声会很难入睡。我们能不能约定十二点以后降低音量？',
            ],
            [
                'slug' => 'cleaning-duty',
                'title' => '室友长期不打扫卫生',
                'description' => '练习表达公共空间边界，并提出共同规则。',
                'situation_prompt' => '寝室约定每周轮流打扫，但一位室友多次没有完成。地面和桌面越来越乱，你希望对方按约定完成本周清洁。',
                'response_starter' => '例如：这两周轮到你的清洁还没有完成，公共区域已经有些乱了。你今晚能不能把地面和桌面整理一下？',
            ],
            [
                'slug' => 'using-belongings',
                'title' => '室友未经同意使用我的东西',
                'description' => '练习稳定表达不舒服感受，并清楚说明个人物品边界。',
                'situation_prompt' => '你发现室友未经同意使用了你的洗发水和充电器。你不想把关系弄僵，但希望以后使用前先征得同意。',
                'response_starter' => '例如：我发现洗发水和充电器被使用过，这让我有些不舒服。以后用我的个人物品前，可以先问我一下吗？',
            ],
            [
                'slug' => 'lights-and-temperature',
                'title' => '熄灯和空调习惯不一致',
                'description' => '练习协商不同生活习惯，找到双方可执行的折中方案。',
                'situation_prompt' => '你习惯十二点前关灯休息，但室友经常开着顶灯学习到凌晨，还把空调温度调得很低。你希望协商台灯、熄灯时间和空调温度。',
                'response_starter' => '例如：顶灯和低温会让我比较难睡。我们能不能十二点后改用台灯，并把空调温度定在大家都能接受的范围？',
            ],
            [
                'slug' => 'visitors-and-privacy',
                'title' => '室友频繁带朋友回寝室',
                'description' => '练习表达隐私和休息需求，并协商访客规则。',
                'situation_prompt' => '室友最近经常临时带朋友回寝室，有时停留到很晚。你会感到不自在，也担心休息和个人隐私受到影响，希望提前获知并约定访客时间。',
                'response_starter' => '例如：最近有朋友临时来寝室时，我会有些不方便。以后能不能提前在群里说一声，并尽量不要停留得太晚？',
            ],
            [
                'slug' => 'shared-expenses',
                'title' => '公共用品和费用分摊不清',
                'description' => '练习就费用和责任进行透明、具体的协商。',
                'situation_prompt' => '寝室的纸巾、饮用水和清洁用品一直由少数人购买，有位室友多次没有参与分摊。你希望把账目说清楚，并建立简单的共同购买规则。',
                'response_starter' => '例如：最近几次公共用品都是我和另一位室友购买的。我们能不能把费用列出来，这周一起结算，并约定以后怎么轮流买？',
            ],
            [
                'slug' => 'video-calls',
                'title' => '室友长时间外放或视频通话',
                'description' => '练习提出时间、音量和空间都明确的请求。',
                'situation_prompt' => '室友经常在寝室外放短视频或长时间视频通话，影响你学习和休息。你希望对方使用耳机，并在较晚时降低音量或去公共区域通话。',
                'response_starter' => '例如：外放和长时间通话会让我很难集中注意力。你在寝室时能不能尽量戴耳机，晚上较晚时去走廊或公共区通话？',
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
            'retaliation' => '怕对方之后针对我',
            'hard_to_start' => '不知道怎么开口',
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
            'find_compromise' => '协商一个双方都能接受的方案',
            'repair_relationship' => '解决问题后修复关系',
        ];
    }
}
