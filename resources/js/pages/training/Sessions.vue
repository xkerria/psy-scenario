<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowRight,
    Coins,
    Gauge,
    LogOut,
    MessageCircleMore,
    Plus,
    Trash2,
} from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { logout } from '@/routes';
import { index as trainingIndex } from '@/routes/training';
import { destroy, index, show } from '@/routes/training/sessions';

type TrainingSession = {
    id: string;
    status: string;
    topic: string;
    scenario: string;
    completed_rounds: number;
    max_rounds: number;
    created_at: string | null;
    updated_at: string | null;
};

type Pagination = {
    data: TrainingSession[];
    from: number | null;
    to: number | null;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

type UsageLimit = {
    used: number;
    limit: number;
    remaining: number;
};

type UsageSummary = {
    is_exempt: boolean;
    llm_mode: 'live' | 'fake';
    can_start: boolean;
    block_reason: string | null;
    sessions: {
        hourly: UsageLimit;
        daily: UsageLimit;
        monthly: UsageLimit;
        processing: UsageLimit;
    };
    tokens: {
        daily: UsageLimit;
        monthly: UsageLimit;
    };
};

defineProps<{
    sessions: Pagination;
    usage: UsageSummary;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: '我的训练',
                href: index(),
            },
        ],
    },
});

const statusLabels: Record<string, string> = {
    selecting_concern: '待选择卡点',
    generating_goals: '目标生成中',
    selecting_goal: '待选择目标',
    training: '可继续训练',
    safety_processing: '安全检查中',
    round_processing: '回应生成中',
    report_processing: '报告生成中',
    failed: '处理失败',
    safety_hold: '安全分流',
    completed: '已完成',
};

const statusVariant = (status: string) => {
    if (status === 'completed') {
        return 'secondary';
    }

    if (status === 'failed' || status === 'safety_hold') {
        return 'destructive';
    }

    return 'outline';
};

const formatDate = (value: string | null): string => {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat('zh-CN', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(value));
};

const deleteSession = (trainingSession: TrainingSession) => {
    if (!window.confirm('确定删除这条训练记录吗？删除后无法恢复。')) {
        return;
    }

    router.delete(destroy(trainingSession.id));
};
</script>

<template>
    <Head title="我的训练" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
        >
            <Heading
                title="我的训练"
                description="查看历史记录、继续未完成的训练，或删除不再需要的内容。"
            />
            <div class="flex items-center gap-2">
                <Button v-if="usage.can_start || usage.is_exempt" as-child>
                    <Link :href="trainingIndex()">
                        <Plus class="size-4" />
                        开始新训练
                    </Link>
                </Button>
                <Button v-else disabled>
                    <Plus class="size-4" />
                    暂不可新建
                </Button>
                <Button variant="ghost" size="sm" as-child>
                    <Link :href="logout()" method="post" as="button">
                        <LogOut class="size-4" />
                        登出
                    </Link>
                </Button>
            </div>
        </div>

        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-lg border bg-card p-4">
                <div class="flex items-center gap-2 text-muted-foreground">
                    <Gauge class="size-4" />
                    <span class="text-sm">训练次数</span>
                </div>
                <p class="mt-2 text-lg font-semibold">
                    今日 {{ usage.sessions.daily.remaining }} 次 · 本月
                    {{ usage.sessions.monthly.remaining }} 次
                </p>
            </div>
            <div class="rounded-lg border bg-card p-4">
                <div class="flex items-center gap-2 text-muted-foreground">
                    <Coins class="size-4" />
                    <span class="text-sm">Token 余额</span>
                </div>
                <p class="mt-2 text-lg font-semibold">
                    今日 {{ usage.tokens.daily.remaining.toLocaleString() }}
                </p>
                <p class="text-xs text-muted-foreground">
                    本月 {{ usage.tokens.monthly.remaining.toLocaleString() }}
                </p>
            </div>
            <div class="rounded-lg border bg-card p-4">
                <p class="text-sm text-muted-foreground">处理中会话</p>
                <p class="mt-2 text-lg font-semibold">
                    {{ usage.sessions.processing.used }} /
                    {{ usage.sessions.processing.limit }}
                </p>
            </div>
            <div class="rounded-lg border bg-card p-4">
                <p class="text-sm text-muted-foreground">AI 运行模式</p>
                <div class="mt-2">
                    <Badge
                        :variant="
                            usage.llm_mode === 'live' ? 'secondary' : 'outline'
                        "
                    >
                        {{ usage.llm_mode === 'live' ? 'Live' : 'Fake' }}
                    </Badge>
                </div>
            </div>
        </section>

        <Alert
            v-if="!usage.can_start && !usage.is_exempt"
            variant="destructive"
        >
            <AlertTitle>新训练额度暂不可用</AlertTitle>
            <AlertDescription>{{ usage.block_reason }}</AlertDescription>
        </Alert>

        <section
            v-if="sessions.data.length > 0"
            class="grid gap-4 md:grid-cols-2 xl:grid-cols-3"
        >
            <article
                v-for="trainingSession in sessions.data"
                :key="trainingSession.id"
                class="flex flex-col gap-4 rounded-lg border bg-card p-5"
            >
                <div class="flex items-start justify-between gap-3">
                    <div
                        class="grid size-10 place-items-center rounded-lg bg-primary/10 text-primary"
                    >
                        <MessageCircleMore class="size-5" />
                    </div>
                    <Badge :variant="statusVariant(trainingSession.status)">
                        {{
                            statusLabels[trainingSession.status] ??
                            trainingSession.status
                        }}
                    </Badge>
                </div>

                <div class="grid gap-1">
                    <h2 class="font-semibold">
                        {{ trainingSession.scenario }}
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        {{ trainingSession.topic }}
                    </p>
                </div>

                <dl class="grid grid-cols-2 gap-3 text-sm">
                    <div>
                        <dt class="text-muted-foreground">已完成轮次</dt>
                        <dd class="mt-1 font-medium">
                            {{ trainingSession.completed_rounds }} /
                            {{ trainingSession.max_rounds }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">最近更新</dt>
                        <dd class="mt-1 font-medium">
                            {{ formatDate(trainingSession.updated_at) }}
                        </dd>
                    </div>
                </dl>

                <div class="mt-auto flex gap-2 border-t pt-4">
                    <Button class="flex-1" as-child>
                        <Link :href="show(trainingSession.id)">
                            {{
                                trainingSession.status === 'completed'
                                    ? '查看报告'
                                    : '继续训练'
                            }}
                            <ArrowRight class="size-4" />
                        </Link>
                    </Button>
                    <Button
                        variant="outline"
                        size="icon"
                        aria-label="删除训练记录"
                        @click="deleteSession(trainingSession)"
                    >
                        <Trash2 class="size-4" />
                    </Button>
                </div>
            </article>
        </section>

        <section
            v-else
            class="grid min-h-72 place-items-center rounded-lg border border-dashed p-8 text-center"
        >
            <div class="grid max-w-md gap-4">
                <MessageCircleMore
                    class="mx-auto size-10 text-muted-foreground"
                />
                <div>
                    <h2 class="font-semibold">还没有训练记录</h2>
                    <p class="mt-2 text-sm text-muted-foreground">
                        选择一个沟通情境，完成你的第一次结构化练习。
                    </p>
                </div>
                <Button class="mx-auto" as-child>
                    <Link :href="trainingIndex()">开始训练</Link>
                </Button>
            </div>
        </section>

        <div
            v-if="sessions.total > 0"
            class="flex items-center justify-between gap-4 border-t pt-4 text-sm"
        >
            <p class="text-muted-foreground">
                显示 {{ sessions.from }}–{{ sessions.to }}，共
                {{ sessions.total }} 条
            </p>
            <div class="flex gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="!sessions.prev_page_url"
                    as-child
                >
                    <Link :href="sessions.prev_page_url ?? index()"
                        >上一页</Link
                    >
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="!sessions.next_page_url"
                    as-child
                >
                    <Link :href="sessions.next_page_url ?? index()"
                        >下一页</Link
                    >
                </Button>
            </div>
        </div>
    </div>
</template>
