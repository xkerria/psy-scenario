<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    Bot,
    CircleGauge,
    MessageCircleMore,
    ShieldCheck,
} from '@lucide/vue';
import { computed } from 'vue';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { home, login, register } from '@/routes';
import { index as sessionsIndex, store } from '@/routes/training/sessions';
import { notice as verificationNotice } from '@/routes/verification';

type Scenario = {
    id: string;
    title: string;
    description: string;
    situation_prompt: string;
    response_starter: string;
};

type Topic = {
    id: string;
    title: string;
    description: string | null;
    version: number;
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

const props = defineProps<{
    topic: Topic;
    scenarios: Scenario[];
    aiProvider: string | null;
    usage: UsageSummary | null;
    captcha: {
        purpose: string;
        question: string;
        expires_seconds: number;
    } | null;
}>();

const page = usePage();
const form = useForm({
    scenario_id: '',
    captcha_answer: '',
});

const user = computed(() => page.props.auth.user);
const canStartTraining = computed(() => Boolean(user.value?.email_verified_at));
const hasAvailableQuota = computed(
    () => props.usage?.is_exempt || props.usage?.can_start !== false,
);
const usageError = computed(
    () => (form.errors as Record<string, string | undefined>).usage,
);

const selectedScenario = computed(() =>
    props.scenarios.find((scenario) => scenario.id === form.scenario_id),
);

function selectScenario(scenarioId: string) {
    form.scenario_id = scenarioId;
    form.clearErrors('scenario_id');
}

function submit() {
    if (!canStartTraining.value || !hasAvailableQuota.value) {
        return;
    }

    form.submit(store());
}
</script>

<template>
    <Head title="寝室沟通训练" />

    <main
        class="min-h-screen bg-[#f6f7f9] px-4 py-6 text-[#17191c] sm:px-6 lg:px-8 dark:bg-[#090b0e] dark:text-[#f4f4f5]"
    >
        <div class="mx-auto flex max-w-5xl flex-col gap-6">
            <header class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div
                        class="grid size-10 place-items-center rounded-xl bg-primary text-primary-foreground"
                    >
                        <MessageCircleMore class="size-5" />
                    </div>
                    <div>
                        <p class="font-semibold">PsyScenario</p>
                        <p class="text-xs text-muted-foreground">
                            AI 沟通训练教练
                        </p>
                    </div>
                </div>
                <Button variant="ghost" as-child>
                    <Link :href="canStartTraining ? sessionsIndex() : home()">
                        {{ canStartTraining ? '我的训练' : '返回首页' }}
                    </Link>
                </Button>
            </header>

            <section
                class="overflow-hidden rounded-3xl border bg-background shadow-sm"
            >
                <div
                    class="border-b bg-gradient-to-r from-primary/8 via-background to-background px-5 py-6 sm:px-8"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <Badge>训练主题 v{{ topic.version }}</Badge>
                        <Badge variant="outline">
                            <Bot class="size-3" />
                            {{
                                aiProvider
                                    ? `${aiProvider} 已就绪`
                                    : '本地训练模式'
                            }}
                        </Badge>
                    </div>
                    <h1
                        class="mt-4 text-2xl font-semibold tracking-tight sm:text-3xl"
                    >
                        {{ topic.title }}
                    </h1>
                    <p
                        class="mt-2 max-w-2xl text-sm leading-6 text-muted-foreground sm:text-base"
                    >
                        {{ topic.description }}
                    </p>
                </div>

                <form class="grid gap-6 p-5 sm:p-8" @submit.prevent="submit">
                    <div class="flex items-start gap-3">
                        <div
                            class="grid size-9 shrink-0 place-items-center rounded-full bg-primary/10 text-primary"
                        >
                            <Bot class="size-4" />
                        </div>
                        <div
                            class="max-w-2xl rounded-2xl rounded-tl-sm bg-muted px-4 py-3 text-sm leading-6"
                        >
                            先选择一个你想练习的寝室情境。之后我会继续了解你的心理卡点，并为你生成本次沟通目标。
                        </div>
                    </div>

                    <Card v-if="canStartTraining && usage">
                        <CardHeader>
                            <CardTitle
                                class="flex items-center gap-2 text-base"
                            >
                                <CircleGauge class="size-4" />
                                我的可用额度
                            </CardTitle>
                            <CardDescription>
                                Token 包含等待执行任务的预留用量。
                            </CardDescription>
                        </CardHeader>
                        <CardContent class="grid gap-3 sm:grid-cols-4">
                            <div class="rounded-lg bg-muted/60 p-3">
                                <p class="text-xs text-muted-foreground">
                                    本小时训练
                                </p>
                                <p class="mt-1 font-semibold">
                                    {{ usage.sessions.hourly.remaining }}
                                    次可用
                                </p>
                            </div>
                            <div class="rounded-lg bg-muted/60 p-3">
                                <p class="text-xs text-muted-foreground">
                                    今日训练
                                </p>
                                <p class="mt-1 font-semibold">
                                    {{ usage.sessions.daily.remaining }}
                                    次可用
                                </p>
                            </div>
                            <div class="rounded-lg bg-muted/60 p-3">
                                <p class="text-xs text-muted-foreground">
                                    今日 Token
                                </p>
                                <p class="mt-1 font-semibold">
                                    {{
                                        usage.tokens.daily.remaining.toLocaleString()
                                    }}
                                </p>
                            </div>
                            <div class="rounded-lg bg-muted/60 p-3">
                                <p class="text-xs text-muted-foreground">
                                    处理中会话
                                </p>
                                <p class="mt-1 font-semibold">
                                    {{ usage.sessions.processing.used }} /
                                    {{ usage.sessions.processing.limit }}
                                </p>
                            </div>
                        </CardContent>
                    </Card>

                    <Alert
                        v-if="
                            canStartTraining &&
                            usage &&
                            !usage.can_start &&
                            !usage.is_exempt
                        "
                        variant="destructive"
                    >
                        <AlertTitle>暂时无法开始新训练</AlertTitle>
                        <AlertDescription>
                            {{ usage.block_reason }}
                        </AlertDescription>
                    </Alert>

                    <div class="grid gap-3 md:grid-cols-2">
                        <button
                            v-for="scenario in scenarios"
                            :key="scenario.id"
                            type="button"
                            class="group flex min-h-36 flex-col rounded-2xl border p-4 text-left transition hover:-translate-y-0.5 hover:border-primary/50 hover:shadow-sm"
                            :class="{
                                'border-primary bg-primary/5 ring-2 ring-primary/15':
                                    form.scenario_id === scenario.id,
                            }"
                            @click="selectScenario(scenario.id)"
                        >
                            <span class="font-medium">{{
                                scenario.title
                            }}</span>
                            <span
                                class="mt-2 text-sm leading-6 text-muted-foreground"
                            >
                                {{ scenario.description }}
                            </span>
                            <span
                                class="mt-auto flex items-center gap-1 pt-3 text-xs font-medium text-primary opacity-0 transition group-hover:opacity-100"
                                :class="{
                                    'opacity-100':
                                        form.scenario_id === scenario.id,
                                }"
                            >
                                选择这个情境
                                <ArrowRight class="size-3.5" />
                            </span>
                        </button>
                    </div>
                    <InputError :message="form.errors.scenario_id" />
                    <InputError :message="usageError" />

                    <Card v-if="selectedScenario" class="border-primary/20">
                        <CardHeader>
                            <CardTitle class="text-base">
                                {{ selectedScenario.title }}
                            </CardTitle>
                            <CardDescription>
                                {{ selectedScenario.situation_prompt }}
                            </CardDescription>
                        </CardHeader>
                    </Card>

                    <Card v-if="canStartTraining">
                        <CardContent class="grid gap-4 pt-6">
                            <div v-if="captcha" class="grid gap-2">
                                <Label for="captcha-answer">
                                    验证码：{{ captcha.question }}
                                </Label>
                                <Input
                                    id="captcha-answer"
                                    v-model="form.captcha_answer"
                                    required
                                    inputmode="numeric"
                                    autocomplete="off"
                                    placeholder="请输入计算结果"
                                />
                                <InputError
                                    :message="form.errors.captcha_answer"
                                />
                            </div>
                            <div
                                class="flex flex-col gap-3 border-t pt-4 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <p
                                    class="flex items-center gap-2 text-xs text-muted-foreground"
                                >
                                    <ShieldCheck class="size-4" />
                                    训练会话将在 30 天后过期
                                </p>
                                <Button
                                    type="submit"
                                    :disabled="
                                        form.processing ||
                                        !form.scenario_id ||
                                        !form.captcha_answer ||
                                        !hasAvailableQuota
                                    "
                                >
                                    {{
                                        form.processing
                                            ? '正在创建会话...'
                                            : '进入训练对话'
                                    }}
                                    <ArrowRight class="size-4" />
                                </Button>
                            </div>
                        </CardContent>
                    </Card>

                    <Card v-else>
                        <CardContent class="grid gap-4 pt-6">
                            <div class="grid gap-2">
                                <p class="font-medium">
                                    登录并验证邮箱后开始训练
                                </p>
                                <p
                                    class="text-sm leading-6 text-muted-foreground"
                                >
                                    匿名访客可以浏览训练场景，但不能创建会话或调用
                                    AI。注册并完成邮箱验证后即可开始训练。
                                </p>
                            </div>
                            <div class="flex flex-wrap gap-3 border-t pt-4">
                                <Button v-if="!user" as-child>
                                    <Link :href="login()">学员登录</Link>
                                </Button>
                                <Button
                                    v-if="!user"
                                    variant="secondary"
                                    as-child
                                >
                                    <Link :href="register()">创建账号</Link>
                                </Button>
                                <Button v-else as-child>
                                    <Link :href="verificationNotice()">
                                        完成邮箱验证
                                    </Link>
                                </Button>
                                <Button variant="outline" as-child>
                                    <Link :href="home()">返回首页</Link>
                                </Button>
                            </div>
                        </CardContent>
                    </Card>
                </form>
            </section>
        </div>
    </main>
</template>
