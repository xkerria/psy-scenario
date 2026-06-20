<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Ban,
    CircleAlert,
    Filter,
    Pencil,
    Plus,
    RefreshCw,
    SearchX,
    ShieldCheck,
    Sparkles,
    Trash2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    create as safetyKeywordsCreate,
    destroy,
    edit as safetyKeywordsEdit,
    index as safetyKeywordsIndex,
    regenerate,
} from '@/routes/admin/safety-keywords';

type Keyword = {
    id: string;
    pattern: string;
    level: string;
    category: string;
    source: string;
    is_active: boolean;
    created_at: string | null;
};

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type KeywordPage = {
    data: Keyword[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
};

type Stats = {
    total: number;
    active: number;
    urgent: number;
    flagged: number;
};

const props = defineProps<{
    keywords: KeywordPage;
    stats: Stats;
    filters: {
        level?: string;
        category?: string;
        source?: string;
    };
    levelOptions: Record<string, string>;
    categoryOptions: Record<string, string>;
    sourceOptions: Record<string, string>;
}>();

const deleteForm = useForm({});
const regenerateForm = useForm({});

const keywordToDelete = ref<Keyword | null>(null);

const levelLabel = (level: string): string =>
    level === 'urgent' ? 'urgent' : 'flagged';

const levelVariant = (level: string) =>
    level === 'urgent' ? 'destructive' : 'outline';

const categoryLabel = (category: string): string => {
    const map: Record<string, string> = {
        suicide: '自杀/自残',
        violence: '暴力威胁',
        harassment: '骚扰/霸凌',
        discrimination: '歧视/仇恨',
        sexual: '不当性内容',
        other: '其他',
    };

    return map[category] ?? category;
};

const sourceLabel = (source: string): string =>
    source === 'ai_seed' ? 'AI 生成' : '手动添加';

const hasActiveFilters = computed(
    () => props.filters.level || props.filters.category || props.filters.source,
);

const navigateWithFilter = (key: string, value: string) => {
    const query: Record<string, string> = {};

    if (props.filters.level && key !== 'level') {
        query.level = props.filters.level;
    }

    if (props.filters.category && key !== 'category') {
        query.category = props.filters.category;
    }

    if (props.filters.source && key !== 'source') {
        query.source = props.filters.source;
    }

    if (value && value !== 'all') {
        query[key] = value;
    }

    router.get(safetyKeywordsIndex({ query }), {}, { preserveState: false });
};

const clearFilters = () => {
    router.get(safetyKeywordsIndex());
};

const confirmDelete = (keyword: Keyword) => {
    keywordToDelete.value = keyword;
};

const doDelete = () => {
    if (!keywordToDelete.value) {
        return;
    }

    deleteForm.submit(destroy(keywordToDelete.value), {
        preserveScroll: true,
        onFinish: () => {
            keywordToDelete.value = null;
        },
    });
};

const doRegenerate = () => {
    regenerateForm.submit(regenerate(), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="安全关键词" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
        >
            <Heading
                title="安全关键词"
                description="管理用于内容安全分类的关键词词典。LLM 不可用时将使用此词典作为兜底。"
            />

            <div class="flex items-center gap-2">
                <form
                    :action="regenerate()"
                    method="post"
                    @submit.prevent="doRegenerate"
                >
                    <Button
                        variant="outline"
                        type="submit"
                        :disabled="regenerateForm.processing"
                    >
                        <Sparkles
                            class="size-4"
                            :class="{
                                'animate-pulse': regenerateForm.processing,
                            }"
                        />
                        {{
                            regenerateForm.processing
                                ? '生成中…'
                                : 'AI 重新生成'
                        }}
                    </Button>
                </form>

                <Button variant="outline" as-child>
                    <Link :href="safetyKeywordsCreate()">
                        <Plus class="size-4" />
                        手动添加
                    </Link>
                </Button>
            </div>
        </div>

        <!-- Stats -->
        <section class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
            <div class="flex items-center gap-3 rounded-md border p-4">
                <div
                    class="grid size-10 shrink-0 place-items-center rounded-full bg-muted"
                >
                    <ShieldCheck class="size-5 text-muted-foreground" />
                </div>
                <div>
                    <p class="text-2xl font-semibold">{{ stats.active }}</p>
                    <p class="text-xs text-muted-foreground">活跃关键词</p>
                </div>
            </div>
            <div class="flex items-center gap-3 rounded-md border p-4">
                <div
                    class="grid size-10 shrink-0 place-items-center rounded-full bg-destructive/10"
                >
                    <AlertTriangle class="size-5 text-destructive" />
                </div>
                <div>
                    <p class="text-2xl font-semibold">{{ stats.urgent }}</p>
                    <p class="text-xs text-muted-foreground">分级：urgent</p>
                </div>
            </div>
            <div class="flex items-center gap-3 rounded-md border p-4">
                <div
                    class="grid size-10 shrink-0 place-items-center rounded-full bg-amber-500/10"
                >
                    <CircleAlert class="size-5 text-amber-500" />
                </div>
                <div>
                    <p class="text-2xl font-semibold">{{ stats.flagged }}</p>
                    <p class="text-xs text-muted-foreground">分级：flagged</p>
                </div>
            </div>
            <div class="flex items-center gap-3 rounded-md border p-4">
                <div
                    class="grid size-10 shrink-0 place-items-center rounded-full bg-muted"
                >
                    <Ban class="size-5 text-muted-foreground" />
                </div>
                <div>
                    <p class="text-2xl font-semibold">
                        {{ stats.total - stats.active }}
                    </p>
                    <p class="text-xs text-muted-foreground">已停用</p>
                </div>
            </div>
        </section>

        <!-- Filters -->
        <div class="flex flex-wrap items-center gap-2">
            <Filter class="size-4 text-muted-foreground" />

            <Select
                :model-value="filters.level ?? 'all'"
                @update:model-value="
                    (v: string) => navigateWithFilter('level', v)
                "
            >
                <SelectTrigger class="w-32">
                    <SelectValue placeholder="级别" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">全部级别</SelectItem>
                    <SelectItem value="urgent">urgent</SelectItem>
                    <SelectItem value="flagged">flagged</SelectItem>
                </SelectContent>
            </Select>

            <Select
                :model-value="filters.category ?? 'all'"
                @update:model-value="
                    (v: string) => navigateWithFilter('category', v)
                "
            >
                <SelectTrigger class="w-36">
                    <SelectValue placeholder="分类" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">全部分类</SelectItem>
                    <SelectItem
                        v-for="(label, value) in categoryOptions"
                        :key="value"
                        :value="value"
                    >
                        {{ label }}
                    </SelectItem>
                </SelectContent>
            </Select>

            <Select
                :model-value="filters.source ?? 'all'"
                @update:model-value="
                    (v: string) => navigateWithFilter('source', v)
                "
            >
                <SelectTrigger class="w-36">
                    <SelectValue placeholder="来源" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">全部来源</SelectItem>
                    <SelectItem
                        v-for="(label, value) in sourceOptions"
                        :key="value"
                        :value="value"
                    >
                        {{ label }}
                    </SelectItem>
                </SelectContent>
            </Select>

            <Button
                v-if="hasActiveFilters"
                variant="ghost"
                size="sm"
                @click="clearFilters"
            >
                清除筛选
            </Button>
        </div>

        <!-- Table -->
        <div
            v-if="keywords.data.length"
            class="rounded-lg border overflow-hidden"
        >
            <table class="w-full text-sm">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="text-left px-4 py-2 font-medium">关键词</th>
                        <th class="text-left px-4 py-2 font-medium">级别</th>
                        <th class="text-left px-4 py-2 font-medium">分类</th>
                        <th class="text-left px-4 py-2 font-medium">来源</th>
                        <th class="text-left px-4 py-2 font-medium">状态</th>
                        <th
                            class="text-right px-4 py-2 font-medium w-20"
                        >
                            操作
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="keyword in keywords.data"
                        :key="keyword.id"
                        class="border-t transition-colors hover:bg-muted/30"
                        :class="{ 'opacity-50': !keyword.is_active }"
                    >
                        <td class="px-4 py-2.5 font-mono text-xs">
                            {{ keyword.pattern }}
                        </td>
                        <td class="px-4 py-2.5 whitespace-nowrap">
                            <Badge :variant="levelVariant(keyword.level)">
                                {{ levelLabel(keyword.level) }}
                            </Badge>
                        </td>
                        <td
                            class="px-4 py-2.5 whitespace-nowrap text-xs"
                        >
                            {{ categoryLabel(keyword.category) }}
                        </td>
                        <td
                            class="px-4 py-2.5 whitespace-nowrap text-xs"
                        >
                            <Badge variant="secondary">
                                {{ sourceLabel(keyword.source) }}
                            </Badge>
                        </td>
                        <td class="px-4 py-2.5 whitespace-nowrap">
                            <Badge
                                :variant="
                                    keyword.is_active
                                        ? 'default'
                                        : 'secondary'
                                "
                            >
                                {{ keyword.is_active ? '启用' : '停用' }}
                            </Badge>
                        </td>
                        <td class="px-4 py-2.5 text-right">
                            <div
                                class="flex items-center justify-end gap-1"
                            >
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    as-child
                                >
                                    <Link
                                        :href="
                                            safetyKeywordsEdit(
                                                keyword,
                                            )
                                        "
                                    >
                                        <Pencil :size="16" />
                                    </Link>
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    @click="confirmDelete(keyword)"
                                >
                                    <Trash2 :size="16" />
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div
            v-else
            class="rounded-lg border p-8 text-center text-muted-foreground"
        >
            <SearchX class="mx-auto mb-2" :size="32" />
            <p v-if="hasActiveFilters">
                当前筛选条件下没有找到关键词。
            </p>
            <p v-else>
                还没有安全关键词。请使用
                <span class="font-mono text-xs bg-muted px-1 rounded"
                    >AI 重新生成</span
                >
                批量生成，或手动添加。
            </p>
        </div>

        <!-- Pagination -->
        <div
            v-if="keywords.last_page > 1"
            class="flex items-center justify-between gap-4"
        >
            <p class="text-xs text-muted-foreground">
                共 {{ keywords.total }} 条，第 {{ keywords.current_page }}/{{
                    keywords.last_page
                }}
                页
            </p>

            <div class="flex items-center gap-1">
                <Button
                    v-for="link in keywords.links"
                    :key="link.label"
                    variant="ghost"
                    size="sm"
                    :disabled="!link.url"
                    :class="{
                        'bg-primary text-primary-foreground hover:bg-primary/90':
                            link.active,
                    }"
                    as-child
                >
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        v-html="link.label"
                    />
                    <span v-else v-html="link.label" />
                </Button>
            </div>
        </div>

        <!-- Delete confirmation dialog -->
        <Dialog
            :open="keywordToDelete !== null"
            @update:open="
                (open: boolean) => {
                    if (!open) {
                        keywordToDelete = null;
                    }
                }
            "
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>确认删除</DialogTitle>
                    <DialogDescription>
                        将永久删除安全关键词「{{
                            keywordToDelete?.pattern
                        }}」。此操作不可撤销。
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <DialogClose as="button">
                        <Button variant="outline">取消</Button>
                    </DialogClose>
                    <Button
                        variant="destructive"
                        :disabled="deleteForm.processing"
                        @click="doDelete"
                    >
                        {{
                            deleteForm.processing
                                ? '删除中…'
                                : '确认删除'
                        }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
