<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { AlertTriangle, CheckCircle2, Clock3, TrendingUp } from '@lucide/vue';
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
import { index, show } from '@/routes/admin/safety-reviews';

type ReviewSummary = {
    id: string;
    training_session_id: string;
    learner: {
        id: string;
        name: string;
        email: string;
    } | null;
    scenario: string | null;
    safety_level: string;
    status: string;
    resolution: string | null;
    reviewed_at: string | null;
    created_at: string | null;
};

type Pagination = {
    data: ReviewSummary[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

const props = defineProps<{
    reviews: Pagination;
    filters: { status?: string; date_from?: string; date_to?: string };
    statusOptions: Record<string, string>;
    stats: {
        total: number;
        pending: number;
        in_review: number;
        resolved: number;
        escalated: number;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: '安全审查',
                href: index(),
            },
        ],
    },
});

const statusSelection = computed({
    get: () => props.filters.status || 'all',
    set: (value: string) => {
        const query: Record<string, string> = {};
        if (value && value !== 'all') {
            query.status = value;
        }
        if (props.filters.date_from) {
            query.date_from = props.filters.date_from;
        }
        if (props.filters.date_to) {
            query.date_to = props.filters.date_to;
        }
        router.get(index({ query }), {}, { preserveState: false });
    },
});

const dateFromValue = computed({
    get: () => props.filters.date_from || '',
    set: (value: string) => {
        const query: Record<string, string> = {};
        if (value) {
            query.date_from = value;
        }
        if (props.filters.date_to) {
            query.date_to = props.filters.date_to;
        }
        if (props.filters.status) {
            query.status = props.filters.status;
        }
        router.get(index({ query }), {}, { preserveState: false });
    },
});

const dateToValue = computed({
    get: () => props.filters.date_to || '',
    set: (value: string) => {
        const query: Record<string, string> = {};
        if (value) {
            query.date_to = value;
        }
        if (props.filters.date_from) {
            query.date_from = props.filters.date_from;
        }
        if (props.filters.status) {
            query.status = props.filters.status;
        }
        router.get(index({ query }), {}, { preserveState: false });
    },
});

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
    if (status === 'pending_review') {
        return 'outline';
    }
    if (status === 'in_review') {
        return 'default';
    }
    if (status === 'resolved') {
        return 'secondary';
    }
    if (status === 'escalated') {
        return 'destructive';
    }
    return 'outline';
};

const safetyLevelVariant = (level: string) => {
    if (level === 'urgent') {
        return 'destructive';
    }
    if (level === 'flagged') {
        return 'outline';
    }
    return 'secondary';
};

const safetyLevelLabel = (level: string) => {
    if (level === 'urgent') {
        return '紧急';
    }
    if (level === 'flagged') {
        return '标记';
    }
    return level;
};
</script>

<template>
    <Head title="安全审查" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <Heading
            title="安全审查"
            description="查看和处理因安全分流而暂停的训练会话，记录审查状态和结论。"
        />

        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
            <div class="rounded-md border bg-card p-4">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm text-muted-foreground">全部</span>
                    <AlertTriangle class="size-4 text-muted-foreground" />
                </div>
                <p class="mt-2 text-2xl font-semibold">{{ stats.total }}</p>
            </div>
            <div class="rounded-md border bg-card p-4">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm text-muted-foreground">待审查</span>
                    <Clock3 class="size-4 text-muted-foreground" />
                </div>
                <p class="mt-2 text-2xl font-semibold">{{ stats.pending }}</p>
            </div>
            <div class="rounded-md border bg-card p-4">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm text-muted-foreground">审查中</span>
                    <AlertTriangle class="size-4 text-muted-foreground" />
                </div>
                <p class="mt-2 text-2xl font-semibold">{{ stats.in_review }}</p>
            </div>
            <div class="rounded-md border bg-card p-4">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm text-muted-foreground">已解决</span>
                    <CheckCircle2 class="size-4 text-muted-foreground" />
                </div>
                <p class="mt-2 text-2xl font-semibold">{{ stats.resolved }}</p>
            </div>
            <div class="rounded-md border bg-card p-4">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm text-muted-foreground">已升级</span>
                    <TrendingUp class="size-4 text-muted-foreground" />
                </div>
                <p class="mt-2 text-2xl font-semibold">
                    {{ stats.escalated }}
                </p>
            </div>
        </section>

        <section class="grid gap-3 border-y py-4 lg:grid-cols-[14rem_10rem_10rem_auto]">
            <div class="grid gap-2">
                <Label for="review-status">审查状态</Label>
                <Select v-model="statusSelection">
                    <SelectTrigger id="review-status">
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
                <Label for="date-from">开始日期</Label>
                <Input
                    id="date-from"
                    v-model="dateFromValue"
                    type="date"
                />
            </div>

            <div class="grid gap-2">
                <Label for="date-to">结束日期</Label>
                <Input
                    id="date-to"
                    v-model="dateToValue"
                    type="date"
                />
            </div>
        </section>

        <section class="overflow-hidden rounded-md border">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[56rem] text-sm">
                    <thead class="border-b bg-muted/40 text-left">
                        <tr>
                            <th class="px-4 py-3 font-medium">会话</th>
                            <th class="px-4 py-3 font-medium">学员</th>
                            <th class="px-4 py-3 font-medium">情境</th>
                            <th class="px-4 py-3 font-medium">安全等级</th>
                            <th class="px-4 py-3 font-medium">审查状态</th>
                            <th class="px-4 py-3 font-medium">触发时间</th>
                            <th class="px-4 py-3 text-right font-medium">操作</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr
                            v-for="review in reviews.data"
                            :key="review.id"
                            class="hover:bg-muted/20"
                        >
                            <td class="px-4 py-3">
                                <p class="font-mono text-xs">
                                    {{ review.training_session_id }}
                                </p>
                            </td>
                            <td class="px-4 py-3">
                                <template v-if="review.learner">
                                    <p class="font-medium">
                                        {{ review.learner.name }}
                                    </p>
                                    <p
                                        class="mt-1 text-xs text-muted-foreground"
                                    >
                                        {{ review.learner.email }}
                                    </p>
                                </template>
                                <template v-else>
                                    <span class="text-muted-foreground">历史匿名访客</span>
                                </template>
                            </td>
                            <td class="px-4 py-3 max-w-40">
                                <p class="truncate">
                                    {{ review.scenario ?? '—' }}
                                </p>
                            </td>
                            <td class="px-4 py-3">
                                <Badge :variant="safetyLevelVariant(review.safety_level)">
                                    {{ safetyLevelLabel(review.safety_level) }}
                                </Badge>
                            </td>
                            <td class="px-4 py-3">
                                <Badge :variant="statusVariant(review.status)">
                                    {{
                                        statusOptions[review.status] ??
                                        review.status
                                    }}
                                </Badge>
                            </td>
                            <td class="px-4 py-3 tabular-nums">
                                {{ formatDate(review.created_at) }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <Button variant="outline" size="sm" as-child>
                                    <Link :href="show(review.id)">
                                        查看详情
                                    </Link>
                                </Button>
                            </td>
                        </tr>
                        <tr v-if="reviews.data.length === 0">
                            <td
                                colspan="7"
                                class="px-4 py-12 text-center text-muted-foreground"
                            >
                                没有符合条件的安全审查记录。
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
                显示 {{ reviews.from ?? 0 }}–{{ reviews.to ?? 0 }}，共
                {{ reviews.total }} 条
            </p>
            <div class="flex items-center gap-2">
                <Button
                    v-if="reviews.prev_page_url"
                    variant="outline"
                    size="sm"
                    as-child
                >
                    <Link :href="reviews.prev_page_url" preserve-scroll>
                        上一页
                    </Link>
                </Button>
                <Button v-else variant="outline" size="sm" disabled>
                    上一页
                </Button>
                <span class="px-2 tabular-nums">
                    {{ reviews.current_page }} / {{ reviews.last_page }}
                </span>
                <Button
                    v-if="reviews.next_page_url"
                    variant="outline"
                    size="sm"
                    as-child
                >
                    <Link :href="reviews.next_page_url" preserve-scroll>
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
