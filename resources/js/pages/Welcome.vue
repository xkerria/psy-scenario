<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { LogOut } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { dashboard, login, logout, register } from '@/routes';
import { index as trainingIndex } from '@/routes/training';
import { index as learnerSessionsIndex } from '@/routes/training/sessions';
</script>

<template>
    <Head title="AI 心理技能训练" />

    <main
        class="min-h-screen bg-[#f8f7f4] px-4 py-8 text-[#1b1b18] sm:px-6 lg:px-8 dark:bg-[#0a0a0a] dark:text-[#EDEDEC]"
    >
        <div class="mx-auto flex max-w-6xl flex-col gap-10">
            <header class="flex items-center justify-between gap-4">
                <div class="font-semibold">PsyScenario</div>
                <nav class="flex items-center gap-3 text-sm">
                    <template v-if="$page.props.auth.user">
                        <Link
                            :href="
                                $page.props.auth.user.is_admin
                                    ? dashboard()
                                    : learnerSessionsIndex()
                            "
                            class="text-muted-foreground hover:text-foreground"
                        >
                            {{
                                $page.props.auth.user.is_admin
                                    ? 'Dashboard'
                                    : '我的训练'
                            }}
                        </Link>
                        <Link
                            :href="logout()"
                            method="post"
                            as="button"
                            class="inline-flex items-center gap-1 text-muted-foreground hover:text-foreground"
                        >
                            <LogOut class="h-3.5 w-3.5" />
                            登出
                        </Link>
                    </template>
                    <Link
                        v-else
                        :href="login()"
                        class="text-muted-foreground hover:text-foreground"
                    >
                        登录
                    </Link>
                </nav>
            </header>

            <section
                class="grid gap-8 py-10 lg:grid-cols-[1.1fr_0.9fr] lg:items-center"
            >
                <div class="flex flex-col gap-6">
                    <p
                        class="w-fit rounded-full border px-3 py-1 text-sm text-muted-foreground"
                    >
                        短流程 · 选项式交互 · Fake AI 反馈 · 训练报告
                    </p>
                    <div class="grid gap-4">
                        <h1
                            class="max-w-3xl text-4xl font-semibold tracking-tight sm:text-6xl"
                        >
                            AI 引导式心理技能训练小工具
                        </h1>
                        <p
                            class="max-w-2xl text-lg leading-8 text-muted-foreground"
                        >
                            第一版先聚焦寝室沟通场景。系统不做心理诊断，也不做自由陪聊，只引导学生完成一次结构化沟通训练。
                        </p>
                    </div>
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <Button size="lg" as-child>
                            <Link :href="trainingIndex()"
                                >开始寝室沟通训练</Link
                            >
                        </Button>
                        <Button size="lg" variant="outline" as-child>
                            <Link
                                :href="
                                    $page.props.auth.user
                                        ? $page.props.auth.user.is_admin
                                            ? dashboard()
                                            : learnerSessionsIndex()
                                        : login()
                                "
                            >
                                {{
                                    $page.props.auth.user
                                        ? $page.props.auth.user.is_admin
                                            ? '进入后台'
                                            : '查看我的训练'
                                        : '登录'
                                }}
                            </Link>
                        </Button>
                        <Button
                            v-if="!$page.props.auth.user"
                            size="lg"
                            variant="ghost"
                            as-child
                        >
                            <Link :href="register()">创建账号</Link>
                        </Button>
                    </div>
                </div>

                <Card class="bg-white/80 dark:bg-[#161615]">
                    <CardHeader>
                        <CardTitle>当前 MVP 范围</CardTitle>
                    </CardHeader>
                    <CardContent
                        class="grid gap-4 text-sm text-muted-foreground"
                    >
                        <div class="rounded-lg border p-4">
                            <p class="font-medium text-foreground">
                                统一 ULID 主键
                            </p>
                            <p class="mt-1">
                                业务模型和用户模型都使用 Laravel 原生
                                ULID，不暴露自增编号。
                            </p>
                        </div>
                        <div class="rounded-lg border p-4">
                            <p class="font-medium text-foreground">
                                开发期 Fake AI
                            </p>
                            <p class="mt-1">
                                先用规则化反馈跑通流程，未来可替换为 laravel/ai
                                + DeepSeek。
                            </p>
                        </div>
                        <div class="rounded-lg border p-4">
                            <p class="font-medium text-foreground">
                                注册与邮箱验证
                            </p>
                            <p class="mt-1">
                                匿名访客可浏览场景；注册并完成邮箱验证后，可训练、继续和管理自己的记录。
                            </p>
                        </div>
                    </CardContent>
                </Card>
            </section>
        </div>
    </main>
</template>
