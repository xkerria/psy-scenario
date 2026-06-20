<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { FileText, Pencil } from '@lucide/vue';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { edit as promptTemplatesEdit } from '@/routes/admin/prompt-templates';

type Template = {
    id: string;
    version: string;
    type: string;
    system_prompt: string;
    user_prompt_template: string;
    is_active: boolean;
};

const props = defineProps<{
    templates: Template[];
    typeOptions: Record<string, string>;
}>();

const grouped = computed(() => {
    const groups: Record<string, Template[]> = {};
    for (const t of props.templates) {
        (groups[t.type] ??= []).push(t);
    }
    return groups;
});

const preview = (text: string, max = 120): string =>
    text.length > max ? text.slice(0, max) + '…' : text;
</script>

<template>
    <Head title="Prompt 模板" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <Heading title="Prompt 模板" description="管理用于训练的 Prompt 模板版本，编辑后可在下次评估和训练中生效。" />

        <div v-for="(label, type) in typeOptions" :key="type" class="space-y-3">
            <h2 class="text-lg font-semibold">{{ label }}</h2>

            <div
                v-if="!grouped[type]?.length"
                class="text-muted-foreground text-sm border rounded-lg p-4"
            >
                暂无模板。
            </div>

            <div v-else class="border rounded-lg overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50">
                        <tr>
                            <th class="text-left px-4 py-2 font-medium">版本</th>
                            <th class="text-left px-4 py-2 font-medium">System Prompt</th>
                            <th class="text-left px-4 py-2 font-medium">状态</th>
                            <th class="text-right px-4 py-2 font-medium w-20">操作</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="template in grouped[type]"
                            :key="template.id"
                            class="border-t hover:bg-muted/30 transition-colors"
                        >
                            <td class="px-4 py-2.5 font-mono text-xs whitespace-nowrap">
                                {{ template.version }}
                            </td>
                            <td class="px-4 py-2.5 text-muted-foreground max-w-md truncate">
                                {{ preview(template.system_prompt) }}
                            </td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                <Badge :variant="template.is_active ? 'default' : 'secondary'">
                                    {{ template.is_active ? '启用中' : '未启用' }}
                                </Badge>
                            </td>
                            <td class="px-4 py-2.5 text-right">
                                <Button variant="ghost" size="icon" as-child>
                                    <Link :href="promptTemplatesEdit(template)">
                                        <Pencil :size="16" />
                                    </Link>
                                </Button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div
            v-if="Object.keys(typeOptions).every((t) => !grouped[t]?.length)"
            class="border rounded-lg p-8 text-center text-muted-foreground"
        >
            <FileText class="mx-auto mb-2" :size="32" />
            <p>还没有 Prompt 模板。请运行 <code class="bg-muted px-1 rounded">php artisan db:seed --class=PromptTemplateSeeder</code></p>
        </div>
    </div>
</template>
