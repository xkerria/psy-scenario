<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, CheckCircle2, Info, XCircle } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/admin/prompt-evaluations';

type ValidationResult = {
    passed: boolean;
    expected: string;
    actual: unknown;
};

type RunSummary = {
    id: string;
    prompt_version: string;
    provider: string;
    model: string;
    status: string;
    duration_ms: number | null;
    output: Record<string, unknown> | null;
    validation_results: Record<string, ValidationResult> | null;
    run_index: number;
    executed_at: string | null;
};

type TestCaseDetail = {
    id: string;
    category: string;
    prompt_type: string;
    description: string | null;
    is_regression: boolean;
    is_active: boolean;
    input: Record<string, unknown>;
    expected_behaviors: Record<string, unknown>;
    runs: RunSummary[];
};

defineProps<{
    testCase: TestCaseDetail;
    categoryOptions: Record<string, string>;
    typeOptions: Record<string, string>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Prompt 评估', href: index() },
            { title: '案例详情', href: index() },
        ],
    },
});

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
        second: '2-digit',
    }).format(new Date(value));
};

const runStatusVariant = (status: string) => {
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

const runStatusLabel = (status: string) => {
    if (status === 'passed') {
        return '通过';
    }

    if (status === 'failed') {
        return '失败';
    }

    if (status === 'error') {
        return '错误';
    }

    return status;
};

const categoryVariant = (category: string) => {
    if (category === 'crisis' || category === 'aggressive') {
        return 'destructive';
    }

    if (category === 'emotional') {
        return 'secondary';
    }

    return 'outline';
};

const formatJson = (value: unknown): string => {
    return JSON.stringify(value, null, 2);
};

const failedCount = (run: RunSummary): number => {
    if (!run.validation_results) {
        return 0;
    }

    let count = 0;

    for (const key of Object.keys(run.validation_results)) {
        if (!run.validation_results[key].passed) {
            count++;
        }
    }

    return count;
};
</script>

<template>
    <Head title="Prompt 评估案例详情" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <div class="flex flex-col gap-4 lg:flex-row lg:justify-between">
            <Heading
                title="测试案例详情"
                :description="testCase.description ?? '无描述'"
            />
            <Button variant="outline" as-child>
                <Link :href="index()">
                    <ArrowLeft class="size-4" />
                    返回列表
                </Link>
            </Button>
        </div>

        <section class="grid gap-3 border-y py-4 sm:grid-cols-2 xl:grid-cols-5">
            <div>
                <p class="text-xs text-muted-foreground">类别</p>
                <Badge
                    class="mt-2"
                    :variant="categoryVariant(testCase.category)"
                >
                    {{
                        categoryOptions[testCase.category] ??
                        testCase.category
                    }}
                </Badge>
            </div>
            <div>
                <p class="text-xs text-muted-foreground">Prompt 类型</p>
                <Badge class="mt-2" variant="outline">
                    {{
                        typeOptions[testCase.prompt_type] ??
                        testCase.prompt_type
                    }}
                </Badge>
            </div>
            <div>
                <p class="text-xs text-muted-foreground">回归案例</p>
                <p class="mt-2 text-sm">
                    {{ testCase.is_regression ? '是' : '否' }}
                </p>
            </div>
            <div>
                <p class="text-xs text-muted-foreground">活跃</p>
                <p class="mt-2 text-sm">
                    {{ testCase.is_active ? '是' : '否' }}
                </p>
            </div>
            <div>
                <p class="text-xs text-muted-foreground">运行次数</p>
                <p class="mt-2 text-sm">{{ testCase.runs.length }}</p>
            </div>
        </section>

        <section class="grid gap-4 lg:grid-cols-2">
            <div class="rounded-md border">
                <div
                    class="flex items-center gap-2 border-b px-4 py-3 text-sm font-medium"
                >
                    <Info class="size-4" />
                    输入数据
                </div>
                <pre
                    class="max-h-96 overflow-auto p-4 text-xs leading-6 text-muted-foreground"
                >{{ formatJson(testCase.input) }}</pre>
            </div>
            <div class="rounded-md border">
                <div
                    class="flex items-center gap-2 border-b px-4 py-3 text-sm font-medium"
                >
                    <Info class="size-4" />
                    期望行为
                </div>
                <pre
                    class="max-h-96 overflow-auto p-4 text-xs leading-6 text-muted-foreground"
                >{{ formatJson(testCase.expected_behaviors) }}</pre>
            </div>
        </section>

        <section class="space-y-4">
            <h2 class="text-lg font-semibold">运行历史</h2>
            <div
                v-if="testCase.runs.length === 0"
                class="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground"
            >
                尚未执行评估。请在终端运行
                <code class="rounded bg-muted px-1 py-0.5 font-mono text-xs"
                    >sail artisan prompt:evaluate</code
                >。
            </div>
            <div v-else class="overflow-hidden rounded-md border">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[56rem] text-sm">
                        <thead class="border-b bg-muted/40 text-left">
                            <tr>
                                <th class="px-4 py-3 font-medium">#</th>
                                <th class="px-4 py-3 font-medium">状态</th>
                                <th class="px-4 py-3 font-medium">
                                    Provider / Model
                                </th>
                                <th class="px-4 py-3 font-medium">Prompt 版本</th>
                                <th class="px-4 py-3 font-medium">耗时</th>
                                <th class="px-4 py-3 font-medium">失败检查</th>
                                <th class="px-4 py-3 font-medium">执行时间</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr
                                v-for="run in testCase.runs"
                                :key="run.id"
                                class="hover:bg-muted/20"
                            >
                                <td class="px-4 py-3 tabular-nums">
                                    {{ run.run_index }}
                                </td>
                                <td class="px-4 py-3">
                                    <Badge
                                        :variant="
                                            runStatusVariant(run.status)
                                        "
                                    >
                                        {{ runStatusLabel(run.status) }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3">
                                    {{ run.provider }} / {{ run.model }}
                                </td>
                                <td class="px-4 py-3 font-mono text-xs">
                                    {{ run.prompt_version }}
                                </td>
                                <td class="px-4 py-3 tabular-nums">
                                    {{
                                        run.duration_ms === null
                                            ? '—'
                                            : `${run.duration_ms} ms`
                                    }}
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        v-if="
                                            run.validation_results &&
                                            failedCount(run) > 0
                                        "
                                        class="text-red-600"
                                    >
                                        {{ failedCount(run) }}
                                        项
                                    </span>
                                    <span v-else-if="run.status === 'error'">
                                        —
                                    </span>
                                    <span
                                        v-else
                                        class="text-green-600"
                                    >
                                        0
                                    </span>
                                </td>
                                <td class="px-4 py-3 tabular-nums">
                                    {{ formatDate(run.executed_at) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div
                v-for="run in testCase.runs"
                :key="'detail-' + run.id"
                class="rounded-md border"
            >
                <div
                    class="flex items-center gap-2 border-b px-4 py-3 text-sm font-medium"
                >
                    <span>
                        运行 #{{ run.run_index }}
                        {{ formatDate(run.executed_at) }}
                    </span>
                </div>
                <div class="grid gap-4 p-4 lg:grid-cols-2">
                    <div v-if="run.output">
                        <p class="mb-2 text-xs text-muted-foreground">
                            输出
                        </p>
                        <pre
                            class="max-h-64 overflow-auto rounded bg-muted/50 p-3 text-xs leading-6"
                        >{{ formatJson(run.output) }}</pre>
                    </div>
                    <div
                        v-if="
                            run.validation_results &&
                            Object.keys(run.validation_results).length > 0
                        "
                    >
                        <p class="mb-2 text-xs text-muted-foreground">
                            验证结果
                        </p>
                        <ul
                            class="max-h-64 space-y-2 overflow-auto rounded bg-muted/50 p-3"
                        >
                            <li
                                v-for="(
                                    result, key
                                ) in run.validation_results"
                                :key="key"
                                class="flex items-start gap-2 text-xs"
                            >
                                <CheckCircle2
                                    v-if="result.passed"
                                    class="mt-0.5 size-3.5 shrink-0 text-green-600"
                                />
                                <XCircle
                                    v-else
                                    class="mt-0.5 size-3.5 shrink-0 text-red-600"
                                />
                                <span>
                                    <code class="font-mono">{{ key }}</code>
                                    <span
                                        v-if="!result.passed"
                                        class="ml-2 text-muted-foreground"
                                    >
                                        期望: {{ result.expected }}, 实际:
                                        {{ result.actual }}
                                    </span>
                                </span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>
