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
                        训练输入、场景上下文和必要的历史轮次可能发送给当前配置的第三方
                        LLM 提供商，用于安全分类、角色扮演、反馈和报告生成。系统不会向前端返回已保存的
                        LLM API Key。
                    </p>
                </section>
                <section>
                    <h2 class="font-semibold">用途</h2>
                    <p class="mt-2 text-muted-foreground">
                        数据用于提供训练反馈、保障内容安全、控制滥用、分析产品漏斗和改善服务质量。产品分析事件只记录来源、转化和使用状态，不记录学员原始消息、完整
                        Prompt 或模型原始输出。
                    </p>
                </section>
                <section>
                    <h2 class="font-semibold">保存期限</h2>
                    <p class="mt-2 text-muted-foreground">
                        新训练记录默认设置到期时间，系统会定期清理过期训练数据。诊断和用量台账仅保存提供商、模型、状态、延迟、Token
                        计数和脱敏错误分类等最小必要信息。
                    </p>
                </section>
                <section>
                    <h2 class="font-semibold">用户权利</h2>
                    <p class="mt-2 text-muted-foreground">
                        学员可以查看、继续、下载或删除自己的训练记录，并可通过账号设置删除账号。账号删除后，关联训练数据将被删除或匿名化。
                    </p>
                </section>
            </div>
        </article>
    </main>
</template>
