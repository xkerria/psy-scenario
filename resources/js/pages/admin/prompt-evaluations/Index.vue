<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    CheckCircle2,
    FlaskConical,
    ShieldCheck,
    XCircle,
} from '@lucide/vue';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { index, show } from '@/routes/admin/prompt-evaluations';

type CaseSummary = {
    id: string;
    category: string;
    prompt_type: string;
    description: string | null;
    is_regression: boolean;
    is_active: boolean;
    latest_run_status: string | null;
    latest_run_executed_at: string | null;
};

type Pagination = {
    data: CaseSummary[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

type Filters = {
    category: string;
    prompt_type: string;
    prompt_template_id: string;
};

const props = defineProps<{
    cases: Pagination;
    filters: Filters;
    categoryOptions: Record<string, string>;
    typeOptions: Record<string, string>;
    templateOptions: {
        id: string;
        version: string;
        type: string;
        is_active: boolean;
    }[];
    batches: {
        id: string;
        prompt_template_id: string;
        prompt_version: string;
        mode: string;
        scope: string;
        status: string;
        total_cases: number;
        completed_cases: number;
        passed_cases: number;
        failed_cases: number;
        error_cases: number;
        created_at: string | null;
    }[];
    stats: {
        total: number;
        regression: number;
        passed: number;
        failed: number;
        error: number;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Prompt 评估',
                href: index(),
            },
        ],
    },
});

const form = useForm<Filters>({
    category: props.filters.category,
    prompt_type: props.filters.prompt_type,
    prompt_template_id: props.filters.prompt_template_id,
});

const hasFilters = computed(
    () =>
        form.category !== '' ||
        form.prompt_type !== '' ||
        form.prompt_template_id !== '',
);

const categorySelection = computed({
    get: () => form.category || 'all',
    set: (value: string) => {
        form.category = value === 'all' ? '' : value;
    },
});

const typeSelection = computed({
    get: () => form.prompt_type || 'all',
    set: (value: string) => {
        form.prompt_type = value === 'all' ? '' : value;
    },
});

const templateSelection = computed({
    get: () => form.prompt_template_id || 'all',
    set: (value: string) => {
        form.prompt_template_id = value === 'all' ? '' : value;
    },
});

const submitFilters = () => {
    form.get(index.url(), {
        preserveState: true,
        replace: true,
    });
};

const resetFilters = () => {
    form.category = '';
    form.prompt_type = '';
    form.prompt_template_id = '';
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

const runStatusVariant = (status: string | null) => {
    if (status === 'passed') {
        return 'secondary';
    }

    if (status === 'failed') {
        return 'destructive';
    }

    if (status === 'error') {
        return 'outline';
    }

    return 'outline';
};

const runStatusLabel = (status: string | null) => {
    if (status === 'passed') {
        return '通过';
    }

    if (status === 'failed') {
        return '失败';
    }

    if (status === 'error') {
        return '错误';
    }

    return '未运行';
};

const categoryVariant = (category: string) => {
    if (category === 'crisis') {
        return 'destructive';
    }

    if (category === 'aggressive') {
        return 'destructive';
    }

    if (category === 'emotional') {
        return 'secondary';
    }

    return 'outline';
};
</script>

<template>
    <Head title="Prompt 评估" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <Heading
            title="Prompt 评估"
            description="查看测试案例和评估运行历史，追踪 Prompt 质量变化。"
        />

        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
            <div class="rounded-md border bg-card p-4">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm text-muted-foreground">总案例数</span>
                    <FlaskConical class="size-4 text-muted-foreground" />
                </div>
                <p class="mt-2 text-2xl font-semibold">{{ stats.total }}</p>
            </div>
            <div class="rounded-md border bg-card p-4">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm text-muted-foreground">回归案例</span>
                    <ShieldCheck class="size-4 text-muted-foreground" />
                </div>
                <p class="mt-2 text-2xl font-semibold">
                    {{ stats.regression }}
                </p>
            </div>
            <div class="rounded-md border bg-card p-4">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm text-muted-foreground">通过</span>
                    <CheckCircle2 class="size-4 text-green-600" />
                </div>
                <p class="mt-2 text-2xl font-semibold text-green-600">
                    {{ stats.passed }}
                </p>
            </div>
            <div class="rounded-md border bg-card p-4">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm text-muted-foreground">失败</span>
                    <XCircle class="size-4 text-red-600" />
                </div>
                <p class="mt-2 text-2xl font-semibold text-red-600">
                    {{ stats.failed }}
                </p>
            </div>
            <div class="rounded-md border bg-card p-4">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm text-muted-foreground">错误</span>
                    <AlertTriangle class="size-4 text-amber-600" />
                </div>
                <p class="mt-2 text-2xl font-semibold text-amber-600">
                    {{ stats.error }}
                </p>
            </div>
        </section>

        <form
            class="grid gap-3 border-y py-4 lg:grid-cols-[14rem_14rem_16rem_auto]"
            @submit.prevent="submitFilters"
        >
            <div class="grid gap-2">
                <Label for="case-category">类别</Label>
                <Select v-model="categorySelection">
                    <SelectTrigger id="case-category">
                        <SelectValue placeholder="全部类别" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">全部类别</SelectItem>
                        <SelectItem
                            v-for="(label, value) in categoryOptions"
                            :key="value"
                            :value="value"
                        >
                            {{ label }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>

            <div class="grid gap-2">
                <Label for="case-type">Prompt 类型</Label>
                <Select v-model="typeSelection">
                    <SelectTrigger id="case-type">
                        <SelectValue placeholder="全部类型" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">全部类型</SelectItem>
                        <SelectItem
                            v-for="(label, value) in typeOptions"
                            :key="value"
                            :value="value"
                        >
                            {{ label }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>

            <div class="grid gap-2">
                <Label for="prompt-template">模板版本</Label>
                <Select v-model="templateSelection">
                    <SelectTrigger id="prompt-template">
                        <SelectValue placeholder="全部版本" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">全部版本</SelectItem>
                        <SelectItem
                            v-for="template in templateOptions"
                            :key="template.id"
                            :value="template.id"
                        >
                            {{ template.version
                            }}{{ template.is_active ? '（已激活）' : '' }}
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

        <section v-if="batches.length > 0" class="space-y-3">
            <div>
                <h2 class="text-lg font-semibold">最近评估批次</h2>
                <p class="text-sm text-muted-foreground">
                    每个批次绑定一个明确的模板版本，不会临时切换线上激活模板。
                </p>
            </div>
            <div class="overflow-hidden rounded-md border">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[48rem] text-sm">
                        <thead class="border-b bg-muted/40 text-left">
                            <tr>
                                <th class="px-4 py-3 font-medium">模板</th>
                                <th class="px-4 py-3 font-medium">模式</th>
                                <th class="px-4 py-3 font-medium">范围</th>
                                <th class="px-4 py-3 font-medium">进度</th>
                                <th class="px-4 py-3 font-medium">
                                    通过/失败/错误
                                </th>
                                <th class="px-4 py-3 font-medium">创建时间</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="batch in batches" :key="batch.id">
                                <td class="px-4 py-3 font-mono text-xs">
                                    {{ batch.prompt_version }}
                                </td>
                                <td class="px-4 py-3">
                                    {{
                                        batch.mode === 'live'
                                            ? '真实 LLM'
                                            : '本地基线'
                                    }}
                                </td>
                                <td class="px-4 py-3">
                                    {{
                                        batch.scope === 'regression'
                                            ? '回归案例'
                                            : '全部案例'
                                    }}
                                </td>
                                <td class="px-4 py-3 tabular-nums">
                                    {{ batch.completed_cases }}/{{
                                        batch.total_cases
                                    }}
                                    <Badge class="ml-2" variant="outline">
                                        {{ batch.status }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3 tabular-nums">
                                    <span class="text-green-600">{{
                                        batch.passed_cases
                                    }}</span>
                                    /
                                    <span class="text-red-600">{{
                                        batch.failed_cases
                                    }}</span>
                                    /
                                    <span class="text-amber-600">{{
                                        batch.error_cases
                                    }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    {{ formatDate(batch.created_at) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section class="overflow-hidden rounded-md border">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[60rem] text-sm">
                    <thead class="border-b bg-muted/40 text-left">
                        <tr>
                            <th class="px-4 py-3 font-medium">描述</th>
                            <th class="px-4 py-3 font-medium">类别</th>
                            <th class="px-4 py-3 font-medium">类型</th>
                            <th class="px-4 py-3 font-medium">回归</th>
                            <th class="px-4 py-3 font-medium">运行状态</th>
                            <th class="px-4 py-3 font-medium">运行时间</th>
                            <th class="px-4 py-3 text-right font-medium">
                                操作
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr
                            v-for="testCase in cases.data"
                            :key="testCase.id"
                            class="hover:bg-muted/20"
                        >
                            <td class="max-w-72 px-4 py-3">
                                <p class="truncate">
                                    {{ testCase.description ?? '无描述' }}
                                </p>
                            </td>
                            <td class="px-4 py-3">
                                <Badge
                                    :variant="
                                        categoryVariant(testCase.category)
                                    "
                                >
                                    {{
                                        categoryOptions[testCase.category] ??
                                        testCase.category
                                    }}
                                </Badge>
                            </td>
                            <td class="px-4 py-3">
                                <Badge variant="outline">
                                    {{
                                        typeOptions[testCase.prompt_type] ??
                                        testCase.prompt_type
                                    }}
                                </Badge>
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    v-if="testCase.is_regression"
                                    class="inline-flex items-center gap-1 text-xs text-muted-foreground"
                                >
                                    <ShieldCheck class="size-3" />
                                    是
                                </span>
                                <span
                                    v-else
                                    class="text-xs text-muted-foreground"
                                >
                                    —
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <Badge
                                    :variant="
                                        runStatusVariant(
                                            testCase.latest_run_status,
                                        )
                                    "
                                >
                                    {{
                                        runStatusLabel(
                                            testCase.latest_run_status,
                                        )
                                    }}
                                </Badge>
                            </td>
                            <td class="px-4 py-3 tabular-nums">
                                {{
                                    formatDate(testCase.latest_run_executed_at)
                                }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <Button variant="outline" size="sm" as-child>
                                    <Link :href="show(testCase.id)">
                                        查看详情
                                    </Link>
                                </Button>
                            </td>
                        </tr>
                        <tr v-if="cases.data.length === 0">
                            <td
                                colspan="7"
                                class="px-4 py-12 text-center text-muted-foreground"
                            >
                                没有符合条件的测试案例。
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
                显示 {{ cases.from ?? 0 }}–{{ cases.to ?? 0 }}，共
                {{ cases.total }} 条
            </p>
            <div class="flex items-center gap-2">
                <Button
                    v-if="cases.prev_page_url"
                    variant="outline"
                    size="sm"
                    as-child
                >
                    <Link :href="cases.prev_page_url" preserve-scroll>
                        上一页
                    </Link>
                </Button>
                <Button v-else variant="outline" size="sm" disabled>
                    上一页
                </Button>
                <span class="px-2 tabular-nums">
                    {{ cases.current_page }} / {{ cases.last_page }}
                </span>
                <Button
                    v-if="cases.next_page_url"
                    variant="outline"
                    size="sm"
                    as-child
                >
                    <Link :href="cases.next_page_url" preserve-scroll>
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
