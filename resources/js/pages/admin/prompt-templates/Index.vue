<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Archive, FileText, Pencil } from '@lucide/vue';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    edit as promptTemplatesEdit,
    index,
} from '@/routes/admin/prompt-templates';

type Template = {
    id: string;
    version: string;
    type: string;
    system_prompt: string;
    user_prompt_template: string;
    is_active: boolean;
    archived_at: string | null;
    can_delete: boolean;
    delete_block_reason: string | null;
};

const props = defineProps<{
    templates: Template[];
    typeOptions: Record<string, string>;
    showArchived: boolean;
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
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
        >
            <Heading
                title="Prompt 模板"
                description="管理不可变模板版本。历史版本可归档，只有未使用的独立草稿可永久删除。"
            />
            <Button variant="outline" as-child>
                <Link
                    :href="
                        index({
                            query: {
                                show_archived: showArchived ? undefined : 1,
                            },
                        })
                    "
                >
                    <Archive class="size-4" />
                    {{ showArchived ? '隐藏已归档' : '显示已归档' }}
                </Link>
            </Button>
        </div>

        <div v-for="(label, type) in typeOptions" :key="type" class="space-y-3">
            <h2 class="text-lg font-semibold">{{ label }}</h2>

            <div
                v-if="!grouped[type]?.length"
                class="rounded-lg border p-4 text-sm text-muted-foreground"
            >
                暂无模板。
            </div>

            <div v-else class="overflow-hidden rounded-lg border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50">
                        <tr>
                            <th class="px-4 py-2 text-left font-medium">
                                版本
                            </th>
                            <th class="px-4 py-2 text-left font-medium">
                                System Prompt
                            </th>
                            <th class="px-4 py-2 text-left font-medium">
                                状态
                            </th>
                            <th class="w-20 px-4 py-2 text-right font-medium">
                                操作
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="template in grouped[type]"
                            :key="template.id"
                            class="border-t transition-colors hover:bg-muted/30"
                            :class="{ 'opacity-60': template.archived_at }"
                        >
                            <td
                                class="px-4 py-2.5 font-mono text-xs whitespace-nowrap"
                            >
                                {{ template.version }}
                            </td>
                            <td
                                class="max-w-md truncate px-4 py-2.5 text-muted-foreground"
                            >
                                {{ preview(template.system_prompt) }}
                            </td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                <Badge
                                    :variant="
                                        template.is_active
                                            ? 'default'
                                            : 'secondary'
                                    "
                                >
                                    {{
                                        template.archived_at
                                            ? '已归档'
                                            : template.is_active
                                              ? '启用中'
                                              : '草稿'
                                    }}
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
            class="rounded-lg border p-8 text-center text-muted-foreground"
        >
            <FileText class="mx-auto mb-2" :size="32" />
            <p>
                还没有 Prompt 模板。请运行
                <code class="rounded bg-muted px-1"
                    >php artisan db:seed --class=PromptTemplateSeeder</code
                >
            </p>
        </div>
    </div>
</template>
