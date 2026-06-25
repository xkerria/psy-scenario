<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { aiUsage, login, privacy, terms } from '@/routes';
import { store } from '@/routes/register';

const props = defineProps<{
    passwordRules: string;
    captcha: {
        purpose: string;
        question: string;
        expires_seconds: number;
    };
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

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    terms_accepted: false,
    privacy_accepted: false,
    ai_usage_accepted: false,
    training_disclaimer_accepted: false,
    captcha_answer: '',
});

const submit = () => {
    form.submit(store(), {
        onFinish: () =>
            form.reset('password', 'password_confirmation', 'captcha_answer'),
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

                <label class="flex items-start gap-3">
                    <input
                        v-model="form.training_disclaimer_accepted"
                        class="mt-1"
                        type="checkbox"
                    />
                    <span>
                        我了解本工具用于沟通技能训练，不提供心理诊断；训练内容可能发送给当前配置的
                        AI
                        服务，请勿填写姓名、学号、手机号等身份信息。
                    </span>
                </label>
                <InputError
                    :message="form.errors.training_disclaimer_accepted"
                />

                <p class="text-xs text-muted-foreground">
                    本次同意记录版本：{{ consentVersion }}
                </p>
            </div>

            <div class="grid gap-2">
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
                <InputError :message="form.errors.captcha_answer" />
            </div>

            <Button
                type="submit"
                class="w-full"
                :disabled="
                    form.processing ||
                    !form.terms_accepted ||
                    !form.privacy_accepted ||
                    !form.ai_usage_accepted ||
                    !form.training_disclaimer_accepted ||
                    !form.captcha_answer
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
