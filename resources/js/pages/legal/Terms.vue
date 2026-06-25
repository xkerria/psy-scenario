<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { home } from '@/routes';

defineProps<{ version: string }>();
</script>

<template>
    <Head title="用户协议" />

    <main class="min-h-screen bg-background px-4 py-10 text-foreground">
        <article class="mx-auto grid max-w-3xl gap-6">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-semibold">用户协议</h1>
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
                    <h2 class="font-semibold">服务范围</h2>
                    <p class="mt-2 text-muted-foreground">
                        PsyScenario
                        用于沟通技能训练，不提供心理诊断、医疗建议或紧急援助。
                    </p>
                </section>
                <section>
                    <h2 class="font-semibold">账号使用</h2>
                    <p class="mt-2 text-muted-foreground">
                        用户应提供可验证的邮箱，不得批量注册、共享账号、绕过使用额度或干扰服务运行。
                    </p>
                </section>
                <section>
                    <h2 class="font-semibold">内容责任</h2>
                    <p class="mt-2 text-muted-foreground">
                        请勿提交他人身份信息、违法内容或与训练无关的敏感资料。系统会对训练内容进行安全分类，并可能在必要时由具备审查权限的管理员查看训练内容。
                    </p>
                </section>
                <section>
                    <h2 class="font-semibold">训练数据</h2>
                    <p class="mt-2 text-muted-foreground">
                        学员可以下载或删除自己的训练数据。删除账号时，系统会同步删除或匿名化与账号关联的训练数据，法律要求或安全审计需要保留的最小记录除外。
                    </p>
                </section>
                <section>
                    <h2 class="font-semibold">服务限制</h2>
                    <p class="mt-2 text-muted-foreground">
                        为控制成本和保障稳定性，系统可以执行频率限制、训练额度和全站
                        AI 预算熔断。
                    </p>
                </section>
            </div>
        </article>
    </main>
</template>
