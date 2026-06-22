<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { home } from '@/routes';

defineProps<{ version: string }>();
</script>

<template>
    <Head title="隐私政策" />

    <main class="min-h-screen bg-background px-4 py-10 text-foreground">
        <article class="mx-auto grid max-w-3xl gap-6">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-semibold">隐私政策</h1>
                    <p class="mt-2 text-sm text-muted-foreground">
                        当前版本：{{ version }}
                    </p>
                </div>
                <Button variant="outline" as-child>
                    <Link :href="home()">返回首页</Link>
                </Button>
            </div>

            <div class="grid gap-5 rounded-xl border bg-card p-6 leading-7">
                <section>
                    <h2 class="font-semibold">收集的信息</h2>
                    <p class="mt-2 text-muted-foreground">
                        系统保存账号邮箱、训练记录、协议同意版本、必要的安全与运行诊断，以及
                        UTM 等非敏感推广来源信息。
                    </p>
                </section>
                <section>
                    <h2 class="font-semibold">AI 数据处理</h2>
                    <p class="mt-2 text-muted-foreground">
                        训练输入可能发送给当前配置的第三方 AI
                        提供商。请勿输入姓名、学号、手机号等可识别个人的信息。
                    </p>
                </section>
                <section>
                    <h2 class="font-semibold">用途</h2>
                    <p class="mt-2 text-muted-foreground">
                        数据用于提供训练反馈、保障内容安全、控制滥用、分析产品漏斗和改善服务质量。
                    </p>
                </section>
                <section>
                    <h2 class="font-semibold">用户权利</h2>
                    <p class="mt-2 text-muted-foreground">
                        学员可以查看、继续或删除自己的训练记录，并可通过账号设置申请删除账号。
                    </p>
                </section>
            </div>
        </article>
    </main>
</template>
