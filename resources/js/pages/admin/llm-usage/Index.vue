<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { AlertTriangle, BadgeDollarSign, Bot, RotateCcw } from '@lucide/vue';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { index } from '@/routes/admin/llm-usage';

type Filters = {
    start_date: string;
    end_date: string;
    user_id: string;
    provider: string;
    model: string;
    operation: string;
    status: string;
};

type Summary = {
    calls: number;
    tokens: number;
    cost: number;
    succeeded: number;
    failed: number;
    retrying: number;
    fallback: number;
};

type AggregateRow = {
    calls: number;
    tokens: number;
    cost: number;
    failed: number;
    fallback: number;
};

type DailyRow = AggregateRow & {
    date: string;
};

type UserRow = AggregateRow & {
    user_id: string | null;
    name: string;
    email: string | null;
};

type ModelRow = AggregateRow & {
    provider: string;
    model: string;
};

type OperationRow = AggregateRow & {
    operation: string;
    label: string;
};

type AlertRow = {
    scope: string;
    period_start: string;
    threshold_percent: number;
    budget_tokens: number;
    used_tokens: number;
    estimated_cost: string;
    triggered_at: string | null;
};

type RecentCall = {
    id: string;
    user: { id: string; name: string; email: string } | null;
    training_session_id: string | null;
    training_round_id: string | null;
    operation: string;
    operation_label: string;
    provider: string;
    model: string;
    status: string;
    attempt: number;
    charged_tokens: number;
    estimated_cost: string;
    duration_ms: number | null;
    error_type: string | null;
    http_status: number | null;
    fallback_type: string | null;
    created_at: string | null;
};

const props = defineProps<{
    filters: Filters;
    summary: Summary;
    daily: DailyRow[];
    users: UserRow[];
    models: ModelRow[];
    operations: OperationRow[];
    alerts: AlertRow[];
    recentCalls: RecentCall[];
    options: {
        providers: string[];
        models: string[];
        operations: Array<{ value: string; label: string }>;
        statuses: Array<{ value: string; label: string }>;
        users: Array<{ id: string; name: string; email: string }>;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'LLM 用量',
                href: index(),
            },
        ],
    },
});

const form = useForm<Filters>({ ...props.filters });

const providerSelection = computed({
    get: () => form.provider || 'all',
    set: (value: string) => {
        form.provider = value === 'all' ? '' : value;
    },
});
const modelSelection = computed({
    get: () => form.model || 'all',
    set: (value: string) => {
        form.model = value === 'all' ? '' : value;
    },
});
const operationSelection = computed({
    get: () => form.operation || 'all',
    set: (value: string) => {
        form.operation = value === 'all' ? '' : value;
    },
});
const statusSelection = computed({
    get: () => form.status || 'all',
    set: (value: string) => {
        form.status = value === 'all' ? '' : value;
    },
});
const userSelection = computed({
    get: () => form.user_id || 'all',
    set: (value: string) => {
        form.user_id = value === 'all' ? '' : value;
    },
});

const submitFilters = () => {
    form.get(index.url(), {
        preserveState: true,
        replace: true,
    });
};

const resetFilters = () => {
    form.start_date = props.filters.start_date;
    form.end_date = props.filters.end_date;
    form.user_id = '';
    form.provider = '';
    form.model = '';
    form.operation = '';
    form.status = '';
    submitFilters();
};

const filterUser = (userId: string | null) => {
    if (!userId) {
        return;
    }

    form.user_id = userId;
    submitFilters();
};

function formatNumber(value: number): string {
    return value.toLocaleString('zh-CN');
}

function formatCost(value: number | string): string {
    return `$${Number(value).toFixed(6)}`;
}

function formatDate(value: string | null): string {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat('zh-CN', {
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(value));
}

function statusVariant(status: string) {
    if (status === 'succeeded') {
        return 'secondary';
    }

    if (status === 'failed') {
        return 'destructive';
    }

    return 'outline';
}
</script>

<template>
    <Head title="LLM 用量" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <Heading
            title="LLM 用量"
            description="按日期、用户、模型和功能查看生产 LLM 调用诊断与预算告警。"
        />

        <form
            class="grid gap-3 border-y py-4 xl:grid-cols-[repeat(7,minmax(0,1fr))_auto]"
            @submit.prevent="submitFilters"
        >
            <div class="grid gap-2">
                <Label for="usage-start">开始日期</Label>
                <Input id="usage-start" v-model="form.start_date" type="date" />
            </div>
            <div class="grid gap-2">
                <Label for="usage-end">结束日期</Label>
                <Input id="usage-end" v-model="form.end_date" type="date" />
            </div>
            <div class="grid gap-2">
                <Label>用户</Label>
                <Select v-model="userSelection">
                    <SelectTrigger
                        ><SelectValue placeholder="全部"
                    /></SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">全部用户</SelectItem>
                        <SelectItem
                            v-for="user in options.users"
                            :key="user.id"
                            :value="user.id"
                        >
                            {{ user.name }} · {{ user.email }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>
            <div class="grid gap-2">
                <Label>Provider</Label>
                <Select v-model="providerSelection">
                    <SelectTrigger
                        ><SelectValue placeholder="全部"
                    /></SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">全部 Provider</SelectItem>
                        <SelectItem
                            v-for="provider in options.providers"
                            :key="provider"
                            :value="provider"
                        >
                            {{ provider }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>
            <div class="grid gap-2">
                <Label>模型</Label>
                <Select v-model="modelSelection">
                    <SelectTrigger
                        ><SelectValue placeholder="全部"
                    /></SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">全部模型</SelectItem>
                        <SelectItem
                            v-for="model in options.models"
                            :key="model"
                            :value="model"
                        >
                            {{ model }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>
            <div class="grid gap-2">
                <Label>功能</Label>
                <Select v-model="operationSelection">
                    <SelectTrigger
                        ><SelectValue placeholder="全部"
                    /></SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">全部功能</SelectItem>
                        <SelectItem
                            v-for="operation in options.operations"
                            :key="operation.value"
                            :value="operation.value"
                        >
                            {{ operation.label }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>
            <div class="grid gap-2">
                <Label>状态</Label>
                <Select v-model="statusSelection">
                    <SelectTrigger
                        ><SelectValue placeholder="全部"
                    /></SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">全部状态</SelectItem>
                        <SelectItem
                            v-for="status in options.statuses"
                            :key="status.value"
                            :value="status.value"
                        >
                            {{ status.label }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>
            <div class="flex items-end gap-2">
                <Button type="submit">筛选</Button>
                <Button type="button" variant="outline" @click="resetFilters">
                    <RotateCcw class="size-4" />
                </Button>
            </div>
        </form>

        <section class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
            <Card>
                <CardHeader class="pb-3">
                    <CardDescription>调用次数</CardDescription>
                    <CardTitle>{{ formatNumber(summary.calls) }}</CardTitle>
                </CardHeader>
                <CardContent class="text-sm text-muted-foreground">
                    成功 {{ formatNumber(summary.succeeded) }} · 失败
                    {{ formatNumber(summary.failed) }}
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-3">
                    <CardDescription>Token</CardDescription>
                    <CardTitle>{{ formatNumber(summary.tokens) }}</CardTitle>
                </CardHeader>
                <CardContent class="text-sm text-muted-foreground">
                    失败 {{ formatNumber(summary.failed) }} · 兜底
                    {{ formatNumber(summary.fallback) }}
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-3">
                    <CardDescription>估算金额</CardDescription>
                    <CardTitle>{{ formatCost(summary.cost) }}</CardTitle>
                </CardHeader>
                <CardContent class="text-sm text-muted-foreground">
                    平均
                    {{
                        formatCost(
                            summary.calls > 0
                                ? summary.cost / summary.calls
                                : 0,
                        )
                    }}
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-3">
                    <CardDescription>重试与兜底</CardDescription>
                    <CardTitle>
                        {{ formatNumber(summary.retrying + summary.fallback) }}
                    </CardTitle>
                </CardHeader>
                <CardContent class="text-sm text-muted-foreground">
                    重试中 {{ formatNumber(summary.retrying) }} · 已兜底
                    {{ formatNumber(summary.fallback) }}
                </CardContent>
            </Card>
        </section>

        <section class="grid gap-4 xl:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <Bot class="size-5" />
                        按日汇总
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="text-left text-muted-foreground">
                                <tr class="border-b">
                                    <th class="py-2 pr-3">日期</th>
                                    <th class="py-2 pr-3">调用</th>
                                    <th class="py-2 pr-3">Token</th>
                                    <th class="py-2 pr-3">金额</th>
                                    <th class="py-2 pr-3">失败</th>
                                    <th class="py-2">兜底</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="row in daily"
                                    :key="row.date"
                                    class="border-b last:border-0"
                                >
                                    <td class="py-2 pr-3">{{ row.date }}</td>
                                    <td class="py-2 pr-3">{{ row.calls }}</td>
                                    <td class="py-2 pr-3">
                                        {{ formatNumber(row.tokens) }}
                                    </td>
                                    <td class="py-2 pr-3">
                                        {{ formatCost(row.cost) }}
                                    </td>
                                    <td class="py-2 pr-3">{{ row.failed }}</td>
                                    <td class="py-2">{{ row.fallback }}</td>
                                </tr>
                                <tr v-if="daily.length === 0">
                                    <td
                                        colspan="6"
                                        class="py-6 text-center text-muted-foreground"
                                    >
                                        暂无记录
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <AlertTriangle class="size-5" />
                        预算告警
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="space-y-3">
                        <div
                            v-for="alert in alerts"
                            :key="`${alert.scope}:${alert.period_start}:${alert.threshold_percent}`"
                            class="rounded-md border p-3"
                        >
                            <div
                                class="flex items-center justify-between gap-3"
                            >
                                <div class="font-medium">
                                    {{
                                        alert.scope === 'site_daily'
                                            ? '日预算'
                                            : '月预算'
                                    }}
                                    {{ alert.threshold_percent }}%
                                </div>
                                <Badge variant="outline">
                                    {{ formatDate(alert.triggered_at) }}
                                </Badge>
                            </div>
                            <div class="mt-2 text-sm text-muted-foreground">
                                {{ formatNumber(alert.used_tokens) }} /
                                {{ formatNumber(alert.budget_tokens) }} Token ·
                                {{ formatCost(alert.estimated_cost) }}
                            </div>
                        </div>
                        <div
                            v-if="alerts.length === 0"
                            class="py-6 text-center text-sm text-muted-foreground"
                        >
                            暂无告警
                        </div>
                    </div>
                </CardContent>
            </Card>
        </section>

        <section class="grid gap-4 xl:grid-cols-3">
            <Card>
                <CardHeader>
                    <CardTitle>按用户</CardTitle>
                </CardHeader>
                <CardContent class="space-y-3">
                    <button
                        v-for="row in users"
                        :key="row.user_id ?? 'anonymous'"
                        type="button"
                        class="w-full rounded-md border p-3 text-left"
                        @click="filterUser(row.user_id)"
                    >
                        <div class="font-medium">{{ row.name }}</div>
                        <div class="text-xs text-muted-foreground">
                            {{ row.email ?? '无用户归属' }}
                        </div>
                        <div class="mt-2 text-sm">
                            {{ formatNumber(row.tokens) }} Token ·
                            {{ formatCost(row.cost) }}
                        </div>
                    </button>
                    <div
                        v-if="users.length === 0"
                        class="py-6 text-center text-sm text-muted-foreground"
                    >
                        暂无记录
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>按模型</CardTitle>
                </CardHeader>
                <CardContent class="space-y-3">
                    <div
                        v-for="row in models"
                        :key="`${row.provider}:${row.model}`"
                        class="rounded-md border p-3"
                    >
                        <div class="font-medium">{{ row.model }}</div>
                        <div class="text-xs text-muted-foreground">
                            {{ row.provider }}
                        </div>
                        <div class="mt-2 text-sm">
                            {{ formatNumber(row.tokens) }} Token ·
                            {{ formatCost(row.cost) }}
                        </div>
                    </div>
                    <div
                        v-if="models.length === 0"
                        class="py-6 text-center text-sm text-muted-foreground"
                    >
                        暂无记录
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>按功能</CardTitle>
                </CardHeader>
                <CardContent class="space-y-3">
                    <div
                        v-for="row in operations"
                        :key="row.operation"
                        class="rounded-md border p-3"
                    >
                        <div class="font-medium">{{ row.label }}</div>
                        <div class="text-xs text-muted-foreground">
                            {{ row.operation }}
                        </div>
                        <div class="mt-2 text-sm">
                            {{ formatNumber(row.tokens) }} Token ·
                            {{ formatCost(row.cost) }}
                        </div>
                    </div>
                    <div
                        v-if="operations.length === 0"
                        class="py-6 text-center text-sm text-muted-foreground"
                    >
                        暂无记录
                    </div>
                </CardContent>
            </Card>
        </section>

        <Card>
            <CardHeader>
                <CardTitle class="flex items-center gap-2">
                    <BadgeDollarSign class="size-5" />
                    最近调用
                </CardTitle>
            </CardHeader>
            <CardContent>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="text-left text-muted-foreground">
                            <tr class="border-b">
                                <th class="py-2 pr-3">时间</th>
                                <th class="py-2 pr-3">功能</th>
                                <th class="py-2 pr-3">用户</th>
                                <th class="py-2 pr-3">模型</th>
                                <th class="py-2 pr-3">状态</th>
                                <th class="py-2 pr-3">Token</th>
                                <th class="py-2 pr-3">金额</th>
                                <th class="py-2">诊断</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="call in recentCalls"
                                :key="call.id"
                                class="border-b align-top last:border-0"
                            >
                                <td class="py-2 pr-3 whitespace-nowrap">
                                    {{ formatDate(call.created_at) }}
                                </td>
                                <td class="py-2 pr-3">
                                    {{ call.operation_label }}
                                </td>
                                <td class="py-2 pr-3">
                                    <div>{{ call.user?.name ?? '未归属' }}</div>
                                    <div class="text-xs text-muted-foreground">
                                        {{
                                            call.user?.email ??
                                            call.training_session_id ??
                                            '—'
                                        }}
                                    </div>
                                </td>
                                <td class="py-2 pr-3">
                                    <div>{{ call.model }}</div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ call.provider }}
                                    </div>
                                </td>
                                <td class="py-2 pr-3">
                                    <Badge
                                        :variant="statusVariant(call.status)"
                                    >
                                        {{ call.status }}
                                    </Badge>
                                </td>
                                <td class="py-2 pr-3">
                                    {{ formatNumber(call.charged_tokens) }}
                                </td>
                                <td class="py-2 pr-3">
                                    {{ formatCost(call.estimated_cost) }}
                                </td>
                                <td class="py-2">
                                    <div>
                                        {{ call.duration_ms ?? '—' }} ms · 第
                                        {{ call.attempt }} 次
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        {{
                                            call.error_type ??
                                            call.fallback_type ??
                                            call.http_status ??
                                            '—'
                                        }}
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="recentCalls.length === 0">
                                <td
                                    colspan="8"
                                    class="py-6 text-center text-muted-foreground"
                                >
                                    暂无记录
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
