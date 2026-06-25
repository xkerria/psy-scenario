<script setup lang="ts">
import { Head, Link, useForm, usePoll } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Bot,
    CheckCircle2,
    ChevronDown,
    ChevronUp,
    CircleAlert,
    ExternalLink,
    FileText,
    Flag,
    LoaderCircle,
    Phone,
    Send,
    Sparkles,
    UserRound,
} from '@lucide/vue';
import { computed, nextTick, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/training';
import {
    appeal,
    concern,
    goal,
    index as sessionsIndex,
    retry,
    stop,
} from '@/routes/training/sessions';
import { store as storeRound } from '@/routes/training/sessions/rounds';

type GoalOption = {
    value: string;
    label: string;
    description: string;
};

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
    status:
        | 'safety_processing'
        | 'processing'
        | 'completed'
        | 'failed'
        | 'safety_hold';
    user_message: string;
    roleplay_response: string | null;
    coach_feedback: CoachFeedback | null;
    error: string | null;
    generated_at: string | null;
};

type TrainingReport = {
    summary: string;
    strengths: string[];
    improvements: string[];
    score_progress: {
        first: number;
        last: number;
        average: number;
    };
    dimension_averages: Record<string, number>;
    key_moment: string;
    practice_suggestion: string;
};

type TrainingSession = {
    id: string;
    status:
        | 'selecting_concern'
        | 'generating_goals'
        | 'selecting_goal'
        | 'training'
        | 'safety_processing'
        | 'round_processing'
        | 'report_processing'
        | 'completed'
        | 'failed'
        | 'safety_hold';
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
    concern: string | null;
    concern_label: string | null;
    goal: string | null;
    goal_label: string | null;
    goal_options: GoalOption[];
    opening_message: string | null;
    max_rounds: number;
    completed_rounds: number;
    end_reason: string | null;
    rounds: TrainingRound[];
    report: TrainingReport | null;
    feedback_error: string | null;
    can_retry: boolean;
};

type EmergencyContactItem = {
    name: string;
    phone: string;
    description: string | null;
    province?: string | null;
    city?: string | null;
};

type EmergencyContacts = {
    national: EmergencyContactItem[];
    psychological: EmergencyContactItem[];
    provincial: EmergencyContactItem[];
    local: EmergencyContactItem[];
    legal: EmergencyContactItem[];
    social: EmergencyContactItem[];
};

type AppealStatus = {
    appealed: boolean;
    appeal_reason: string | null;
    status: string;
    resolution: string | null;
};

const props = defineProps<{
    trainingSession: TrainingSession;
    concerns: Record<string, string>;
    emergency_contacts?: EmergencyContacts;
    appeal?: AppealStatus;
}>();

const conversation = ref<HTMLElement | null>(null);
const showContacts = ref(true);

const concernForm = useForm({
    concern: '',
});
const goalForm = useForm({
    goal: '',
});
const messageForm = useForm({
    message: '',
});
const stopForm = useForm({});
const retryForm = useForm({});
const appealForm = useForm({
    appeal_reason: '',
});
const appealDialogOpen = ref(false);

const processingStatuses = [
    'generating_goals',
    'safety_processing',
    'round_processing',
    'report_processing',
];

const { start: startPolling, stop: stopPolling } = usePoll(
    1200,
    {
        only: ['trainingSession'],
        preserveErrors: true,
    },
    {
        autoStart: false,
        mode: 'rest',
    },
);

watch(
    () => props.trainingSession.status,
    (status) => {
        if (processingStatuses.includes(status)) {
            startPolling();
        } else {
            stopPolling();
        }
    },
    { immediate: true },
);

watch(
    () => [props.trainingSession.rounds.length, props.trainingSession.status],
    async () => {
        await nextTick();
        conversation.value?.scrollTo({
            top: conversation.value.scrollHeight,
            behavior: 'smooth',
        });
    },
);

const progressLabel = computed(
    () =>
        `${props.trainingSession.completed_rounds}/${props.trainingSession.max_rounds} 轮`,
);
const usageError = computed(
    () =>
        (concernForm.errors as Record<string, string | undefined>).usage ??
        (messageForm.errors as Record<string, string | undefined>).usage ??
        (stopForm.errors as Record<string, string | undefined>).usage ??
        (retryForm.errors as Record<string, string | undefined>).usage ??
        null,
);

const dimensionLabels: Record<string, string> = {
    fact_description: '事实',
    emotion_expression: '影响/感受',
    specific_request: '具体请求',
    tone_stability: '语气',
    boundary_expression: '边界',
};

function selectConcern(value: string) {
    concernForm.concern = value;
    concernForm.submit(concern(props.trainingSession.id), {
        preserveScroll: true,
    });
}

function selectGoal(value: string) {
    goalForm.goal = value;
    goalForm.submit(goal(props.trainingSession.id), {
        preserveScroll: true,
    });
}

function submitMessage() {
    messageForm.submit(storeRound(props.trainingSession.id), {
        preserveScroll: true,
        onSuccess: () => messageForm.reset(),
    });
}

function stopTraining() {
    if (
        !window.confirm(
            '结束后将不能继续对话，并会立即生成本次训练报告。确定结束吗？',
        )
    ) {
        return;
    }

    stopForm.submit(stop(props.trainingSession.id), {
        preserveScroll: true,
    });
}

function retryProcessing() {
    retryForm.submit(retry(props.trainingSession.id), {
        preserveScroll: true,
    });
}

function submitAppeal() {
    appealForm.submit(appeal.post(props.trainingSession.id), {
        preserveScroll: true,
        onSuccess: () => {
            appealDialogOpen.value = false;
        },
    });
}
</script>

<template>
    <Head title="多轮沟通训练" />

    <main
        class="flex min-h-screen flex-col bg-[#f6f7f9] text-[#17191c] dark:bg-[#090b0e] dark:text-[#f4f4f5]"
    >
        <header
            class="sticky top-0 z-20 border-b bg-background/95 px-4 py-3 backdrop-blur sm:px-6"
        >
            <div
                class="mx-auto flex max-w-5xl items-center justify-between gap-4"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <Button variant="ghost" size="icon" as-child>
                        <Link :href="sessionsIndex()">
                            <ArrowLeft class="size-4" />
                        </Link>
                    </Button>
                    <div class="min-w-0">
                        <p class="truncate font-semibold">
                            {{ trainingSession.scenario.title }}
                        </p>
                        <p class="truncate text-xs text-muted-foreground">
                            {{ trainingSession.goal_label ?? '准备训练目标' }}
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <Badge variant="outline">{{ progressLabel }}</Badge>
                    <Button
                        v-if="trainingSession.status === 'training'"
                        variant="outline"
                        size="sm"
                        :disabled="stopForm.processing"
                        @click="stopTraining"
                    >
                        <Flag class="size-4" />
                        结束训练
                    </Button>
                </div>
            </div>
        </header>

        <div
            ref="conversation"
            class="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 overflow-y-auto px-4 py-6 sm:px-6"
        >
            <Alert v-if="usageError" variant="destructive">
                <AlertTitle>当前操作无法使用真实 AI 额度</AlertTitle>
                <AlertDescription>{{ usageError }}</AlertDescription>
            </Alert>

            <div class="flex items-start gap-3">
                <div
                    class="grid size-9 shrink-0 place-items-center rounded-full bg-primary text-primary-foreground"
                >
                    <Bot class="size-4" />
                </div>
                <div
                    class="max-w-3xl rounded-2xl rounded-tl-sm border bg-background px-4 py-3 text-sm leading-6 shadow-xs"
                >
                    <p class="font-medium">我们先确认训练情境</p>
                    <p class="mt-1 text-muted-foreground">
                        {{ trainingSession.scenario.situation_prompt }}
                    </p>
                </div>
            </div>

            <div class="flex justify-end">
                <div
                    class="max-w-2xl rounded-2xl rounded-tr-sm bg-primary px-4 py-3 text-sm text-primary-foreground"
                >
                    我选择“{{ trainingSession.scenario.title }}”
                </div>
            </div>

            <section
                v-if="trainingSession.status === 'selecting_concern'"
                class="grid gap-4"
            >
                <div class="flex items-start gap-3">
                    <div
                        class="grid size-9 shrink-0 place-items-center rounded-full bg-primary text-primary-foreground"
                    >
                        <Bot class="size-4" />
                    </div>
                    <div
                        class="max-w-2xl rounded-2xl rounded-tl-sm border bg-background px-4 py-3 text-sm leading-6 shadow-xs"
                    >
                        在这个情境里，最影响你开口沟通的心理卡点是什么？
                    </div>
                </div>
                <div class="grid gap-2 pl-0 sm:grid-cols-2 sm:pl-12">
                    <button
                        v-for="(label, value) in concerns"
                        :key="value"
                        type="button"
                        class="rounded-xl border bg-background px-4 py-3 text-left text-sm transition hover:border-primary/50 hover:bg-primary/5"
                        :disabled="concernForm.processing"
                        @click="selectConcern(value)"
                    >
                        {{ label }}
                    </button>
                </div>
                <InputError :message="concernForm.errors.concern" />
            </section>

            <template v-if="trainingSession.concern_label">
                <div class="flex justify-end">
                    <div
                        class="max-w-2xl rounded-2xl rounded-tr-sm bg-primary px-4 py-3 text-sm text-primary-foreground"
                    >
                        我的卡点是：{{ trainingSession.concern_label }}
                    </div>
                </div>
            </template>

            <div
                v-if="trainingSession.status === 'generating_goals'"
                class="flex items-start gap-3"
            >
                <div
                    class="grid size-9 shrink-0 place-items-center rounded-full bg-primary text-primary-foreground"
                >
                    <Bot class="size-4" />
                </div>
                <div
                    class="flex items-center gap-3 rounded-2xl rounded-tl-sm border bg-background px-4 py-3 text-sm shadow-xs"
                >
                    <LoaderCircle class="size-4 animate-spin text-primary" />
                    正在根据情境和心理卡点设计沟通目标…
                </div>
            </div>

            <section
                v-if="trainingSession.status === 'selecting_goal'"
                class="grid gap-4"
            >
                <div class="flex items-start gap-3">
                    <div
                        class="grid size-9 shrink-0 place-items-center rounded-full bg-primary text-primary-foreground"
                    >
                        <Sparkles class="size-4" />
                    </div>
                    <div
                        class="max-w-2xl rounded-2xl rounded-tl-sm border bg-background px-4 py-3 text-sm leading-6 shadow-xs"
                    >
                        我为这次练习准备了几个目标。请选择你现在最想做到的一项。
                    </div>
                </div>
                <div class="grid gap-3 sm:pl-12">
                    <button
                        v-for="option in trainingSession.goal_options"
                        :key="option.value"
                        type="button"
                        class="rounded-2xl border bg-background p-4 text-left transition hover:border-primary/50 hover:bg-primary/5"
                        :disabled="goalForm.processing"
                        @click="selectGoal(option.value)"
                    >
                        <span class="font-medium">{{ option.label }}</span>
                        <span
                            class="mt-1 block text-sm leading-6 text-muted-foreground"
                        >
                            {{ option.description }}
                        </span>
                    </button>
                </div>
                <InputError :message="goalForm.errors.goal" />
            </section>

            <template v-if="trainingSession.goal_label">
                <div class="flex justify-end">
                    <div
                        class="max-w-2xl rounded-2xl rounded-tr-sm bg-primary px-4 py-3 text-sm text-primary-foreground"
                    >
                        本次目标：{{ trainingSession.goal_label }}
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <div
                        class="grid size-9 shrink-0 place-items-center rounded-full bg-primary text-primary-foreground"
                    >
                        <Bot class="size-4" />
                    </div>
                    <div
                        class="max-w-3xl rounded-2xl rounded-tl-sm border bg-background px-4 py-3 text-sm leading-6 shadow-xs"
                    >
                        <p>
                            情境是“{{
                                trainingSession.scenario.title
                            }}”，你的卡点是“{{
                                trainingSession.concern_label
                            }}”，训练目标是“{{ trainingSession.goal_label }}”。
                        </p>
                        <p class="mt-2 text-muted-foreground">
                            {{ trainingSession.opening_message }}
                        </p>
                    </div>
                </div>
            </template>

            <article
                v-for="round in trainingSession.rounds"
                :key="round.id"
                class="grid gap-4"
            >
                <div class="flex items-start justify-end gap-3">
                    <div
                        class="max-w-2xl rounded-2xl rounded-tr-sm bg-primary px-4 py-3 text-sm leading-6 text-primary-foreground"
                    >
                        {{ round.user_message }}
                    </div>
                    <div
                        class="grid size-9 shrink-0 place-items-center rounded-full bg-muted"
                    >
                        <UserRound class="size-4" />
                    </div>
                </div>

                <template v-if="round.status === 'completed'">
                    <div class="flex items-start gap-3">
                        <div
                            class="grid size-9 shrink-0 place-items-center rounded-full bg-slate-700 text-white dark:bg-slate-300 dark:text-slate-900"
                        >
                            <UserRound class="size-4" />
                        </div>
                        <div
                            class="max-w-2xl rounded-2xl rounded-tl-sm border bg-background px-4 py-3 text-sm leading-6 shadow-xs"
                        >
                            <p
                                class="mb-1 text-xs font-medium text-muted-foreground"
                            >
                                室友回应
                            </p>
                            {{ round.roleplay_response }}
                        </div>
                    </div>

                    <Card
                        v-if="round.coach_feedback"
                        class="ml-0 border-primary/20 sm:ml-12"
                    >
                        <CardHeader class="pb-3">
                            <div
                                class="flex items-center justify-between gap-3"
                            >
                                <div>
                                    <CardTitle class="text-base">
                                        第 {{ round.round_number }} 轮教练反馈
                                    </CardTitle>
                                    <CardDescription>
                                        根据本轮表达给出的即时反馈
                                    </CardDescription>
                                </div>
                                <div
                                    class="grid size-12 place-items-center rounded-full bg-primary/10 text-lg font-semibold text-primary"
                                >
                                    {{ round.coach_feedback.score }}
                                </div>
                            </div>
                        </CardHeader>
                        <CardContent class="grid gap-4">
                            <div class="grid gap-3 md:grid-cols-2">
                                <div class="rounded-xl bg-emerald-500/8 p-3">
                                    <p
                                        class="text-xs font-medium text-emerald-700 dark:text-emerald-300"
                                    >
                                        做得好
                                    </p>
                                    <p class="mt-1 text-sm leading-6">
                                        {{ round.coach_feedback.strength }}
                                    </p>
                                </div>
                                <div class="rounded-xl bg-amber-500/8 p-3">
                                    <p
                                        class="text-xs font-medium text-amber-700 dark:text-amber-300"
                                    >
                                        优先改进
                                    </p>
                                    <p class="mt-1 text-sm leading-6">
                                        {{ round.coach_feedback.improvement }}
                                    </p>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-5">
                                <div
                                    v-for="(score, key) in round.coach_feedback
                                        .dimensions"
                                    :key="key"
                                    class="rounded-lg border p-2 text-center"
                                >
                                    <p
                                        class="truncate text-[11px] text-muted-foreground"
                                    >
                                        {{ dimensionLabels[key] ?? key }}
                                    </p>
                                    <p class="mt-1 font-semibold">
                                        {{ score }}/3
                                    </p>
                                </div>
                            </div>
                            <p
                                class="rounded-xl border border-primary/20 bg-primary/5 p-3 text-sm leading-6"
                            >
                                下一步：{{ round.coach_feedback.next_hint }}
                            </p>
                        </CardContent>
                    </Card>
                </template>

                <div
                    v-else-if="round.status === 'failed'"
                    class="ml-0 rounded-xl border border-destructive/40 bg-destructive/5 p-3 text-sm sm:ml-12"
                >
                    {{ round.error ?? '本轮生成失败，请重新发送。' }}
                </div>
            </article>

            <div
                v-if="trainingSession.status === 'safety_processing'"
                class="flex items-start gap-3"
            >
                <div
                    class="grid size-9 shrink-0 place-items-center rounded-full bg-primary text-primary-foreground"
                >
                    <Bot class="size-4" />
                </div>
                <div
                    class="flex items-center gap-3 rounded-2xl rounded-tl-sm border bg-background px-4 py-3 text-sm shadow-xs"
                >
                    <LoaderCircle class="size-4 animate-spin text-primary" />
                    正在检查本轮内容是否适合继续角色训练…
                </div>
            </div>

            <div
                v-if="trainingSession.status === 'round_processing'"
                class="flex items-start gap-3"
            >
                <div
                    class="grid size-9 shrink-0 place-items-center rounded-full bg-slate-700 text-white dark:bg-slate-300 dark:text-slate-900"
                >
                    <UserRound class="size-4" />
                </div>
                <div
                    class="flex items-center gap-3 rounded-2xl rounded-tl-sm border bg-background px-4 py-3 text-sm shadow-xs"
                >
                    <LoaderCircle class="size-4 animate-spin" />
                    室友正在回应，教练正在评估本轮表达…
                </div>
            </div>

            <div
                v-if="trainingSession.status === 'safety_hold'"
                class="space-y-4"
            >
                <!-- Disclaimer -->
                <Card class="border-destructive/40">
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2">
                            <CircleAlert class="size-5 text-destructive" />
                            当前内容超出角色训练范围
                        </CardTitle>
                        <CardDescription>
                            已停止角色扮演。请优先联系可信任的人、辅导员、心理中心或当地紧急服务。
                        </CardDescription>
                    </CardHeader>
                </Card>

                <!-- System disclaimer -->
                <div
                    class="rounded-lg border border-destructive/20 bg-destructive/5 p-4"
                >
                    <p class="text-sm font-medium text-destructive">
                        免责声明
                    </p>
                    <p class="mt-1 text-sm text-muted-foreground">
                        本系统为 AI
                        辅助沟通技能训练工具，不是心理咨询、诊断或紧急援助服务。如果你正处于危机中，请立即联系以下专业机构。
                    </p>
                </div>

                <!-- Emergency contacts -->
                <div
                    v-if="emergency_contacts"
                    class="rounded-lg border"
                >
                    <button
                        type="button"
                        class="flex w-full items-center justify-between px-4 py-3 text-left font-medium"
                        @click="showContacts = !showContacts"
                    >
                        <span class="flex items-center gap-2">
                            <Phone class="size-4 text-destructive" />
                            紧急求助资源
                        </span>
                        <ChevronUp
                            v-if="showContacts"
                            class="size-4 text-muted-foreground"
                        />
                        <ChevronDown
                            v-else
                            class="size-4 text-muted-foreground"
                        />
                    </button>

                    <div v-if="showContacts" class="border-t px-4 py-3">
                        <!-- National hotlines -->
                        <div
                            v-if="emergency_contacts.national.length"
                            class="mb-4"
                        >
                            <p class="mb-2 text-xs font-semibold text-destructive uppercase">
                                全国热线
                            </p>
                            <ul class="space-y-2">
                                <li
                                    v-for="item in emergency_contacts.national"
                                    :key="item.phone"
                                    class="flex items-start justify-between gap-4 rounded-md bg-muted/50 p-2"
                                >
                                    <div>
                                        <p class="text-sm font-medium">
                                            {{ item.name }}
                                        </p>
                                        <p
                                            v-if="item.description"
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{ item.description }}
                                        </p>
                                    </div>
                                    <a
                                        :href="`tel:${item.phone}`"
                                        class="flex shrink-0 items-center gap-1 text-sm font-mono font-medium text-primary hover:underline"
                                    >
                                        <Phone class="size-3" />
                                        {{ item.phone }}
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <!-- Psychological hotlines -->
                        <div
                            v-if="emergency_contacts.psychological.length"
                            class="mb-4"
                        >
                            <p class="mb-2 text-xs font-semibold text-amber-600 uppercase">
                                心理援助专线
                            </p>
                            <ul class="space-y-2">
                                <li
                                    v-for="item in emergency_contacts.psychological"
                                    :key="item.phone"
                                    class="flex items-start justify-between gap-4 rounded-md bg-muted/50 p-2"
                                >
                                    <div>
                                        <p class="text-sm font-medium">
                                            {{ item.name }}
                                        </p>
                                        <p
                                            v-if="item.description"
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{ item.description }}
                                        </p>
                                    </div>
                                    <a
                                        :href="`tel:${item.phone}`"
                                        class="flex shrink-0 items-center gap-1 text-sm font-mono font-medium text-primary hover:underline"
                                    >
                                        <Phone class="size-3" />
                                        {{ item.phone }}
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <!-- Provincial -->
                        <div
                            v-if="emergency_contacts.provincial.length"
                            class="mb-4"
                        >
                            <p class="mb-2 text-xs font-semibold text-muted-foreground uppercase">
                                省级资源
                            </p>
                            <ul class="space-y-2">
                                <li
                                    v-for="item in emergency_contacts.provincial"
                                    :key="item.phone"
                                    class="flex items-start justify-between gap-4 rounded-md bg-muted/50 p-2"
                                >
                                    <div>
                                        <p class="text-sm font-medium">
                                            {{ item.name }}
                                        </p>
                                        <p class="text-xs text-muted-foreground">
                                            {{ item.province }}
                                        </p>
                                    </div>
                                    <a
                                        :href="`tel:${item.phone}`"
                                        class="flex shrink-0 items-center gap-1 text-sm font-mono font-medium text-primary hover:underline"
                                    >
                                        <Phone class="size-3" />
                                        {{ item.phone }}
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <!-- Local -->
                        <div v-if="emergency_contacts.local.length">
                            <p class="mb-2 text-xs font-semibold text-muted-foreground uppercase">
                                地方资源
                            </p>
                            <ul class="space-y-2">
                                <li
                                    v-for="item in emergency_contacts.local"
                                    :key="item.phone"
                                    class="flex items-start justify-between gap-4 rounded-md bg-muted/50 p-2"
                                >
                                    <div>
                                        <p class="text-sm font-medium">
                                            {{ item.name }}
                                        </p>
                                        <p class="text-xs text-muted-foreground">
                                            {{ item.province
                                            }}{{
                                                item.city
                                                    ? ` · ${item.city}`
                                                    : ''
                                            }}
                                        </p>
                                    </div>
                                    <a
                                        :href="`tel:${item.phone}`"
                                        class="flex shrink-0 items-center gap-1 text-sm font-mono font-medium text-primary hover:underline"
                                    >
                                        <Phone class="size-3" />
                                        {{ item.phone }}
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <!-- Legal aid -->
                        <div
                            v-if="emergency_contacts.legal.length"
                            class="mb-4"
                        >
                            <p class="mb-2 text-xs font-semibold text-sky-600 uppercase">
                                法律援助
                            </p>
                            <ul class="space-y-2">
                                <li
                                    v-for="item in emergency_contacts.legal"
                                    :key="item.phone"
                                    class="flex items-start justify-between gap-4 rounded-md bg-muted/50 p-2"
                                >
                                    <div>
                                        <p class="text-sm font-medium">
                                            {{ item.name }}
                                        </p>
                                        <p
                                            v-if="item.description"
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{ item.description }}
                                        </p>
                                    </div>
                                    <a
                                        :href="`tel:${item.phone}`"
                                        class="flex shrink-0 items-center gap-1 text-sm font-mono font-medium text-primary hover:underline"
                                    >
                                        <Phone class="size-3" />
                                        {{ item.phone }}
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <!-- Social services -->
                        <div v-if="emergency_contacts.social.length">
                            <p class="mb-2 text-xs font-semibold text-emerald-600 uppercase">
                                社会服务
                            </p>
                            <ul class="space-y-2">
                                <li
                                    v-for="item in emergency_contacts.social"
                                    :key="item.phone"
                                    class="flex items-start justify-between gap-4 rounded-md bg-muted/50 p-2"
                                >
                                    <div>
                                        <p class="text-sm font-medium">
                                            {{ item.name }}
                                        </p>
                                        <p
                                            v-if="item.description"
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{ item.description }}
                                        </p>
                                    </div>
                                    <a
                                        :href="`tel:${item.phone}`"
                                        class="flex shrink-0 items-center gap-1 text-sm font-mono font-medium text-primary hover:underline"
                                    >
                                        <Phone class="size-3" />
                                        {{ item.phone }}
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- 申诉区域 -->
                <div
                    v-if="appeal"
                    class="space-y-3"
                >
                    <div
                        v-if="!appeal.appealed"
                        class="rounded-lg border p-4"
                    >
                        <p class="text-sm text-muted-foreground">
                            如果你认为系统对这个对话内容的判定有误，可以申请复核。管理员审核通过后将恢复训练。
                        </p>
                        <Button
                            variant="outline"
                            class="mt-3"
                            @click="appealDialogOpen = true"
                        >
                            <FileText class="size-4" />
                            申请复核（误判申诉）
                        </Button>
                    </div>

                    <div
                        v-else
                        class="rounded-lg border border-amber-500/40 bg-amber-50/50 p-4"
                    >
                        <div class="flex items-center gap-2">
                            <CheckCircle2 class="size-5 text-amber-600" />
                            <p class="font-medium text-amber-700">
                                复核申请已提交，管理员正在审核中
                            </p>
                        </div>
                        <p class="mt-2 text-sm text-amber-600">
                            申诉理由：{{ appeal.appeal_reason }}
                        </p>
                    </div>
                </div>
            </div>

            <Card
                v-if="
                    trainingSession.safety_level === 'flagged' &&
                    trainingSession.status === 'training'
                "
                class="border-amber-500/40 bg-amber-50/50"
            >
                <CardHeader class="pb-3">
                    <CardTitle class="flex items-center gap-2 text-amber-700">
                        <CircleAlert class="size-5 text-amber-500" />
                        表达包含较强情绪
                    </CardTitle>
                    <CardDescription class="text-amber-600">
                        试试用"事实 + 感受 +
                        具体请求"的方式重新组织语言，沟通效果会更好。你仍然可以继续当前对话。
                    </CardDescription>
                </CardHeader>
            </Card>

            <div
                v-if="trainingSession.status === 'report_processing'"
                class="flex items-start gap-3"
            >
                <div
                    class="grid size-9 shrink-0 place-items-center rounded-full bg-primary text-primary-foreground"
                >
                    <Sparkles class="size-4" />
                </div>
                <div
                    class="flex items-center gap-3 rounded-2xl rounded-tl-sm border bg-background px-4 py-3 text-sm shadow-xs"
                >
                    <LoaderCircle class="size-4 animate-spin text-primary" />
                    训练已结束，正在整理完整报告…
                </div>
            </div>

            <Card
                v-if="trainingSession.status === 'failed'"
                class="border-destructive/40"
            >
                <CardHeader>
                    <CardTitle>处理失败</CardTitle>
                    <CardDescription>
                        {{
                            trainingSession.feedback_error ??
                            '处理训练会话时发生错误，请重新开始。'
                        }}
                    </CardDescription>
                </CardHeader>
                <CardContent class="flex flex-wrap gap-2">
                    <Button
                        v-if="trainingSession.can_retry"
                        :disabled="retryForm.processing"
                        @click="retryProcessing"
                    >
                        {{
                            retryForm.processing
                                ? '正在重试...'
                                : '重试当前步骤'
                        }}
                    </Button>
                    <Button variant="outline" as-child>
                        <Link :href="index()">重新开始训练</Link>
                    </Button>
                </CardContent>
            </Card>

            <div
                v-if="
                    trainingSession.status === 'training' &&
                    trainingSession.feedback_error
                "
                class="ml-0 rounded-xl border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 sm:ml-12 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-100"
            >
                {{ trainingSession.feedback_error }}
            </div>

            <Card
                v-if="
                    trainingSession.status === 'completed' &&
                    trainingSession.report
                "
                class="border-primary/20"
            >
                <CardHeader>
                    <div class="flex items-start gap-3">
                        <div
                            class="grid size-10 shrink-0 place-items-center rounded-full bg-primary/10 text-primary"
                        >
                            <CheckCircle2 class="size-5" />
                        </div>
                        <div>
                            <CardTitle>本次训练报告</CardTitle>
                            <CardDescription class="mt-1">
                                完成 {{ trainingSession.completed_rounds }} 轮 ·
                                {{
                                    trainingSession.end_reason === 'round_limit'
                                        ? '达到轮次上限'
                                        : '主动结束'
                                }}
                            </CardDescription>
                        </div>
                    </div>
                </CardHeader>
                <CardContent class="grid gap-5">
                    <p class="text-sm leading-7">
                        {{ trainingSession.report.summary }}
                    </p>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="rounded-xl border p-4">
                            <p class="font-medium">表现优势</p>
                            <ul
                                class="mt-2 grid gap-2 text-sm text-muted-foreground"
                            >
                                <li
                                    v-for="item in trainingSession.report
                                        .strengths"
                                    :key="item"
                                >
                                    · {{ item }}
                                </li>
                            </ul>
                        </div>
                        <div class="rounded-xl border p-4">
                            <p class="font-medium">继续练习</p>
                            <ul
                                class="mt-2 grid gap-2 text-sm text-muted-foreground"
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
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div class="rounded-xl bg-muted p-4 text-center">
                            <p class="text-xs text-muted-foreground">首轮</p>
                            <p class="mt-1 text-2xl font-semibold">
                                {{
                                    trainingSession.report.score_progress.first
                                }}
                            </p>
                        </div>
                        <div class="rounded-xl bg-muted p-4 text-center">
                            <p class="text-xs text-muted-foreground">末轮</p>
                            <p class="mt-1 text-2xl font-semibold">
                                {{ trainingSession.report.score_progress.last }}
                            </p>
                        </div>
                        <div class="rounded-xl bg-muted p-4 text-center">
                            <p class="text-xs text-muted-foreground">平均</p>
                            <p class="mt-1 text-2xl font-semibold">
                                {{
                                    trainingSession.report.score_progress
                                        .average
                                }}
                            </p>
                        </div>
                    </div>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="rounded-xl border p-4">
                            <p class="font-medium">关键复盘</p>
                            <p
                                class="mt-2 text-sm leading-6 text-muted-foreground"
                            >
                                {{ trainingSession.report.key_moment }}
                            </p>
                        </div>
                        <div
                            class="rounded-xl border border-primary/20 bg-primary/5 p-4"
                        >
                            <p class="font-medium">下次建议</p>
                            <p class="mt-2 text-sm leading-6">
                                {{ trainingSession.report.practice_suggestion }}
                            </p>
                        </div>
                    </div>
                    <Button class="w-fit" as-child>
                        <Link :href="index()">开始新的训练</Link>
                    </Button>
                </CardContent>
            </Card>
        </div>

        <footer
            v-if="trainingSession.status === 'training'"
            class="sticky bottom-0 border-t bg-background/95 px-4 py-4 backdrop-blur sm:px-6"
        >
            <form
                class="mx-auto flex max-w-5xl items-end gap-3"
                @submit.prevent="submitMessage"
            >
                <div class="min-w-0 flex-1">
                    <textarea
                        v-model="messageForm.message"
                        class="max-h-40 min-h-12 w-full resize-none rounded-2xl border bg-background px-4 py-3 text-sm shadow-xs transition outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                        maxlength="500"
                        placeholder="输入你想对室友说的话…"
                        @keydown.enter.exact.prevent="submitMessage"
                    />
                    <div class="mt-1 flex justify-between gap-3 px-1">
                        <InputError :message="messageForm.errors.message" />
                        <span class="text-xs text-muted-foreground">
                            {{ messageForm.message.length }}/500
                        </span>
                    </div>
                </div>
                <Button
                    size="icon"
                    class="mb-5 size-12 rounded-full"
                    type="submit"
                    :disabled="
                        messageForm.processing ||
                        messageForm.message.trim().length < 2
                    "
                >
                    <Send class="size-4" />
                </Button>
            </form>
        </footer>
    </main>

    <!-- 申诉对话框 -->
    <Dialog v-model:open="appealDialogOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>申请复核（误判申诉）</DialogTitle>
                <DialogDescription>
                    请说明为什么你认为系统判定有误，管理员将根据你的理由进行审核。
                </DialogDescription>
            </DialogHeader>
            <form class="grid gap-4" @submit.prevent="submitAppeal">
                <div class="grid gap-2">
                    <Label for="appeal_reason">申诉理由（不少于 10 字）</Label>
                    <textarea
                        id="appeal_reason"
                        v-model="appealForm.appeal_reason"
                        class="min-h-24 w-full rounded-md border bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                        maxlength="2000"
                        placeholder="请详细描述你认为判定有误的原因…"
                    />
                    <InputError :message="appealForm.errors.appeal_reason" />
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="appealForm.processing"
                        @click="appealDialogOpen = false"
                    >
                        取消
                    </Button>
                    <Button
                        type="submit"
                        :disabled="
                            appealForm.processing ||
                            appealForm.appeal_reason.trim().length < 10
                        "
                    >
                        <template v-if="appealForm.processing">
                            <LoaderCircle class="size-4 animate-spin" />
                            提交中…
                        </template>
                        <template v-else>
                            提交申诉
                        </template>
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
