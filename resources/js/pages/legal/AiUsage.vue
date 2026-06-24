<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { home, privacy, terms } from '@/routes';

defineProps<{ version: string }>();
</script>

<template>
    <Head title="AI 使用说明" />

    <main class="min-h-screen bg-background px-4 py-10 text-foreground">
        <article class="mx-auto grid max-w-3xl gap-6">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-semibold">AI 使用说明</h1>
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
                    <h2 class="font-semibold">使用范围</h2>
                    <p class="mt-2 text-muted-foreground">
                        PsyScenario 使用 AI 生成训练目标、角色扮演回复、每轮教练反馈、最终报告，并对学员消息进行安全分类。
                    </p>
                </section>
                <section>
                    <h2 class="font-semibold">发送给第三方 LLM 的数据</h2>
                    <p class="mt-2 text-muted-foreground">
                        系统可能向当前启用的第三方 LLM
                        提供商发送训练场景、学员选择的关切和目标、当前消息、必要的历史轮次，以及用于生成结构化结果的指令。请勿输入姓名、手机号、学号、住址、证件号或其他可识别个人身份的信息。
                    </p>
                </section>
                <section>
                    <h2 class="font-semibold">不会发送的内容</h2>
                    <p class="mt-2 text-muted-foreground">
                        系统不会把账号密码、邮箱验证令牌、管理员备注、已保存的 LLM API Key、产品分析事件或后台审计日志作为训练上下文发送给第三方
                        LLM。
                    </p>
                </section>
                <section>
                    <h2 class="font-semibold">人工审查</h2>
                    <p class="mt-2 text-muted-foreground">
                        管理员可能在安全审查、问题排查或服务支持需要时查看训练内容。训练内容查看受后台权限限制，并会记录审计日志。
                    </p>
                </section>
                <section>
                    <h2 class="font-semibold">相关文件</h2>
                    <p class="mt-2 text-muted-foreground">
                        继续使用服务前，请同时阅读
                        <Link :href="terms()" class="font-medium text-primary underline">
                            用户协议
                        </Link>
                        和
                        <Link
                            :href="privacy()"
                            class="font-medium text-primary underline"
                        >
                            隐私政策 </Link
                        >。
                    </p>
                </section>
            </div>
        </article>
    </main>
</template>
