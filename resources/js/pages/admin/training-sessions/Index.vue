<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    Activity,
    AlertTriangle,
    CheckCircle2,
    Clock3,
    Search,
    ShieldCheck,
} from '@lucide/vue';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { index, show } from '@/routes/admin/training-sessions';

type SessionSummary = {
    id: string;
    visitor_id: string;
    learner: {
        id: string;
        name: string;
        email: string;
    } | null;
    status: string;
    safety_level: string;
    topic: string;
    scenario: string;
    concern: string;
    goal: string | null;
    completed_rounds: number;
    max_rounds: number;
    provider: string;
    model: string;
    duration_ms: number | null;
    created_at: string | null;
    feedback_generated_at: string | null;
    completed_at: string | null;
};

type Pagination = {
    data: SessionSummary[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

type Filters = {
    status: string;
    scenario_id: string;
    search: string;
};

const props = defineProps<{
    sessions: Pagination;
    filters: Filters;
    statusOptions: Record<string, string>;
    scenarios: Array<{ id: string; title: string }>;
    stats: {
        total: number;
        processing: number;
        completed: number;
        safety_hold: number;
        today: number;
        pending_review: number;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: '训练会话',
                href: index(),
            },
        ],
    },
});

const form = useForm<Filters>({
    status: props.filters.status,
    scenario_id: props.filters.scenario_id,
    search: props.filters.search,
});

const hasFilters = computed(
    () => form.status !== '' || form.scenario_id !== '' || form.search !== '',
);

const statusSelection = computed({
    get: () => form.status || 'all',
    set: (value: string) => {
        form.status = value === 'all' ? '' : value;
    },
});

const scenarioSelection = computed({
    get: () => form.scenario_id || 'all',
    set: (value: string) => {
        form.scenario_id = value === 'all' ? '' : value;
    },
});

const submitFilters = () => {
    form.get(index.url(), {
        preserveState: true,
        replace: true,
    });
};

const resetFilters = () => {
    form.status = '';
    form.scenario_id = '';
    form.search = '';
    submitFilters();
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

const statusVariant = (status: string) => {
    if (status === 'completed') {
        return 'secondary';
    }

    if (status === 'failed' || status === 'safety_hold') {
        return 'destructive';
    }

    return 'outline';
};
</script>

<template>
    <Head title="训练会话" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <Heading
            title="训练会话"
            description="查看匿名多轮训练、逐轮评分、最终报告和模型调用情况。"
        />

        <section class="grid gap-3 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-6">
            <div class="rounded-md border bg-card p-4">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm text-muted-foreground">全部会话</span>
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
                    <span class="text-sm text-muted-foreground">AI 分析中</span>
                    <Clock3 class="size-4 text-muted-foreground" />
                </div>
                <p class="mt-2 text-2xl font-semibold">
                    {{ stats.processing }}
                </p>
            </div>
            <div class="rounded-md border bg-card p-4">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm text-muted-foreground">已完成</span>
                    <CheckCircle2 class="size-4 text-muted-foreground" />
                </div>
                <p class="mt-2 text-2xl font-semibold">
                    {{ stats.completed }}
                </p>
            </div>
            <div class="rounded-md border bg-card p-4">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm text-muted-foreground">安全分流</span>
                    <AlertTriangle class="size-4 text-muted-foreground" />
                </div>
                <p class="mt-2 text-2xl font-semibold">
                    {{ stats.safety_hold }}
                </p>
            </div>
            <div class="rounded-md border bg-card p-4">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm text-muted-foreground">待审查</span>
                    <ShieldCheck class="size-4 text-muted-foreground" />
                </div>
                <p class="mt-2 text-2xl font-semibold">
                    {{ stats.pending_review }}
                </p>
            </div>
        </section>

        <form
            class="grid gap-3 border-y py-4 lg:grid-cols-[minmax(16rem,1fr)_14rem_14rem_auto]"
            @submit.prevent="submitFilters"
        >
            <div class="grid gap-2">
                <Label for="session-search">会话、学员或访客 ID</Label>
                <div class="relative">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        id="session-search"
                        v-model="form.search"
                        class="pl-9"
                        placeholder="输入 ID、姓名或邮箱"
                    />
                </div>
            </div>

            <div class="grid gap-2">
                <Label for="session-status">状态</Label>
                <Select v-model="statusSelection">
                    <SelectTrigger id="session-status">
                        <SelectValue placeholder="全部状态" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">全部状态</SelectItem>
                        <SelectItem
                            v-for="(label, value) in statusOptions"
                            :key="value"
                            :value="value"
                        >
                            {{ label }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>

            <div class="grid gap-2">
                <Label for="session-scenario">情境</Label>
                <Select v-model="scenarioSelection">
                    <SelectTrigger id="session-scenario">
                        <SelectValue placeholder="全部情境" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">全部情境</SelectItem>
                        <SelectItem
                            v-for="scenario in scenarios"
                            :key="scenario.id"
                            :value="scenario.id"
                        >
                            {{ scenario.title }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>

            <div class="flex items-end gap-2">
                <Button type="submit" :disabled="form.processing">筛选</Button>
                <Button
                    v-if="hasFilters"
                    type="button"
                    variant="outline"
                    @click="resetFilters"
                >
                    清除
                </Button>
            </div>
        </form>

        <section class="overflow-hidden rounded-md border">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[72rem] text-sm">
                    <thead class="border-b bg-muted/40 text-left">
                        <tr>
                            <th class="px-4 py-3 font-medium">会话</th>
                            <th class="px-4 py-3 font-medium">状态</th>
                            <th class="px-4 py-3 font-medium">情境与目标</th>
                            <th class="px-4 py-3 font-medium">AI</th>
                            <th class="px-4 py-3 font-medium">耗时</th>
                            <th class="px-4 py-3 font-medium">创建时间</th>
                            <th class="px-4 py-3 text-right font-medium">
                                操作
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr
                            v-for="session in sessions.data"
                            :key="session.id"
                            class="hover:bg-muted/20"
                        >
                            <td class="px-4 py-3">
                                <p class="font-mono text-xs">
                                    {{ session.id }}
                                </p>
                                <p
                                    class="mt-1 font-mono text-xs text-muted-foreground"
                                >
                                    <template v-if="session.learner">
                                        {{ session.learner.name }} ·
                                        {{ session.learner.email }}
                                    </template>
                                    <template v-else>
                                        历史匿名访客
                                        {{ session.visitor_id.slice(0, 10) }}…
                                    </template>
                                </p>
                            </td>
                            <td class="px-4 py-3">
                                <Badge :variant="statusVariant(session.status)">
                                    {{
                                        statusOptions[session.status] ??
                                        session.status
                                    }}
                                </Badge>
                            </td>
                            <td class="max-w-80 px-4 py-3">
                                <p class="font-medium">
                                    {{ session.scenario }}
                                </p>
                                <p
                                    class="mt-1 truncate text-xs text-muted-foreground"
                                >
                                    {{ session.goal ?? '尚未选择目标' }} ·
                                    {{ session.completed_rounds }}/{{
                                        session.max_rounds
                                    }}
                                    轮
                                </p>
                            </td>
                            <td class="px-4 py-3">
                                <p>{{ session.provider }}</p>
                                <p
                                    class="mt-1 max-w-48 truncate text-xs text-muted-foreground"
                                >
                                    {{ session.model }}
                                </p>
                            </td>
                            <td class="px-4 py-3 tabular-nums">
                                {{
                                    session.duration_ms === null
                                        ? '—'
                                        : `${session.duration_ms} ms`
                                }}
                            </td>
                            <td class="px-4 py-3 tabular-nums">
                                {{ formatDate(session.created_at) }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <Button variant="outline" size="sm" as-child>
                                    <Link :href="show(session.id)">
                                        查看详情
                                    </Link>
                                </Button>
                            </td>
                        </tr>
                        <tr v-if="sessions.data.length === 0">
                            <td
                                colspan="7"
                                class="px-4 py-12 text-center text-muted-foreground"
                            >
                                没有符合条件的训练会话。
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <div
            class="flex flex-col gap-3 text-sm sm:flex-row sm:items-center sm:justify-between"
        >
            <p class="text-muted-foreground">
                显示 {{ sessions.from ?? 0 }}–{{ sessions.to ?? 0 }}，共
                {{ sessions.total }} 条
            </p>
            <div class="flex items-center gap-2">
                <Button
                    v-if="sessions.prev_page_url"
                    variant="outline"
                    size="sm"
                    as-child
                >
                    <Link :href="sessions.prev_page_url" preserve-scroll>
                        上一页
                    </Link>
                </Button>
                <Button v-else variant="outline" size="sm" disabled>
                    上一页
                </Button>
                <span class="px-2 tabular-nums">
                    {{ sessions.current_page }} / {{ sessions.last_page }}
                </span>
                <Button
                    v-if="sessions.next_page_url"
                    variant="outline"
                    size="sm"
                    as-child
                >
                    <Link :href="sessions.next_page_url" preserve-scroll>
                        下一页
                    </Link>
                </Button>
                <Button v-else variant="outline" size="sm" disabled>
                    下一页
                </Button>
            </div>
        </div>
    </div>
</template>
