<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    layout: {
        title: '登录 PsyScenario',
        description: '使用邮箱和密码登录，或创建新的学员账号',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
    captcha: {
        purpose: string;
        question: string;
        expires_seconds: number;
    };
}>();
</script>

<template>
    <Head title="登录" />

    <div
        v-if="status"
        class="mb-4 text-center text-sm font-medium text-green-600"
    >
        {{ status }}
    </div>

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="email">邮箱</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    required
                    autofocus
                    :tabindex="1"
                    autocomplete="email"
                    placeholder="email@example.com"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <div class="flex items-center justify-between">
                    <Label for="password">密码</Label>
                    <TextLink
                        v-if="canResetPassword"
                        :href="request()"
                        class="text-sm"
                        :tabindex="5"
                    >
                        忘记密码？
                    </TextLink>
                </div>
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    :tabindex="2"
                    autocomplete="current-password"
                    placeholder="Password"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="flex items-center justify-between">
                <Label for="remember" class="flex items-center space-x-3">
                    <Checkbox id="remember" name="remember" :tabindex="3" />
                    <span>记住我</span>
                </Label>
            </div>

            <div class="grid gap-2">
                <Label for="captcha-answer">验证码：{{ captcha.question }}</Label>
                <Input
                    id="captcha-answer"
                    type="text"
                    name="captcha_answer"
                    required
                    inputmode="numeric"
                    autocomplete="off"
                    :tabindex="4"
                    placeholder="请输入计算结果"
                />
                <InputError :message="errors.captcha_answer" />
            </div>

            <Button
                type="submit"
                class="mt-4 w-full"
                :tabindex="5"
                :disabled="processing"
                data-test="login-button"
            >
                <Spinner v-if="processing" />
                登录
            </Button>
        </div>
    </Form>

    <p class="mt-6 text-center text-sm text-muted-foreground">
        还没有账号？
        <TextLink :href="register()" class="font-medium"> 立即注册 </TextLink>
    </p>
</template>
