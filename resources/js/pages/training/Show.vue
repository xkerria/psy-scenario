<script setup lang="ts">
import { Head, Link, useForm, usePage, usePoll } from '@inertiajs/vue3';
import { BrainCircuit, CircleAlert, LoaderCircle } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { index } from '@/routes/training';
import { update } from '@/routes/training/sessions';

type Feedback = {
    safety_level: string;
    strength: string;
    improvement: string;
    rewrite_hint: string;
    suggested_response: string;
    next_step: string;
    source_notice?: string;
    dimensions: Record<string, number>;
};

type Report = {
    title: string;
    topic: string;
    scenario: string;
    concern: string;
    goal: string;
    original_response: string;
    feedback_summary: {
        strength: string;
        improvement: string;
    };
    rewritten_response: string;
    improvements: string[];
    suggested_response: string;
    next_suggestion: string;
};

type TrainingSession = {
    id: string;
    status:
        | 'processing'
        | 'feedback_ready'
        | 'feedback_failed'
        | 'safety_hold'
        | 'completed';
    safety_level: string;
    topic: {
        title: string;
        version: number;
    };
    scenario: {
        title: string;
        description: string;
        situation_prompt: string;
    };
    concern_label: string;
    goal_label: string;
    original_response: string;
    rewritten_response: string | null;
    feedback: Feedback | null;
    report: Report | null;
    feedback_provider: string;
    feedback_model: string;
    prompt_version: string;
    feedback_error: string | null;
    feedback_started_at: string | null;
    feedback_generated_at: string | null;
};

const props = defineProps<{
    trainingSession: TrainingSession;
}>();

const page = usePage();
const copied = ref(false);

const form = useForm({
    rewritten_response: props.trainingSession.rewritten_response ?? '',
});

const { start: startPolling, stop: stopPolling } = usePoll(
    1500,
    {
        only: ['trainingSession'],
    },
    {
        autoStart: false,
        mode: 'rest',
    },
);

watch(
    () => props.trainingSession.status,
    (status) => {
        if (status === 'processing') {
            startPolling();

            return;
        }

        stopPolling();
    },
    { immediate: true },
);

const deleteToken = computed(() => {
    const flash = page.props.flash as { deleteToken?: string | null };

    return flash.deleteToken;
});

const dimensionLabels: Record<string, string> = {
    fact_description: '事实描述',
    emotion_expression: '情绪表达',
    specific_request: '具体请求',
    tone_stability: '语气稳定',
    boundary_expression: '边界表达',
};

const reportText = computed(() => {
    const report = props.trainingSession.report;

    if (!report) {
        return '';
    }

    return [
        report.title,
        `训练主题：${report.topic}`,
        `具体情境：${report.scenario}`,
        `心理卡点：${report.concern}`,
        `沟通目标：${report.goal}`,
        '',
        `初始表达：${report.original_response}`,
        `反馈：${report.feedback_summary.improvement}`,
        `改写表达：${report.rewritten_response}`,
        '',
        `本次提升：${report.improvements.join('；')}`,
        `建议继续训练：${report.next_suggestion}`,
    ].join('\n');
});

function submitRewrite() {
    form.submit(update(props.trainingSession.id));
}

async function copyReport() {
    await navigator.clipboard.writeText(reportText.value);
    copied.value = true;
}
</script>

<template>
    <Head title="训练反馈" />

    <main
        class="min-h-screen bg-[#f8f7f4] px-4 py-8 text-[#1b1b18] sm:px-6 lg:px-8 dark:bg-[#0a0a0a] dark:text-[#EDEDEC]"
    >
        <div class="mx-auto grid max-w-5xl gap-6">
            <header
                class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex flex-col gap-2">
                    <Badge class="w-fit"
                        >训练会话 {{ trainingSession.id }}</Badge
                    >
                    <h1 class="text-3xl font-semibold tracking-tight">
                        {{ trainingSession.topic.title }}
                    </h1>
                    <p class="text-muted-foreground">
                        {{ trainingSession.scenario.title }} ·
                        {{ trainingSession.goal_label }}
                    </p>
                </div>
                <Button variant="outline" as-child>
                    <Link :href="index()">重新开始</Link>
                </Button>
            </header>

            <Card v-if="deleteToken">
                <CardHeader>
                    <CardTitle>本次匿名删除码</CardTitle>
                    <CardDescription>
                        仅本次页面展示。后续增加删除入口时，会用它验证删除权限。
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <code
                        class="rounded-md bg-muted px-3 py-2 text-sm break-all"
                    >
                        {{ deleteToken }}
                    </code>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>训练情境</CardTitle>
                    <CardDescription>{{
                        trainingSession.scenario.description
                    }}</CardDescription>
                </CardHeader>
                <CardContent class="grid gap-4">
                    <p class="rounded-lg bg-muted p-4 text-sm leading-6">
                        {{ trainingSession.scenario.situation_prompt }}
                    </p>
                    <div class="grid gap-3 text-sm sm:grid-cols-2">
                        <div class="rounded-lg border p-3">
                            <span class="text-muted-foreground">心理卡点</span>
                            <p class="font-medium">
                                {{ trainingSession.concern_label }}
                            </p>
                        </div>
                        <div class="rounded-lg border p-3">
                            <span class="text-muted-foreground">沟通目标</span>
                            <p class="font-medium">
                                {{ trainingSession.goal_label }}
                            </p>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <Card
                v-if="trainingSession.status === 'safety_hold'"
                class="border-destructive/50"
            >
                <CardHeader>
                    <CardTitle>当前内容超出训练范围</CardTitle>
                    <CardDescription>
                        本工具不处理危机干预，也不提供心理诊断。
                    </CardDescription>
                </CardHeader>
                <CardContent class="grid gap-4 text-sm leading-6">
                    <p>
                        如果你或身边的人正处于危险中，请立即联系身边可信任的人、辅导员、心理中心或当地紧急服务。
                    </p>
                    <p class="rounded-lg bg-muted p-4">
                        你的原始输入：{{ trainingSession.original_response }}
                    </p>
                </CardContent>
            </Card>

            <Card
                v-else-if="trainingSession.status === 'processing'"
                class="overflow-hidden"
            >
                <CardHeader>
                    <div class="flex items-start gap-3">
                        <div
                            class="grid size-10 shrink-0 place-items-center rounded-md bg-primary/10 text-primary"
                        >
                            <BrainCircuit class="size-5" />
                        </div>
                        <div>
                            <CardTitle>AI 正在分析你的表达</CardTitle>
                            <CardDescription class="mt-1">
                                正在结合情境、心理卡点和沟通目标生成反馈，通常需要几秒钟。本页面会自动更新。
                            </CardDescription>
                        </div>
                    </div>
                </CardHeader>
                <CardContent class="grid gap-5">
                    <div
                        class="flex items-center gap-3 rounded-md border bg-muted/30 p-4 text-sm"
                    >
                        <LoaderCircle
                            class="size-5 animate-spin text-primary"
                        />
                        <span>正在评估事实、感受、请求、语气和边界表达…</span>
                    </div>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="space-y-3 rounded-md border p-4">
                            <Skeleton class="h-4 w-28" />
                            <Skeleton class="h-3 w-full" />
                            <Skeleton class="h-3 w-5/6" />
                        </div>
                        <div class="space-y-3 rounded-md border p-4">
                            <Skeleton class="h-4 w-32" />
                            <Skeleton class="h-3 w-full" />
                            <Skeleton class="h-3 w-3/4" />
                        </div>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        你可以暂时切换到其他页面；返回本会话后仍会继续显示生成结果。
                    </p>
                </CardContent>
            </Card>

            <Card
                v-else-if="trainingSession.status === 'feedback_failed'"
                class="border-destructive/50"
            >
                <CardHeader>
                    <div class="flex items-start gap-3">
                        <CircleAlert class="mt-0.5 size-5 text-destructive" />
                        <div>
                            <CardTitle>本次反馈生成失败</CardTitle>
                            <CardDescription class="mt-1">
                                {{
                                    trainingSession.feedback_error ??
                                    'AI 服务暂时不可用，请稍后重新开始训练。'
                                }}
                            </CardDescription>
                        </div>
                    </div>
                </CardHeader>
                <CardContent>
                    <Button as-child>
                        <Link :href="index()">重新开始训练</Link>
                    </Button>
                </CardContent>
            </Card>

            <template v-else>
                <Card>
                    <CardHeader>
                        <CardTitle>AI 沟通训练反馈</CardTitle>
                        <CardDescription>
                            由 {{ trainingSession.feedback_provider }} /
                            {{ trainingSession.feedback_model }}
                            生成，提示词版本
                            {{ trainingSession.prompt_version }}。
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="grid gap-5">
                        <p
                            v-if="trainingSession.feedback?.source_notice"
                            class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-100"
                        >
                            {{ trainingSession.feedback.source_notice }}
                        </p>

                        <div class="rounded-lg bg-muted p-4 text-sm leading-6">
                            <p class="font-medium">你的原始表达</p>
                            <p class="mt-2">
                                {{ trainingSession.original_response }}
                            </p>
                        </div>

                        <div v-if="trainingSession.feedback" class="grid gap-4">
                            <div class="grid gap-4 md:grid-cols-2">
                                <div class="rounded-lg border p-4">
                                    <p class="text-sm font-medium">
                                        表达中的优点
                                    </p>
                                    <p
                                        class="mt-2 text-sm text-muted-foreground"
                                    >
                                        {{ trainingSession.feedback.strength }}
                                    </p>
                                </div>
                                <div class="rounded-lg border p-4">
                                    <p class="text-sm font-medium">
                                        可以改进的地方
                                    </p>
                                    <p
                                        class="mt-2 text-sm text-muted-foreground"
                                    >
                                        {{
                                            trainingSession.feedback.improvement
                                        }}
                                    </p>
                                </div>
                            </div>

                            <div
                                class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5"
                            >
                                <div
                                    v-for="(score, key) in trainingSession
                                        .feedback.dimensions"
                                    :key="key"
                                    class="rounded-lg border p-3"
                                >
                                    <p class="text-xs text-muted-foreground">
                                        {{ dimensionLabels[key] ?? key }}
                                    </p>
                                    <p class="mt-1 text-lg font-semibold">
                                        {{ score }}/3
                                    </p>
                                </div>
                            </div>

                            <div
                                class="rounded-lg border border-primary/30 bg-primary/5 p-4 text-sm"
                            >
                                {{ trainingSession.feedback.rewrite_hint }}
                            </div>

                            <div class="grid gap-4 md:grid-cols-2">
                                <div class="rounded-lg border p-4">
                                    <p class="text-sm font-medium">参考表达</p>
                                    <p
                                        class="mt-2 text-sm leading-6 text-muted-foreground"
                                    >
                                        {{
                                            trainingSession.feedback
                                                .suggested_response
                                        }}
                                    </p>
                                </div>
                                <div class="rounded-lg border p-4">
                                    <p class="text-sm font-medium">
                                        对方没有配合时
                                    </p>
                                    <p
                                        class="mt-2 text-sm leading-6 text-muted-foreground"
                                    >
                                        {{ trainingSession.feedback.next_step }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card v-if="trainingSession.status !== 'completed'">
                    <CardHeader>
                        <CardTitle>尝试改写</CardTitle>
                        <CardDescription>
                            用“事实 + 感受 + 具体请求”的方式重新说一遍。
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form
                            class="grid gap-4"
                            @submit.prevent="submitRewrite"
                        >
                            <textarea
                                v-model="form.rewritten_response"
                                class="min-h-32 rounded-lg border bg-background p-3 text-sm shadow-xs transition outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                                maxlength="500"
                                placeholder="这几天晚上十二点以后，我听到键盘声和说话声，会很难睡着。我们能不能十二点以后尽量小声一点？"
                            />
                            <div
                                class="flex items-center justify-between text-xs text-muted-foreground"
                            >
                                <InputError
                                    :message="form.errors.rewritten_response"
                                />
                                <span
                                    >{{
                                        form.rewritten_response.length
                                    }}/500</span
                                >
                            </div>
                            <Button
                                class="w-fit"
                                type="submit"
                                :disabled="form.processing"
                            >
                                {{
                                    form.processing
                                        ? '生成报告中...'
                                        : '生成训练报告'
                                }}
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <Card v-if="trainingSession.report">
                    <CardHeader>
                        <CardTitle>{{
                            trainingSession.report.title
                        }}</CardTitle>
                        <CardDescription>
                            报告整理了本次 AI
                            反馈和你的改写，便于复盘与继续练习。
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="grid gap-4 text-sm leading-6">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="rounded-lg border p-3">
                                <span class="text-muted-foreground"
                                    >初始表达</span
                                >
                                <p class="mt-1">
                                    {{
                                        trainingSession.report.original_response
                                    }}
                                </p>
                            </div>
                            <div class="rounded-lg border p-3">
                                <span class="text-muted-foreground"
                                    >改写表达</span
                                >
                                <p class="mt-1">
                                    {{
                                        trainingSession.report
                                            .rewritten_response
                                    }}
                                </p>
                            </div>
                        </div>
                        <div>
                            <p class="font-medium">本次提升</p>
                            <ul class="mt-2 grid gap-2 sm:grid-cols-2">
                                <li
                                    v-for="item in trainingSession.report
                                        .improvements"
                                    :key="item"
                                    class="rounded-lg bg-muted px-3 py-2"
                                >
                                    {{ item }}
                                </li>
                            </ul>
                        </div>
                        <p class="rounded-lg border p-4">
                            {{ trainingSession.report.next_suggestion }}
                        </p>
                        <Button class="w-fit" type="button" @click="copyReport">
                            {{ copied ? '已复制' : '复制报告' }}
                        </Button>
                    </CardContent>
                </Card>
            </template>
        </div>
    </main>
</template>
