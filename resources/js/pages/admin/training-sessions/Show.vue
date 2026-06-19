<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Cpu, ShieldAlert } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/admin/training-sessions';

type LlmCall = {
    id: string;
    provider: string;
    model: string;
    status: string;
    duration_ms: number | null;
    input_tokens: number | null;
    output_tokens: number | null;
    error_type: string | null;
    http_status: number | null;
    created_at: string | null;
};

type Feedback = {
    strength: string;
    improvement: string;
    rewrite_hint: string;
    suggested_response: string;
    next_step: string;
    dimensions: Record<string, number>;
};

type Report = {
    next_suggestion?: string;
};

type TrainingSessionDetail = {
    id: string;
    visitor_id: string;
    status: string;
    safety_level: string;
    topic: string;
    topic_version: number;
    scenario: string;
    scenario_description: string;
    situation_prompt: string;
    concern: string;
    goal: string;
    original_response: string;
    rewritten_response: string | null;
    feedback: Feedback | null;
    report: Report | null;
    provider: string;
    model: string;
    prompt_version: string;
    duration_ms: number | null;
    feedback_error: string | null;
    created_at: string | null;
    feedback_started_at: string | null;
    feedback_generated_at: string | null;
    completed_at: string | null;
    expires_at: string | null;
    llm_calls: LlmCall[];
};

defineProps<{
    trainingSession: TrainingSessionDetail;
    statusOptions: Record<string, string>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: '训练会话',
                href: index(),
            },
            {
                title: '会话详情',
                href: index(),
            },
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

const statusVariant = (status: string) => {
    if (status === 'completed' || status === 'feedback_ready') {
        return 'secondary';
    }

    if (status === 'feedback_failed' || status === 'safety_hold') {
        return 'destructive';
    }

    return 'outline';
};

const dimensionLabels: Record<string, string> = {
    fact_description: '事实描述',
    emotion_expression: '情绪表达',
    specific_request: '具体请求',
    tone_stability: '语气稳定',
    boundary_expression: '边界表达',
};
</script>

<template>
    <Head title="训练会话详情" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <div class="flex flex-col gap-4 lg:flex-row lg:justify-between">
            <Heading
                title="训练会话详情"
                :description="`会话 ${trainingSession.id}`"
            />
            <Button variant="outline" as-child>
                <Link :href="index()">
                    <ArrowLeft class="size-4" />
                    返回列表
                </Link>
            </Button>
        </div>

        <section class="grid gap-3 border-y py-4 md:grid-cols-2 xl:grid-cols-4">
            <div>
                <p class="text-xs text-muted-foreground">状态</p>
                <Badge
                    class="mt-2"
                    :variant="statusVariant(trainingSession.status)"
                >
                    {{
                        statusOptions[trainingSession.status] ??
                        trainingSession.status
                    }}
                </Badge>
            </div>
            <div>
                <p class="text-xs text-muted-foreground">匿名访客 ID</p>
                <p class="mt-2 font-mono text-xs break-all">
                    {{ trainingSession.visitor_id }}
                </p>
            </div>
            <div>
                <p class="text-xs text-muted-foreground">创建时间</p>
                <p class="mt-2 text-sm">
                    {{ formatDate(trainingSession.created_at) }}
                </p>
            </div>
            <div>
                <p class="text-xs text-muted-foreground">数据过期时间</p>
                <p class="mt-2 text-sm">
                    {{ formatDate(trainingSession.expires_at) }}
                </p>
            </div>
        </section>

        <section
            class="grid gap-4 lg:grid-cols-[minmax(0,1.4fr)_minmax(18rem,0.6fr)]"
        >
            <div class="space-y-4">
                <div>
                    <h2 class="text-lg font-semibold">训练输入</h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        {{ trainingSession.topic }} · v{{
                            trainingSession.topic_version
                        }}
                    </p>
                </div>

                <div class="rounded-md border p-4">
                    <p class="font-medium">{{ trainingSession.scenario }}</p>
                    <p class="mt-2 text-sm leading-6 text-muted-foreground">
                        {{ trainingSession.situation_prompt }}
                    </p>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="rounded-md border p-4">
                        <p class="text-xs text-muted-foreground">心理卡点</p>
                        <p class="mt-2 text-sm font-medium">
                            {{ trainingSession.concern }}
                        </p>
                    </div>
                    <div class="rounded-md border p-4">
                        <p class="text-xs text-muted-foreground">沟通目标</p>
                        <p class="mt-2 text-sm font-medium">
                            {{ trainingSession.goal }}
                        </p>
                    </div>
                </div>

                <div class="rounded-md border p-4">
                    <p class="text-xs text-muted-foreground">原始表达</p>
                    <p class="mt-2 text-sm leading-6 whitespace-pre-wrap">
                        {{ trainingSession.original_response }}
                    </p>
                </div>
            </div>

            <aside class="space-y-3">
                <h2 class="text-lg font-semibold">生成信息</h2>
                <dl class="divide-y rounded-md border text-sm">
                    <div class="flex justify-between gap-4 p-3">
                        <dt class="text-muted-foreground">供应商</dt>
                        <dd class="text-right">
                            {{ trainingSession.provider }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4 p-3">
                        <dt class="text-muted-foreground">模型</dt>
                        <dd class="max-w-52 text-right break-words">
                            {{ trainingSession.model }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4 p-3">
                        <dt class="text-muted-foreground">提示词版本</dt>
                        <dd>{{ trainingSession.prompt_version }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 p-3">
                        <dt class="text-muted-foreground">生成耗时</dt>
                        <dd>
                            {{
                                trainingSession.duration_ms === null
                                    ? '—'
                                    : `${trainingSession.duration_ms} ms`
                            }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4 p-3">
                        <dt class="text-muted-foreground">开始生成</dt>
                        <dd class="text-right">
                            {{
                                formatDate(trainingSession.feedback_started_at)
                            }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4 p-3">
                        <dt class="text-muted-foreground">生成完成</dt>
                        <dd class="text-right">
                            {{
                                formatDate(
                                    trainingSession.feedback_generated_at,
                                )
                            }}
                        </dd>
                    </div>
                </dl>
            </aside>
        </section>

        <section
            v-if="trainingSession.feedback_error"
            class="rounded-md border border-destructive/40 bg-destructive/5 p-4"
        >
            <div class="flex gap-3">
                <ShieldAlert class="mt-0.5 size-5 text-destructive" />
                <div>
                    <h2 class="font-semibold">反馈生成错误</h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        {{ trainingSession.feedback_error }}
                    </p>
                </div>
            </div>
        </section>

        <section v-if="trainingSession.feedback" class="space-y-4">
            <h2 class="text-lg font-semibold">AI 反馈</h2>
            <div class="grid gap-4 md:grid-cols-2">
                <div class="rounded-md border p-4">
                    <p class="text-sm font-medium">表达中的优点</p>
                    <p class="mt-2 text-sm leading-6 text-muted-foreground">
                        {{ trainingSession.feedback.strength }}
                    </p>
                </div>
                <div class="rounded-md border p-4">
                    <p class="text-sm font-medium">可以改进的地方</p>
                    <p class="mt-2 text-sm leading-6 text-muted-foreground">
                        {{ trainingSession.feedback.improvement }}
                    </p>
                </div>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                <div
                    v-for="(score, key) in trainingSession.feedback.dimensions"
                    :key="key"
                    class="rounded-md border p-3"
                >
                    <p class="text-xs text-muted-foreground">
                        {{ dimensionLabels[key] ?? key }}
                    </p>
                    <p class="mt-1 text-lg font-semibold">{{ score }}/3</p>
                </div>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <div class="rounded-md border p-4">
                    <p class="text-sm font-medium">参考表达</p>
                    <p class="mt-2 text-sm leading-6 text-muted-foreground">
                        {{ trainingSession.feedback.suggested_response }}
                    </p>
                </div>
                <div class="rounded-md border p-4">
                    <p class="text-sm font-medium">下一步建议</p>
                    <p class="mt-2 text-sm leading-6 text-muted-foreground">
                        {{ trainingSession.feedback.next_step }}
                    </p>
                </div>
            </div>
        </section>

        <section
            v-if="trainingSession.rewritten_response || trainingSession.report"
            class="space-y-4"
        >
            <h2 class="text-lg font-semibold">改写与训练报告</h2>
            <div class="grid gap-4 md:grid-cols-2">
                <div class="rounded-md border p-4">
                    <p class="text-xs text-muted-foreground">学习者改写</p>
                    <p class="mt-2 text-sm leading-6 whitespace-pre-wrap">
                        {{ trainingSession.rewritten_response ?? '—' }}
                    </p>
                </div>
                <div class="rounded-md border p-4">
                    <p class="text-xs text-muted-foreground">后续建议</p>
                    <p class="mt-2 text-sm leading-6">
                        {{ trainingSession.report?.next_suggestion ?? '—' }}
                    </p>
                </div>
            </div>
        </section>

        <section class="space-y-4">
            <div class="flex items-center gap-2">
                <Cpu class="size-5" />
                <h2 class="text-lg font-semibold">LLM 调用记录</h2>
            </div>
            <div class="overflow-hidden rounded-md border">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[54rem] text-sm">
                        <thead class="border-b bg-muted/40 text-left">
                            <tr>
                                <th class="px-4 py-3 font-medium">时间</th>
                                <th class="px-4 py-3 font-medium">状态</th>
                                <th class="px-4 py-3 font-medium">
                                    供应商 / 模型
                                </th>
                                <th class="px-4 py-3 font-medium">耗时</th>
                                <th class="px-4 py-3 font-medium">Token</th>
                                <th class="px-4 py-3 font-medium">错误</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr
                                v-for="call in trainingSession.llm_calls"
                                :key="call.id"
                            >
                                <td class="px-4 py-3">
                                    {{ formatDate(call.created_at) }}
                                </td>
                                <td class="px-4 py-3">
                                    <Badge
                                        :variant="
                                            call.status === 'succeeded'
                                                ? 'secondary'
                                                : 'destructive'
                                        "
                                    >
                                        {{
                                            call.status === 'succeeded'
                                                ? '成功'
                                                : '失败'
                                        }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3">
                                    <p>{{ call.provider }}</p>
                                    <p
                                        class="mt-1 text-xs text-muted-foreground"
                                    >
                                        {{ call.model }}
                                    </p>
                                </td>
                                <td class="px-4 py-3 tabular-nums">
                                    {{
                                        call.duration_ms === null
                                            ? '—'
                                            : `${call.duration_ms} ms`
                                    }}
                                </td>
                                <td class="px-4 py-3 tabular-nums">
                                    {{ call.input_tokens ?? '—' }} /
                                    {{ call.output_tokens ?? '—' }}
                                </td>
                                <td
                                    class="max-w-64 px-4 py-3 text-xs text-muted-foreground"
                                >
                                    {{
                                        call.error_type ??
                                        (call.http_status
                                            ? `HTTP ${call.http_status}`
                                            : '—')
                                    }}
                                </td>
                            </tr>
                            <tr v-if="trainingSession.llm_calls.length === 0">
                                <td
                                    colspan="6"
                                    class="px-4 py-10 text-center text-muted-foreground"
                                >
                                    当前会话没有 LLM 调用记录。
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</template>
