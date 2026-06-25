<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { aiUsage, login, privacy, terms } from '@/routes';
import { store } from '@/routes/register';

declare global {
    interface Window {
        turnstile?: {
            render: (
                element: HTMLElement,
                options: {
                    sitekey: string;
                    callback: (token: string) => void;
                    'expired-callback': () => void;
                    'error-callback': () => void;
                },
            ) => string;
            remove: (widgetId: string) => void;
            reset: (widgetId: string) => void;
        };
    }
}

const props = defineProps<{
    passwordRules: string;
    turnstileEnabled: boolean;
    turnstileSiteKey: string | null;
    consentVersion: string;
    termsVersion: string;
    privacyVersion: string;
    aiUsageVersion: string;
}>();

defineOptions({
    layout: {
        title: '创建学员账号',
        description: '注册后需要完成邮箱验证，才能创建和继续 AI 训练。',
    },
});

const turnstileContainer = ref<HTMLElement | null>(null);
let turnstileWidgetId: string | null = null;

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    terms_accepted: false,
    privacy_accepted: false,
    ai_usage_accepted: false,
    turnstile_token: '',
});

const renderTurnstile = () => {
    if (
        !props.turnstileEnabled ||
        !props.turnstileSiteKey ||
        !turnstileContainer.value ||
        !window.turnstile
    ) {
        return;
    }

    turnstileWidgetId = window.turnstile.render(turnstileContainer.value, {
        sitekey: props.turnstileSiteKey,
        callback: (token) => {
            form.turnstile_token = token;
            form.clearErrors('turnstile_token');
        },
        'expired-callback': () => {
            form.turnstile_token = '';
        },
        'error-callback': () => {
            form.turnstile_token = '';
        },
    });
};

onMounted(() => {
    if (!props.turnstileEnabled) {
        return;
    }

    const existingScript = document.querySelector<HTMLScriptElement>(
        'script[data-turnstile-script]',
    );

    if (existingScript) {
        if (window.turnstile) {
            renderTurnstile();
        } else {
            existingScript.addEventListener('load', renderTurnstile, {
                once: true,
            });
        }

        return;
    }

    const script = document.createElement('script');
    script.src =
        'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
    script.async = true;
    script.defer = true;
    script.dataset.turnstileScript = 'true';
    script.addEventListener('load', renderTurnstile, { once: true });
    document.head.appendChild(script);
});

onBeforeUnmount(() => {
    if (turnstileWidgetId && window.turnstile) {
        window.turnstile.remove(turnstileWidgetId);
    }
});

const submit = () => {
    form.submit(store(), {
        onError: () => {
            form.turnstile_token = '';

            if (turnstileWidgetId && window.turnstile) {
                window.turnstile.reset(turnstileWidgetId);
            }
        },
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="注册" />

    <form class="flex flex-col gap-6" @submit.prevent="submit">
        <div class="grid gap-5">
            <div class="grid gap-2">
                <Label for="name">姓名或昵称</Label>
                <Input
                    id="name"
                    v-model="form.name"
                    required
                    autofocus
                    autocomplete="name"
                    placeholder="你的称呼"
                />
                <InputError :message="form.errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">邮箱</Label>
                <Input
                    id="email"
                    v-model="form.email"
                    required
                    type="email"
                    autocomplete="email"
                    placeholder="email@example.com"
                />
                <InputError :message="form.errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="password">密码</Label>
                <PasswordInput
                    id="password"
                    v-model="form.password"
                    required
                    autocomplete="new-password"
                    placeholder="设置密码"
                />
                <p class="text-xs text-muted-foreground">
                    {{ passwordRules }}
                </p>
                <InputError :message="form.errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password-confirmation">确认密码</Label>
                <PasswordInput
                    id="password-confirmation"
                    v-model="form.password_confirmation"
                    required
                    autocomplete="new-password"
                    placeholder="再次输入密码"
                />
            </div>

            <div class="grid gap-3 text-sm">
                <label class="flex items-start gap-3">
                    <input
                        v-model="form.terms_accepted"
                        class="mt-1"
                        type="checkbox"
                    />
                    <span>
                        我已阅读并同意
                        <Link
                            :href="terms()"
                            class="font-medium text-primary underline"
                            target="_blank"
                        >
                            用户协议
                        </Link>
                        （版本 {{ termsVersion }}）
                    </span>
                </label>
                <InputError :message="form.errors.terms_accepted" />

                <label class="flex items-start gap-3">
                    <input
                        v-model="form.privacy_accepted"
                        class="mt-1"
                        type="checkbox"
                    />
                    <span>
                        我已阅读并同意
                        <Link
                            :href="privacy()"
                            class="font-medium text-primary underline"
                            target="_blank"
                        >
                            隐私政策
                        </Link>
                        （版本 {{ privacyVersion }}）
                    </span>
                </label>
                <InputError :message="form.errors.privacy_accepted" />

                <label class="flex items-start gap-3">
                    <input
                        v-model="form.ai_usage_accepted"
                        class="mt-1"
                        type="checkbox"
                    />
                    <span>
                        我已阅读并同意
                        <Link
                            :href="aiUsage()"
                            class="font-medium text-primary underline"
                            target="_blank"
                        >
                            AI 使用说明
                        </Link>
                        （版本 {{ aiUsageVersion }}）
                    </span>
                </label>
                <InputError :message="form.errors.ai_usage_accepted" />

                <p class="text-xs text-muted-foreground">
                    本次同意记录版本：{{ consentVersion }}
                </p>
            </div>

            <div v-if="turnstileEnabled" class="grid gap-2">
                <div ref="turnstileContainer" />
                <InputError :message="form.errors.turnstile_token" />
            </div>

            <Button
                type="submit"
                class="w-full"
                :disabled="
                    form.processing ||
                    !form.terms_accepted ||
                    !form.privacy_accepted ||
                    !form.ai_usage_accepted ||
                    (turnstileEnabled && !form.turnstile_token)
                "
            >
                <Spinner v-if="form.processing" />
                {{ form.processing ? '正在注册...' : '创建账号' }}
            </Button>
        </div>

        <p class="text-center text-sm text-muted-foreground">
            已有账号？
            <Link :href="login()" class="font-medium text-primary underline">
                登录
            </Link>
        </p>
    </form>
</template>
