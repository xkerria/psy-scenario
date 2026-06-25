<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    CheckCircle2,
    Clock3,
    Mail,
    Send,
    ShieldBan,
    ShieldCheck,
    UserPlus,
    Users,
} from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    freeze,
    index,
    invite,
    store,
    verifyEmail,
} from '@/routes/admin/learners';

type Learner = {
    id: string;
    name: string;
    email: string;
    registration_source: string;
    email_verified_at: string | null;
    invited_at: string | null;
    frozen_at: string | null;
    frozen_reason: string | null;
    training_sessions_count: number;
    created_at: string | null;
};

type Pagination = {
    data: Learner[];
    from: number | null;
    to: number | null;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

defineProps<{
    learners: Pagination;
    stats: {
        total: number;
        verified: number;
        pending: number;
        active: number;
        frozen: number;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: '学员管理',
                href: index(),
            },
        ],
    },
});

const form = useForm({
    name: '',
    email: '',
    send_invitation: true,
    mark_verified: false,
});

const submit = () => {
    form.submit(store(), {
        onSuccess: () => form.reset(),
    });
};

const sendInvitation = (learner: Learner) => {
    router.post(invite(learner.id));
};

const markVerified = (learner: Learner) => {
    router.post(verifyEmail(learner.id));
};

const toggleFrozen = (learner: Learner) => {
    router.patch(freeze(learner.id), {
        frozen: !learner.frozen_at,
        reason: learner.frozen_at ? null : '管理员手动冻结',
    });
};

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
    }).format(new Date(value));
};
</script>

<template>
    <Head title="学员管理" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <Heading
            title="邀请制学员"
            description="创建学员账号、发送密码设置邀请，管理邮箱验证和异常账户冻结状态。"
        />

        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <Card>
                <CardContent class="flex items-center justify-between p-4">
                    <div>
                        <p class="text-sm text-muted-foreground">学员总数</p>
                        <p class="mt-2 text-2xl font-semibold">
                            {{ stats.total }}
                        </p>
                    </div>
                    <Users class="size-5 text-muted-foreground" />
                </CardContent>
            </Card>
            <Card>
                <CardContent class="flex items-center justify-between p-4">
                    <div>
                        <p class="text-sm text-muted-foreground">已验证</p>
                        <p class="mt-2 text-2xl font-semibold">
                            {{ stats.verified }}
                        </p>
                    </div>
                    <CheckCircle2 class="size-5 text-muted-foreground" />
                </CardContent>
            </Card>
            <Card>
                <CardContent class="flex items-center justify-between p-4">
                    <div>
                        <p class="text-sm text-muted-foreground">待验证</p>
                        <p class="mt-2 text-2xl font-semibold">
                            {{ stats.pending }}
                        </p>
                    </div>
                    <Clock3 class="size-5 text-muted-foreground" />
                </CardContent>
            </Card>
            <Card>
                <CardContent class="flex items-center justify-between p-4">
                    <div>
                        <p class="text-sm text-muted-foreground">冻结账号</p>
                        <p class="mt-2 text-2xl font-semibold">
                            {{ stats.frozen }}
                        </p>
                    </div>
                    <ShieldBan class="size-5 text-muted-foreground" />
                </CardContent>
            </Card>
        </section>

        <Card>
            <CardHeader>
                <CardTitle>创建学员账号</CardTitle>
            </CardHeader>
            <CardContent>
                <form
                    class="grid gap-5 lg:grid-cols-[1fr_1.2fr_auto]"
                    @submit.prevent="submit"
                >
                    <div class="grid gap-2">
                        <Label for="learner-name">姓名</Label>
                        <Input
                            id="learner-name"
                            v-model="form.name"
                            required
                            autocomplete="off"
                            placeholder="学员姓名"
                        />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="learner-email">邮箱</Label>
                        <Input
                            id="learner-email"
                            v-model="form.email"
                            required
                            type="email"
                            autocomplete="off"
                            placeholder="learner@example.com"
                        />
                        <InputError :message="form.errors.email" />
                    </div>

                    <div class="flex items-end">
                        <Button type="submit" :disabled="form.processing">
                            <UserPlus class="size-4" />
                            {{ form.processing ? '创建中...' : '创建学员' }}
                        </Button>
                    </div>

                    <div
                        class="grid gap-3 border-t pt-4 text-sm lg:col-span-3 lg:grid-cols-2"
                    >
                        <label class="flex items-start gap-3">
                            <input
                                v-model="form.send_invitation"
                                type="checkbox"
                                class="mt-1"
                            />
                            <span>
                                创建后发送密码设置与邮箱验证邮件。学员设置密码后可登录。
                            </span>
                        </label>
                        <label class="flex items-start gap-3">
                            <input
                                v-model="form.mark_verified"
                                type="checkbox"
                                class="mt-1"
                            />
                            <span>
                                由管理员直接标记邮箱已验证。仅在已线下确认邮箱归属时使用。
                            </span>
                        </label>
                    </div>
                </form>
            </CardContent>
        </Card>

        <section class="overflow-hidden rounded-md border">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[64rem] text-sm">
                    <thead class="border-b bg-muted/40 text-left">
                        <tr>
                            <th class="px-4 py-3 font-medium">学员</th>
                            <th class="px-4 py-3 font-medium">邮箱状态</th>
                            <th class="px-4 py-3 font-medium">账号状态</th>
                            <th class="px-4 py-3 font-medium">来源</th>
                            <th class="px-4 py-3 font-medium">邀请时间</th>
                            <th class="px-4 py-3 font-medium">训练次数</th>
                            <th class="px-4 py-3 text-right font-medium">
                                操作
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="learner in learners.data" :key="learner.id">
                            <td class="px-4 py-3">
                                <p class="font-medium">{{ learner.name }}</p>
                                <p class="text-muted-foreground">
                                    {{ learner.email }}
                                </p>
                            </td>
                            <td class="px-4 py-3">
                                <Badge
                                    :variant="
                                        learner.email_verified_at
                                            ? 'secondary'
                                            : 'outline'
                                    "
                                >
                                    {{
                                        learner.email_verified_at
                                            ? '已验证'
                                            : '待验证'
                                    }}
                                </Badge>
                            </td>
                            <td class="px-4 py-3">
                                <Badge
                                    :variant="
                                        learner.frozen_at
                                            ? 'default'
                                            : 'outline'
                                    "
                                >
                                    {{
                                        learner.frozen_at ? '已冻结' : '正常'
                                    }}
                                </Badge>
                                <p
                                    v-if="learner.frozen_reason"
                                    class="mt-1 max-w-48 truncate text-xs text-muted-foreground"
                                >
                                    {{ learner.frozen_reason }}
                                </p>
                            </td>
                            <td class="px-4 py-3">
                                <Badge variant="outline">
                                    {{
                                        learner.registration_source ===
                                        'invited'
                                            ? '管理员邀请'
                                            : '公开注册'
                                    }}
                                </Badge>
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {{ formatDate(learner.invited_at) }}
                            </td>
                            <td class="px-4 py-3">
                                {{ learner.training_sessions_count }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-2">
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        @click="sendInvitation(learner)"
                                    >
                                        <Send class="size-4" />
                                        {{
                                            learner.invited_at
                                                ? '重发邀请'
                                                : '发送邀请'
                                        }}
                                    </Button>
                                    <Button
                                        v-if="!learner.email_verified_at"
                                        size="sm"
                                        variant="secondary"
                                        @click="markVerified(learner)"
                                    >
                                        <Mail class="size-4" />
                                        标记已验证
                                    </Button>
                                    <Button
                                        size="sm"
                                        :variant="
                                            learner.frozen_at
                                                ? 'secondary'
                                                : 'outline'
                                        "
                                        @click="toggleFrozen(learner)"
                                    >
                                        <component
                                            :is="
                                                learner.frozen_at
                                                    ? ShieldCheck
                                                    : ShieldBan
                                            "
                                            class="size-4"
                                        />
                                        {{
                                            learner.frozen_at
                                                ? '解冻'
                                                : '冻结'
                                        }}
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="learners.data.length === 0">
                            <td
                                colspan="7"
                                class="px-4 py-10 text-center text-muted-foreground"
                            >
                                尚未创建学员账号。
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="learners.total > 0"
                class="flex items-center justify-between gap-4 border-t px-4 py-3 text-sm"
            >
                <p class="text-muted-foreground">
                    显示 {{ learners.from }}–{{ learners.to }}，共
                    {{ learners.total }} 位
                </p>
                <div class="flex gap-2">
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="!learners.prev_page_url"
                        as-child
                    >
                        <Link :href="learners.prev_page_url ?? index()">
                            上一页
                        </Link>
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="!learners.next_page_url"
                        as-child
                    >
                        <Link :href="learners.next_page_url ?? index()">
                            下一页
                        </Link>
                    </Button>
                </div>
            </div>
        </section>
    </div>
</template>
