<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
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
import { home } from '@/routes';
import { store } from '@/routes/training/sessions';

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

const props = defineProps<{
    topic: Topic;
    scenarios: Scenario[];
    concerns: Record<string, string>;
    goals: Record<string, string>;
    aiProvider: string | null;
}>();

const firstScenarioId = props.scenarios[0]?.id ?? '';
const firstConcern = Object.keys(props.concerns)[0] ?? '';
const firstGoal = Object.keys(props.goals)[0] ?? '';

const form = useForm({
    scenario_id: firstScenarioId,
    concern: firstConcern,
    goal: firstGoal,
    original_response: '',
    consent_accepted: false,
});

const selectedScenario = computed(() =>
    props.scenarios.find((scenario) => scenario.id === form.scenario_id),
);

function submit() {
    form.submit(store());
}
</script>

<template>
    <Head title="寝室沟通训练" />

    <main
        class="min-h-screen bg-[#f8f7f4] px-4 py-8 text-[#1b1b18] sm:px-6 lg:px-8 dark:bg-[#0a0a0a] dark:text-[#EDEDEC]"
    >
        <div class="mx-auto flex max-w-5xl flex-col gap-8">
            <header
                class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex flex-col gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <Badge>AI 心理技能训练 · v{{ topic.version }}</Badge>
                        <Badge variant="outline">
                            {{
                                aiProvider
                                    ? `${aiProvider} 已就绪`
                                    : '本地规则回退可用'
                            }}
                        </Badge>
                    </div>
                    <h1
                        class="text-3xl font-semibold tracking-tight sm:text-4xl"
                    >
                        {{ topic.title }}
                    </h1>
                    <p class="max-w-2xl text-base text-muted-foreground">
                        {{ topic.description }}
                    </p>
                </div>
                <Button variant="outline" as-child>
                    <Link :href="home()">返回首页</Link>
                </Button>
            </header>

            <form class="grid gap-6" @submit.prevent="submit">
                <Card>
                    <CardHeader>
                        <CardTitle>1. 选择一个具体情境</CardTitle>
                        <CardDescription>
                            先从真实、常见、低风险的寝室冲突开始练习。
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="grid gap-4 md:grid-cols-3">
                        <label
                            v-for="scenario in scenarios"
                            :key="scenario.id"
                            class="cursor-pointer rounded-xl border p-4 transition hover:border-primary/60"
                            :class="{
                                'border-primary bg-primary/5 ring-2 ring-primary/20':
                                    form.scenario_id === scenario.id,
                            }"
                        >
                            <input
                                v-model="form.scenario_id"
                                class="sr-only"
                                name="scenario_id"
                                type="radio"
                                :value="scenario.id"
                            />
                            <span class="font-medium">{{
                                scenario.title
                            }}</span>
                            <span
                                class="mt-2 block text-sm text-muted-foreground"
                            >
                                {{ scenario.description }}
                            </span>
                        </label>
                        <InputError
                            class="md:col-span-3"
                            :message="form.errors.scenario_id"
                        />
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>2. 识别你的心理卡点</CardTitle>
                    </CardHeader>
                    <CardContent
                        class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <label
                            v-for="(label, key) in concerns"
                            :key="key"
                            class="cursor-pointer rounded-lg border px-4 py-3 text-sm transition hover:border-primary/60"
                            :class="{
                                'border-primary bg-primary/5 text-primary':
                                    form.concern === key,
                            }"
                        >
                            <input
                                v-model="form.concern"
                                class="sr-only"
                                name="concern"
                                type="radio"
                                :value="key"
                            />
                            {{ label }}
                        </label>
                        <InputError
                            class="sm:col-span-2 lg:col-span-3"
                            :message="form.errors.concern"
                        />
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>3. 明确这次沟通目标</CardTitle>
                    </CardHeader>
                    <CardContent
                        class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <label
                            v-for="(label, key) in goals"
                            :key="key"
                            class="cursor-pointer rounded-lg border px-4 py-3 text-sm transition hover:border-primary/60"
                            :class="{
                                'border-primary bg-primary/5 text-primary':
                                    form.goal === key,
                            }"
                        >
                            <input
                                v-model="form.goal"
                                class="sr-only"
                                name="goal"
                                type="radio"
                                :value="key"
                            />
                            {{ label }}
                        </label>
                        <InputError
                            class="sm:col-span-2 lg:col-span-3"
                            :message="form.errors.goal"
                        />
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>4. 写下你的第一句话</CardTitle>
                        <CardDescription>
                            请写你真实可能说出口的一句话。AI
                            会结合情境、卡点和目标给出具体反馈，不需要一开始就写得完美。
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="grid gap-4">
                        <textarea
                            v-model="form.original_response"
                            class="min-h-32 rounded-lg border bg-background p-3 text-sm shadow-xs transition outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                            maxlength="500"
                            :placeholder="
                                selectedScenario?.response_starter ??
                                '写下你真实可能说出口的一句话。'
                            "
                        />
                        <div
                            class="flex items-center justify-between text-xs text-muted-foreground"
                        >
                            <InputError
                                :message="form.errors.original_response"
                            />
                            <span>{{ form.original_response.length }}/500</span>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent
                        class="flex flex-col gap-4 pt-6 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <label
                            class="flex items-start gap-3 text-sm text-muted-foreground"
                        >
                            <input
                                v-model="form.consent_accepted"
                                class="mt-1"
                                type="checkbox"
                            />
                            <span>
                                我了解本工具只用于沟通技能训练，不提供心理诊断；输入内容可能发送给当前配置的
                                AI
                                服务用于生成反馈，请勿填写姓名、学号、手机号等身份信息。
                            </span>
                        </label>
                        <Button
                            class="shrink-0"
                            type="submit"
                            :disabled="form.processing"
                        >
                            {{
                                form.processing
                                    ? '正在创建会话...'
                                    : '提交并开始 AI 分析'
                            }}
                        </Button>
                    </CardContent>
                    <CardContent
                        v-if="form.errors.consent_accepted"
                        class="pt-0"
                    >
                        <InputError :message="form.errors.consent_accepted" />
                    </CardContent>
                </Card>
            </form>
        </div>
    </main>
</template>
