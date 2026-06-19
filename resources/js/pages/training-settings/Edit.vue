<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { MessagesSquare, Save } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit, update } from '@/routes/training-settings';

const props = defineProps<{
    setting: {
        max_rounds: number;
        min_rounds: number;
        max_allowed_rounds: number;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: '训练设置',
                href: edit(),
            },
        ],
    },
});

const form = useForm({
    max_rounds: props.setting.max_rounds,
});

function submit() {
    form.submit(update(), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="训练设置" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:justify-between">
            <Heading
                title="训练设置"
                description="控制新建多轮对话训练会话的运行边界。"
            />
            <Badge variant="outline" class="h-fit w-fit gap-2">
                <MessagesSquare class="size-4" />
                多轮对话
            </Badge>
        </div>

        <Card class="max-w-2xl">
            <CardHeader>
                <CardTitle>最大对话轮次</CardTitle>
                <CardDescription>
                    用户可以提前主动结束；达到此轮次后，系统会自动停止对话并生成报告。
                </CardDescription>
            </CardHeader>
            <CardContent>
                <form class="grid gap-5" @submit.prevent="submit">
                    <div class="grid gap-2">
                        <Label for="max-rounds">每个会话允许的轮次</Label>
                        <Input
                            id="max-rounds"
                            v-model.number="form.max_rounds"
                            type="number"
                            :min="setting.min_rounds"
                            :max="setting.max_allowed_rounds"
                        />
                        <p class="text-xs text-muted-foreground">
                            可设置范围：{{ setting.min_rounds }} 至
                            {{ setting.max_allowed_rounds }}
                            轮。设置只影响之后创建的新会话。
                        </p>
                        <InputError :message="form.errors.max_rounds" />
                    </div>

                    <div class="flex justify-end border-t pt-4">
                        <Button type="submit" :disabled="form.processing">
                            <Save class="size-4" />
                            {{ form.processing ? '保存中...' : '保存设置' }}
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
