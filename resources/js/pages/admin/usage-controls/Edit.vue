<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Bot,
    BotOff,
    Gauge,
    Network,
    Save,
    Users,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import Heading from '@/components/Heading.vue';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit, mode, update } from '@/routes/admin/usage-controls';

type Setting = {
    llm_mode: 'live' | 'fake';
    user_session_hourly_limit: number;
    user_session_daily_limit: number;
    user_session_monthly_limit: number;
    user_daily_token_limit: number;
    user_monthly_token_limit: number;
    ip_hourly_request_limit: number;
    max_processing_sessions_per_user: number;
    site_daily_token_budget: number;
    site_monthly_token_budget: number;
};

type Provider = {
    id: string;
    name: string;
    model: string | null;
    is_enabled: boolean;
    is_default: boolean;
    requests_per_minute: number;
    max_concurrent_requests: number;
};

const props = defineProps<{
    setting: Setting;
    providers: Provider[];
    usage: {
        today_tokens: number;
        month_tokens: number;
        reserved_count: number;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: '配额与预算',
                href: edit(),
            },
        ],
    },
});

const form = useForm({
    user_session_hourly_limit: props.setting.user_session_hourly_limit,
    user_session_daily_limit: props.setting.user_session_daily_limit,
    user_session_monthly_limit: props.setting.user_session_monthly_limit,
    user_daily_token_limit: props.setting.user_daily_token_limit,
    user_monthly_token_limit: props.setting.user_monthly_token_limit,
    ip_hourly_request_limit: props.setting.ip_hourly_request_limit,
    max_processing_sessions_per_user:
        props.setting.max_processing_sessions_per_user,
    site_daily_token_budget: props.setting.site_daily_token_budget,
    site_monthly_token_budget: props.setting.site_monthly_token_budget,
    providers: props.providers.map((provider) => ({
        id: provider.id,
        requests_per_minute: provider.requests_per_minute,
        max_concurrent_requests: provider.max_concurrent_requests,
    })),
});

const modeDialogOpen = ref(false);
const nextMode = computed(() =>
    props.setting.llm_mode === 'live' ? 'fake' : 'live',
);
const modeForm = useForm({
    llm_mode: nextMode.value,
});

const dailyPercent = computed(() =>
    Math.min(
        100,
        Math.round(
            (props.usage.today_tokens / props.setting.site_daily_token_budget) *
                100,
        ),
    ),
);
const monthlyPercent = computed(() =>
    Math.min(
        100,
        Math.round(
            (props.usage.month_tokens /
                props.setting.site_monthly_token_budget) *
                100,
        ),
    ),
);

function submit() {
    form.submit(update(), {
        preserveScroll: true,
    });
}

function openModeDialog() {
    modeForm.llm_mode = nextMode.value;
    modeDialogOpen.value = true;
}

function confirmModeChange() {
    modeForm.submit(mode(), {
        preserveScroll: true,
        onSuccess: () => {
            modeDialogOpen.value = false;
        },
    });
}

function formatNumber(value: number): string {
    return value.toLocaleString('zh-CN');
}
</script>

<template>
    <Head title="配额与预算" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:justify-between">
            <Heading
                title="配额与预算"
                description="统一管理训练配额、Token 预算和上游 Provider 保护。"
            />
            <Badge
                :variant="setting.llm_mode === 'live' ? 'secondary' : 'outline'"
                class="h-fit w-fit gap-2"
            >
                <Bot v-if="setting.llm_mode === 'live'" class="size-4" />
                <BotOff v-else class="size-4" />
                {{ setting.llm_mode === 'live' ? 'Live 模式' : 'Fake 模式' }}
            </Badge>
        </div>

        <Card
            :class="
                setting.llm_mode === 'live'
                    ? 'border-amber-500/40'
                    : 'border-emerald-500/40'
            "
        >
            <CardHeader
                class="gap-3 sm:flex-row sm:items-start sm:justify-between"
            >
                <div class="space-y-1.5">
                    <CardTitle class="flex items-center gap-2">
                        <AlertTriangle
                            v-if="setting.llm_mode === 'live'"
                            class="size-5 text-amber-600"
                        />
                        <BotOff v-else class="size-5 text-emerald-600" />
                        真实 LLM 紧急开关
                    </CardTitle>
                    <CardDescription>
                        {{
                            setting.llm_mode === 'live'
                                ? '真实模型调用已开启。切换后，新任务将使用确定性 Fake 生成器。'
                                : '真实模型调用已停止。训练仍可使用 Fake 生成器继续。'
                        }}
                    </CardDescription>
                </div>
                <Button
                    :variant="
                        setting.llm_mode === 'live' ? 'destructive' : 'default'
                    "
                    class="shrink-0"
                    @click="openModeDialog"
                >
                    <BotOff v-if="setting.llm_mode === 'live'" class="size-4" />
                    <Bot v-else class="size-4" />
                    {{
                        setting.llm_mode === 'live'
                            ? '停止真实 LLM'
                            : '恢复真实 LLM'
                    }}
                </Button>
            </CardHeader>
            <CardContent>
                <Alert>
                    <AlertTitle>切换范围</AlertTitle>
                    <AlertDescription>
                        停止后会立即释放尚未执行的 Token
                        预留。已经发送给上游的请求无法撤回。
                    </AlertDescription>
                </Alert>
            </CardContent>
        </Card>

        <section class="grid gap-4 md:grid-cols-3">
            <Card>
                <CardHeader class="pb-3">
                    <CardDescription>今日全站 Token</CardDescription>
                    <CardTitle>
                        {{ formatNumber(usage.today_tokens) }} /
                        {{ formatNumber(setting.site_daily_token_budget) }}
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="h-2 overflow-hidden rounded-full bg-muted">
                        <div
                            class="h-full rounded-full bg-primary"
                            :class="{ 'bg-destructive': dailyPercent >= 90 }"
                            :style="{ width: `${dailyPercent}%` }"
                        />
                    </div>
                    <p class="mt-2 text-xs text-muted-foreground">
                        已使用 {{ dailyPercent }}%
                    </p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-3">
                    <CardDescription>本月全站 Token</CardDescription>
                    <CardTitle>
                        {{ formatNumber(usage.month_tokens) }} /
                        {{ formatNumber(setting.site_monthly_token_budget) }}
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="h-2 overflow-hidden rounded-full bg-muted">
                        <div
                            class="h-full rounded-full bg-primary"
                            :class="{ 'bg-destructive': monthlyPercent >= 90 }"
                            :style="{ width: `${monthlyPercent}%` }"
                        />
                    </div>
                    <p class="mt-2 text-xs text-muted-foreground">
                        已使用 {{ monthlyPercent }}%
                    </p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-3">
                    <CardDescription>等待执行的预留</CardDescription>
                    <CardTitle>{{ usage.reserved_count }} 项</CardTitle>
                </CardHeader>
                <CardContent>
                    <p class="text-sm text-muted-foreground">
                        切换 Fake 模式时会立即释放。
                    </p>
                </CardContent>
            </Card>
        </section>

        <form class="grid gap-6" @submit.prevent="submit">
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <Users class="size-5" />
                        用户训练配额
                    </CardTitle>
                    <CardDescription>
                        管理员账号不受用户级限制，但仍受全站预算保护。
                    </CardDescription>
                </CardHeader>
                <CardContent class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="grid gap-2">
                        <Label for="hourly-sessions">每小时训练次数</Label>
                        <Input
                            id="hourly-sessions"
                            v-model.number="form.user_session_hourly_limit"
                            type="number"
                            min="1"
                        />
                        <InputError
                            :message="form.errors.user_session_hourly_limit"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="daily-sessions">每日训练次数</Label>
                        <Input
                            id="daily-sessions"
                            v-model.number="form.user_session_daily_limit"
                            type="number"
                            min="1"
                        />
                        <InputError
                            :message="form.errors.user_session_daily_limit"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="monthly-sessions">每月训练次数</Label>
                        <Input
                            id="monthly-sessions"
                            v-model.number="form.user_session_monthly_limit"
                            type="number"
                            min="1"
                        />
                        <InputError
                            :message="form.errors.user_session_monthly_limit"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="processing-sessions">最大处理中会话</Label>
                        <Input
                            id="processing-sessions"
                            v-model.number="
                                form.max_processing_sessions_per_user
                            "
                            type="number"
                            min="1"
                        />
                        <InputError
                            :message="
                                form.errors.max_processing_sessions_per_user
                            "
                        />
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <Gauge class="size-5" />
                        Token 额度与全站预算
                    </CardTitle>
                    <CardDescription>
                        预算在任务入队前按估算值预留，完成后按实际用量修正。
                    </CardDescription>
                </CardHeader>
                <CardContent class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="grid gap-2">
                        <Label for="user-daily-tokens">用户每日 Token</Label>
                        <Input
                            id="user-daily-tokens"
                            v-model.number="form.user_daily_token_limit"
                            type="number"
                            min="1"
                        />
                        <InputError
                            :message="form.errors.user_daily_token_limit"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="user-monthly-tokens">用户每月 Token</Label>
                        <Input
                            id="user-monthly-tokens"
                            v-model.number="form.user_monthly_token_limit"
                            type="number"
                            min="1"
                        />
                        <InputError
                            :message="form.errors.user_monthly_token_limit"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="site-daily-tokens">全站每日预算</Label>
                        <Input
                            id="site-daily-tokens"
                            v-model.number="form.site_daily_token_budget"
                            type="number"
                            min="1"
                        />
                        <InputError
                            :message="form.errors.site_daily_token_budget"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="site-monthly-tokens">全站每月预算</Label>
                        <Input
                            id="site-monthly-tokens"
                            v-model.number="form.site_monthly_token_budget"
                            type="number"
                            min="1"
                        />
                        <InputError
                            :message="form.errors.site_monthly_token_budget"
                        />
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <Network class="size-5" />
                        网络联合限流
                    </CardTitle>
                    <CardDescription>
                        同一 IP 下的登录用户共享同一个小时限流桶。
                    </CardDescription>
                </CardHeader>
                <CardContent class="max-w-sm">
                    <div class="grid gap-2">
                        <Label for="ip-hourly-limit">每 IP 每小时请求数</Label>
                        <Input
                            id="ip-hourly-limit"
                            v-model.number="form.ip_hourly_request_limit"
                            type="number"
                            min="1"
                        />
                        <InputError
                            :message="form.errors.ip_hourly_request_limit"
                        />
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Provider 队列保护</CardTitle>
                    <CardDescription>
                        每分钟请求数限制上游速率，并发数限制同时占用的 Worker。
                    </CardDescription>
                </CardHeader>
                <CardContent class="grid gap-4">
                    <div
                        v-for="(provider, index) in providers"
                        :key="provider.id"
                        class="grid gap-4 rounded-md border p-4 lg:grid-cols-[minmax(0,1fr)_12rem_12rem] lg:items-end"
                    >
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-medium">{{ provider.name }}</p>
                                <Badge
                                    v-if="provider.is_default"
                                    variant="secondary"
                                >
                                    当前默认
                                </Badge>
                                <Badge
                                    v-else-if="!provider.is_enabled"
                                    variant="outline"
                                >
                                    未启用
                                </Badge>
                            </div>
                            <p
                                class="mt-1 truncate text-sm text-muted-foreground"
                            >
                                {{ provider.model ?? '尚未选择模型' }}
                            </p>
                        </div>
                        <div class="grid gap-2">
                            <Label :for="`provider-rpm-${provider.id}`">
                                每分钟请求数
                            </Label>
                            <Input
                                :id="`provider-rpm-${provider.id}`"
                                v-model.number="
                                    form.providers[index].requests_per_minute
                                "
                                type="number"
                                min="1"
                            />
                            <InputError
                                :message="
                                    form.errors[
                                        `providers.${index}.requests_per_minute`
                                    ]
                                "
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label :for="`provider-concurrency-${provider.id}`">
                                最大并发数
                            </Label>
                            <Input
                                :id="`provider-concurrency-${provider.id}`"
                                v-model.number="
                                    form.providers[index]
                                        .max_concurrent_requests
                                "
                                type="number"
                                min="1"
                            />
                            <InputError
                                :message="
                                    form.errors[
                                        `providers.${index}.max_concurrent_requests`
                                    ]
                                "
                            />
                        </div>
                    </div>
                </CardContent>
            </Card>

            <div
                class="sticky bottom-4 flex justify-end rounded-lg border bg-background/95 p-3 shadow-sm backdrop-blur"
            >
                <Button type="submit" :disabled="form.processing">
                    <Save class="size-4" />
                    {{ form.processing ? '保存中...' : '保存配额设置' }}
                </Button>
            </div>
        </form>

        <Dialog v-model:open="modeDialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {{
                            nextMode === 'fake'
                                ? '确认停止真实 LLM？'
                                : '确认恢复真实 LLM？'
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            nextMode === 'fake'
                                ? '新任务将立即改用 Fake 生成器，所有等待中的 Token 预留会被释放。'
                                : '新任务将重新使用当前默认 Provider，并恢复预算和速率限制。'
                        }}
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button
                        variant="outline"
                        :disabled="modeForm.processing"
                        @click="modeDialogOpen = false"
                    >
                        取消
                    </Button>
                    <Button
                        :variant="
                            nextMode === 'fake' ? 'destructive' : 'default'
                        "
                        :disabled="modeForm.processing"
                        @click="confirmModeChange"
                    >
                        {{
                            modeForm.processing
                                ? '切换中...'
                                : nextMode === 'fake'
                                  ? '停止真实 LLM'
                                  : '恢复真实 LLM'
                        }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
