<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    Activity,
    Bot,
    CheckCircle2,
    Clock3,
    Coins,
    MessagesSquare,
    ShieldAlert,
} from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import {
    index as sessionsIndex,
    show as sessionShow,
} from '@/routes/admin/training-sessions';
import { edit as usageControlsEdit } from '@/routes/admin/usage-controls';
import { index as providersIndex } from '@/routes/llm-providers';

type RecentSession = {
    id: string;
    scenario: string;
    status: string;
    provider: string;
    created_at: string | null;
};

const props = defineProps<{
    stats: {
        total: number;
        today: number;
        processing: number;
        completed: number;
        completion_rate: number;
        safety_hold: number;
    };
    activeProvider: {
        name: string;
        model: string | null;
        configured: boolean;
    } | null;
    llmBudget: {
        mode: 'live' | 'fake';
        daily: {
            used_tokens: number;
            limit_tokens: number;
            usage_percent: number;
            exhausted: boolean;
        };
        monthly: {
            used_tokens: number;
            limit_tokens: number;
            usage_percent: number;
            exhausted: boolean;
        };
        reserved_count: number;
        failed_count: number;
    };
    recentSessions: RecentSession[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

const statusLabels: Record<string, string> = {
    selecting_concern: '选择卡点',
    generating_goals: '生成目标中',
    selecting_goal: '选择目标',
    training: '对话训练中',
    safety_processing: '安全检查中',
    round_processing: '生成回应中',
    report_processing: '生成报告中',
    failed: '处理失败',
    safety_hold: '安全分流',
    completed: '已完成',
};

const formatDate = (value: string | null): string => {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat('zh-CN', {
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(value));
};
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <div class="flex flex-col gap-4 lg:flex-row lg:justify-between">
            <Heading
                title="运行概览"
                description="查看训练使用情况、AI 配置状态和最近会话。"
            />
            <div class="flex flex-wrap gap-2">
                <Button variant="outline" as-child>
                    <Link :href="providersIndex()">
                        <Bot class="size-4" />
                        AI 配置
                    </Link>
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="usageControlsEdit()">
                        <Coins class="size-4" />
                        配额与预算
                    </Link>
                </Button>
                <Button as-child>
                    <Link :href="sessionsIndex()">
                        <MessagesSquare class="size-4" />
                        查看会话
                    </Link>
                </Button>
            </div>
        </div>

        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
            <div class="rounded-md border bg-card p-4">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm text-muted-foreground">累计会话</span>
                    <Activity class="size-4 text-muted-foreground" />
                </div>
                <p class="mt-2 text-2xl font-semibold">{{ stats.total }}</p>
            </div>
            <div class="rounded-md border bg-card p-4">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm text-muted-foreground">今日新增</span>
                    <Clock3 class="size-4 text-muted-foreground" />
                </div>
                <p class="mt-2 text-2xl font-semibold">{{ stats.today }}</p>
            </div>
            <div class="rounded-md border bg-card p-4">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm text-muted-foreground">分析中</span>
                    <Clock3 class="size-4 text-muted-foreground" />
                </div>
                <p class="mt-2 text-2xl font-semibold">
                    {{ stats.processing }}
                </p>
            </div>
            <div class="rounded-md border bg-card p-4">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm text-muted-foreground">完成率</span>
                    <CheckCircle2 class="size-4 text-muted-foreground" />
                </div>
                <p class="mt-2 text-2xl font-semibold">
                    {{ stats.completion_rate }}%
                </p>
            </div>
            <div class="rounded-md border bg-card p-4">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm text-muted-foreground">安全分流</span>
                    <ShieldAlert class="size-4 text-muted-foreground" />
                </div>
                <p class="mt-2 text-2xl font-semibold">
                    {{ stats.safety_hold }}
                </p>
            </div>
        </section>

        <section
            class="grid gap-4 border-y py-5 lg:grid-cols-[minmax(0,1fr)_22rem]"
        >
            <div>
                <h2 class="text-lg font-semibold">当前 AI</h2>
                <div
                    v-if="activeProvider"
                    class="mt-3 flex flex-col gap-3 rounded-md border p-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div>
                        <p class="font-medium">{{ activeProvider.name }}</p>
                        <p class="mt-1 text-sm text-muted-foreground">
                            {{ activeProvider.model ?? '尚未选择模型' }}
                        </p>
                    </div>
                    <Badge
                        :variant="
                            activeProvider.configured ? 'secondary' : 'outline'
                        "
                    >
                        {{
                            activeProvider.configured
                                ? '已配置并启用'
                                : '缺少 API Key'
                        }}
                    </Badge>
                </div>
                <div
                    v-else
                    class="mt-3 rounded-md border border-dashed p-4 text-sm text-muted-foreground"
                >
                    尚未设置默认 AI 供应商，训练会使用本地规则反馈。
                </div>
                <div class="mt-3 rounded-md border p-4">
                    <div class="flex items-center justify-between gap-3">
                        <p class="font-medium">真实 LLM 运行状态</p>
                        <Badge
                            :variant="
                                llmBudget.mode === 'live'
                                    ? 'secondary'
                                    : 'outline'
                            "
                        >
                            {{
                                llmBudget.mode === 'live'
                                    ? 'Live 模式'
                                    : 'Fake 模式'
                            }}
                        </Badge>
                    </div>
                    <p class="mt-3 text-sm text-muted-foreground">
                        等待执行 {{ llmBudget.reserved_count }} 项 · 本月失败
                        {{ llmBudget.failed_count }} 项
                    </p>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div
                            v-for="period in [
                                { label: '今日预算', data: llmBudget.daily },
                                { label: '本月预算', data: llmBudget.monthly },
                            ]"
                            :key="period.label"
                        >
                            <div class="flex justify-between gap-3 text-sm">
                                <span>{{ period.label }}</span>
                                <span class="text-muted-foreground">
                                    {{ period.data.usage_percent }}%
                                </span>
                            </div>
                            <div
                                class="mt-2 h-2 overflow-hidden rounded-full bg-muted"
                            >
                                <div
                                    class="h-full rounded-full bg-primary"
                                    :class="{
                                        'bg-destructive': period.data.exhausted,
                                    }"
                                    :style="{
                                        width: `${period.data.usage_percent}%`,
                                    }"
                                />
                            </div>
                            <p class="mt-1 text-xs text-muted-foreground">
                                {{ period.data.used_tokens.toLocaleString() }} /
                                {{ period.data.limit_tokens.toLocaleString() }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <h2 class="text-lg font-semibold">流程状态</h2>
                <dl class="mt-3 divide-y rounded-md border text-sm">
                    <div class="flex justify-between gap-4 p-3">
                        <dt class="text-muted-foreground">已完成会话</dt>
                        <dd class="font-medium">{{ stats.completed }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 p-3">
                        <dt class="text-muted-foreground">等待 AI</dt>
                        <dd class="font-medium">{{ stats.processing }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 p-3">
                        <dt class="text-muted-foreground">安全分流</dt>
                        <dd class="font-medium">{{ stats.safety_hold }}</dd>
                    </div>
                </dl>
            </div>
        </section>

        <section class="space-y-4">
            <div class="flex items-center justify-between gap-4">
                <h2 class="text-lg font-semibold">最近会话</h2>
                <Button variant="ghost" size="sm" as-child>
                    <Link :href="sessionsIndex()">查看全部</Link>
                </Button>
            </div>

            <div class="overflow-hidden rounded-md border">
                <div class="divide-y">
                    <Link
                        v-for="session in props.recentSessions"
                        :key="session.id"
                        :href="sessionShow(session.id)"
                        class="grid gap-2 px-4 py-3 transition hover:bg-muted/30 sm:grid-cols-[minmax(0,1fr)_9rem_8rem_7rem] sm:items-center"
                    >
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium">
                                {{ session.scenario }}
                            </p>
                            <p
                                class="mt-1 truncate font-mono text-xs text-muted-foreground"
                            >
                                {{ session.id }}
                            </p>
                        </div>
                        <Badge variant="outline" class="w-fit">
                            {{ statusLabels[session.status] ?? session.status }}
                        </Badge>
                        <span class="truncate text-sm text-muted-foreground">
                            {{ session.provider }}
                        </span>
                        <span
                            class="text-sm text-muted-foreground tabular-nums"
                        >
                            {{ formatDate(session.created_at) }}
                        </span>
                    </Link>
                    <p
                        v-if="props.recentSessions.length === 0"
                        class="px-4 py-10 text-center text-sm text-muted-foreground"
                    >
                        暂无训练会话。
                    </p>
                </div>
            </div>
        </section>
    </div>
</template>
