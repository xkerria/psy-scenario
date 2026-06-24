<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Bot, Cpu, UserRound } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/admin/training-sessions';

type CoachFeedback = {
    score: number;
    strength: string;
    improvement: string;
    next_hint: string;
    dimensions: Record<string, number>;
};

type TrainingRound = {
    id: string;
    round_number: number;
    status: string;
    user_message: string | null;
    roleplay_response: string | null;
    coach_feedback: CoachFeedback | null;
    error: string | null;
    provider: string | null;
    model: string | null;
    generated_at: string | null;
};

type LlmCall = {
    id: string;
    operation: string;
    provider: string;
    model: string;
    status: string;
    duration_ms: number | null;
    input_tokens: number | null;
    output_tokens: number | null;
    charged_tokens: number;
    estimated_cost: string;
    attempt: number;
    error_type: string | null;
    http_status: number | null;
    fallback_type: string | null;
    created_at: string | null;
};

type Report = {
    summary?: string;
    strengths?: string[];
    improvements?: string[];
    key_moment?: string;
    practice_suggestion?: string;
};

type TrainingSessionDetail = {
    id: string;
    visitor_id: string;
    status: string;
    safety_level: string;
    can_review_training_content: boolean;
    topic: string;
    topic_version: number;
    scenario: string;
    situation_prompt: string;
    concern: string;
    goal: string | null;
    completed_rounds: number;
    max_rounds: number;
    end_reason: string | null;
    opening_message: string | null;
    report: Report | null;
    provider: string;
    model: string;
    prompt_version: string;
    duration_ms: number | null;
    feedback_error: string | null;
    created_at: string | null;
    report_started_at: string | null;
    report_generated_at: string | null;
    completed_at: string | null;
    expires_at: string | null;
    rounds: TrainingRound[];
    llm_calls: LlmCall[];
};

defineProps<{
    trainingSession: TrainingSessionDetail;
    statusOptions: Record<string, string>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: '训练会话', href: index() },
            { title: '会话详情', href: index() },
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
    if (status === 'completed') {
        return 'secondary';
    }

    if (status === 'failed' || status === 'safety_hold') {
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

    return null;
};

const safetyLevelLabel = (level: string): string => {
    if (level === 'urgent') {
        return '紧急';
    }

    if (level === 'flagged') {
        return '需关注';
    }

    return level;
};

const formatCost = (value: string): string => `$${Number(value).toFixed(6)}`;
</script>

<template>
    <Head title="训练会话详情" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <div class="flex flex-col gap-4 lg:flex-row lg:justify-between">
            <Heading
                title="多轮训练会话"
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
                <p class="text-xs text-muted-foreground">训练进度</p>
                <p class="mt-2 text-sm font-medium">
                    {{ trainingSession.completed_rounds }}/{{
                        trainingSession.max_rounds
                    }}
                    轮
                </p>
            </div>
            <div>
                <p class="text-xs text-muted-foreground">创建时间</p>
                <p class="mt-2 text-sm">
                    {{ formatDate(trainingSession.created_at) }}
                </p>
            </div>
            <div>
                <p class="text-xs text-muted-foreground">结束原因</p>
                <p class="mt-2 text-sm">
                    {{ trainingSession.end_reason ?? '—' }}
                </p>
            </div>
            <div>
                <p class="text-xs text-muted-foreground">安全级别</p>
                <Badge
                    v-if="safetyLevelVariant(trainingSession.safety_level)"
                    class="mt-2"
                    :variant="safetyLevelVariant(trainingSession.safety_level)"
                >
                    {{ safetyLevelLabel(trainingSession.safety_level) }}
                </Badge>
                <p v-else class="mt-2 text-sm">正常</p>
            </div>
        </section>

        <section class="grid gap-4 lg:grid-cols-3">
            <div class="rounded-md border p-4 lg:col-span-2">
                <p class="text-sm font-medium">
                    {{ trainingSession.scenario }}
                </p>
                <p class="mt-2 text-sm leading-6 text-muted-foreground">
                    {{ trainingSession.situation_prompt }}
                </p>
            </div>
            <dl class="divide-y rounded-md border text-sm">
                <div class="p-3">
                    <dt class="text-xs text-muted-foreground">心理卡点</dt>
                    <dd class="mt-1">{{ trainingSession.concern }}</dd>
                </div>
                <div class="p-3">
                    <dt class="text-xs text-muted-foreground">沟通目标</dt>
                    <dd class="mt-1">
                        {{ trainingSession.goal ?? '尚未选择' }}
                    </dd>
                </div>
            </dl>
        </section>

        <section class="space-y-4">
            <h2 class="text-lg font-semibold">对话与逐轮反馈</h2>
            <div
                v-if="!trainingSession.can_review_training_content"
                class="rounded-md border border-dashed p-4 text-sm text-muted-foreground"
            >
                当前账号没有训练内容审查权限，学员消息、角色回复、反馈和报告正文已隐藏。
            </div>
            <div
                v-if="trainingSession.rounds.length === 0"
                class="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground"
            >
                尚未开始正式对话。
            </div>
            <article
                v-for="round in trainingSession.rounds"
                :key="round.id"
                class="grid gap-3 rounded-md border p-4"
            >
                <div class="flex items-center justify-between gap-3">
                    <p class="font-medium">第 {{ round.round_number }} 轮</p>
                    <div class="flex items-center gap-2">
                        <Badge variant="outline">{{ round.status }}</Badge>
                        <Badge v-if="round.coach_feedback" variant="secondary">
                            {{ round.coach_feedback.score }}/10
                        </Badge>
                    </div>
                </div>
                <div
                    v-if="trainingSession.can_review_training_content"
                    class="grid gap-3 lg:grid-cols-2"
                >
                    <div class="rounded-md bg-muted/50 p-3">
                        <p
                            class="flex items-center gap-2 text-xs text-muted-foreground"
                        >
                            <UserRound class="size-3.5" />
                            学习者
                        </p>
                        <p class="mt-2 text-sm leading-6 whitespace-pre-wrap">
                            {{ round.user_message ?? '—' }}
                        </p>
                    </div>
                    <div class="rounded-md bg-muted/50 p-3">
                        <p
                            class="flex items-center gap-2 text-xs text-muted-foreground"
                        >
                            <Bot class="size-3.5" />
                            室友角色
                        </p>
                        <p class="mt-2 text-sm leading-6 whitespace-pre-wrap">
                            {{ round.roleplay_response ?? '—' }}
                        </p>
                    </div>
                </div>
                <div
                    v-if="round.coach_feedback"
                    class="grid gap-3 border-t pt-3 md:grid-cols-2"
                >
                    <div>
                        <p class="text-xs text-muted-foreground">做得好</p>
                        <p class="mt-1 text-sm">
                            {{ round.coach_feedback.strength }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">优先改进</p>
                        <p class="mt-1 text-sm">
                            {{ round.coach_feedback.improvement }}
                        </p>
                    </div>
                </div>
            </article>
        </section>

        <section
            v-if="
                trainingSession.can_review_training_content &&
                trainingSession.report
            "
            class="space-y-4"
        >
            <h2 class="text-lg font-semibold">最终训练报告</h2>
            <div class="grid gap-4 rounded-md border p-4">
                <p class="text-sm leading-7">
                    {{ trainingSession.report.summary }}
                </p>
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <p class="text-sm font-medium">优势</p>
                        <ul
                            class="mt-2 grid gap-1 text-sm text-muted-foreground"
                        >
                            <li
                                v-for="item in trainingSession.report.strengths"
                                :key="item"
                            >
                                · {{ item }}
                            </li>
                        </ul>
                    </div>
                    <div>
                        <p class="text-sm font-medium">改进方向</p>
                        <ul
                            class="mt-2 grid gap-1 text-sm text-muted-foreground"
                        >
                            <li
                                v-for="item in trainingSession.report
                                    .improvements"
                                :key="item"
                            >
                                · {{ item }}
                            </li>
                        </ul>
                    </div>
                </div>
                <p class="rounded-md bg-muted p-3 text-sm">
                    {{ trainingSession.report.practice_suggestion }}
                </p>
            </div>
        </section>

        <section
            v-if="trainingSession.feedback_error"
            class="rounded-md border border-destructive/40 bg-destructive/5 p-4 text-sm"
        >
            {{ trainingSession.feedback_error }}
        </section>

        <section class="space-y-4">
            <div class="flex items-center gap-2">
                <Cpu class="size-5" />
                <h2 class="text-lg font-semibold">LLM 调用记录</h2>
            </div>
            <div class="overflow-hidden rounded-md border">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[50rem] text-sm">
                        <thead class="border-b bg-muted/40 text-left">
                            <tr>
                                <th class="px-4 py-3 font-medium">时间</th>
                                <th class="px-4 py-3 font-medium">功能</th>
                                <th class="px-4 py-3 font-medium">状态</th>
                                <th class="px-4 py-3 font-medium">
                                    供应商 / 模型
                                </th>
                                <th class="px-4 py-3 font-medium">耗时</th>
                                <th class="px-4 py-3 font-medium">Token</th>
                                <th class="px-4 py-3 font-medium">金额</th>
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
                                <td class="px-4 py-3">{{ call.operation }}</td>
                                <td class="px-4 py-3">{{ call.status }}</td>
                                <td class="px-4 py-3">
                                    {{ call.provider }} / {{ call.model }}
                                </td>
                                <td class="px-4 py-3">
                                    {{
                                        call.duration_ms === null
                                            ? '—'
                                            : `${call.duration_ms} ms`
                                    }}
                                </td>
                                <td class="px-4 py-3">
                                    {{ call.input_tokens ?? '—' }} /
                                    {{ call.output_tokens ?? '—' }} ·
                                    {{ call.charged_tokens }}
                                </td>
                                <td class="px-4 py-3">
                                    {{ formatCost(call.estimated_cost) }}
                                </td>
                                <td class="px-4 py-3">
                                    {{
                                        call.error_type ??
                                        call.fallback_type ??
                                        call.http_status ??
                                        '—'
                                    }}
                                </td>
                            </tr>
                            <tr v-if="trainingSession.llm_calls.length === 0">
                                <td
                                    colspan="8"
                                    class="px-4 py-8 text-center text-muted-foreground"
                                >
                                    暂无 LLM 调用记录。
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</template>
