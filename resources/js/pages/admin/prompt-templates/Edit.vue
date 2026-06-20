<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as promptTemplatesIndex, update as promptTemplatesUpdate } from '@/routes/admin/prompt-templates';

type Template = {
    id: string;
    version: string;
    type: string;
    system_prompt: string;
    user_prompt_template: string;
    is_active: boolean;
};

const props = defineProps<{
    template: Template;
    typeOptions: Record<string, string>;
}>();

const form = useForm({
    version: props.template.version,
    system_prompt: props.template.system_prompt,
    user_prompt_template: props.template.user_prompt_template,
    is_active: props.template.is_active,
});

const submit = () => {
    form.patch(promptTemplatesUpdate(props.template).url);
};
</script>

<template>
    <Head :title="`编辑 Prompt 模板 — ${template.version}`" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4 max-w-4xl">
        <div class="flex items-center gap-4">
            <Button variant="ghost" size="icon" as-child>
                <Link :href="promptTemplatesIndex()">
                    <ArrowLeft :size="16" />
                </Link>
            </Button>
            <div class="flex-1">
                <Heading :title="template.version" :description="typeOptions[template.type] ?? template.type" />
            </div>
            <Badge :variant="template.is_active ? 'default' : 'secondary'">
                {{ template.is_active ? '当前启用' : '未启用' }}
            </Badge>
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <!-- Version -->
            <div class="space-y-1.5">
                <Label for="version">版本标识</Label>
                <Input id="version" v-model="form.version" placeholder="dorm-roleplay-v2" />
                <p v-if="form.errors.version" class="text-sm text-destructive">{{ form.errors.version }}</p>
            </div>

            <!-- System Prompt -->
            <div class="space-y-1.5">
                <Label for="system_prompt">System Prompt</Label>
                <textarea
                    id="system_prompt"
                    v-model="form.system_prompt"
                    rows="14"
                    class="w-full resize-y rounded-lg border bg-background px-3 py-2 font-mono text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                />
                <p v-if="form.errors.system_prompt" class="text-sm text-destructive">{{ form.errors.system_prompt }}</p>
            </div>

            <!-- User Prompt Template -->
            <div class="space-y-1.5">
                <Label for="user_prompt_template">User Prompt 模板</Label>
                <textarea
                    id="user_prompt_template"
                    v-model="form.user_prompt_template"
                    rows="3"
                    class="w-full resize-y rounded-lg border bg-background px-3 py-2 font-mono text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                />
                <p class="text-xs text-muted-foreground">
                    使用 <code>{'{context}'}</code> 占位符，运行时会被替换为 JSON 编码的训练上下文数据。
                </p>
                <p v-if="form.errors.user_prompt_template" class="text-sm text-destructive">{{ form.errors.user_prompt_template }}</p>
            </div>

            <!-- Is Active -->
            <div class="flex items-center gap-3">
                <Checkbox id="is_active" v-model:checked="form.is_active" />
                <Label for="is_active" class="cursor-pointer">设为该类型的激活模板</Label>
            </div>
            <p class="text-xs text-muted-foreground -mt-4 ml-8">
                启用后，同一类型的其他模板将被自动停用。下一次训练和评估将使用此版本的 Prompt。
            </p>

            <!-- Submit -->
            <div class="flex items-center gap-3 pt-2">
                <Button type="submit" :disabled="form.processing">
                    <Save :size="16" class="mr-1" />
                    保存
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="promptTemplatesIndex()">取消</Link>
                </Button>
            </div>
        </form>
    </div>
</template>
