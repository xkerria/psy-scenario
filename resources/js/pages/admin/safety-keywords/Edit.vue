<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    index as safetyKeywordsIndex,
    store,
    update,
} from '@/routes/admin/safety-keywords';

type Keyword = {
    id: string;
    pattern: string;
    level: string;
    category: string;
    source: string;
    is_active: boolean;
};

const props = defineProps<{
    keyword: Keyword | null;
    levelOptions: Record<string, string>;
    categoryOptions: Record<string, string>;
}>();

const isEditing = props.keyword !== null;

const form = useForm({
    pattern: props.keyword?.pattern ?? '',
    level: props.keyword?.level ?? 'flagged',
    category: props.keyword?.category ?? 'other',
    is_active: props.keyword?.is_active ?? true,
});

const submit = () => {
    if (isEditing) {
        form.submit(update(props.keyword!));
    } else {
        form.submit(store());
    }
};
</script>

<template>
    <Head
        :title="
            isEditing
                ? `编辑安全关键词 — ${keyword?.pattern}`
                : '新增安全关键词'
        "
    />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <div class="flex items-center gap-4">
            <Button variant="ghost" size="icon" as-child>
                <Link :href="safetyKeywordsIndex()">
                    <ArrowLeft class="size-4" />
                </Link>
            </Button>
            <Heading
                :title="isEditing ? '编辑安全关键词' : '新增安全关键词'"
                description="关键词将用于 LLM 不可用时的安全分类兜底。"
            />
        </div>

        <Card class="max-w-2xl">
            <CardHeader>
                <CardTitle class="flex items-center gap-2">
                    {{ isEditing ? '编辑' : '新增' }}关键词
                    <Badge
                        v-if="isEditing && keyword?.source === 'ai_seed'"
                        variant="secondary"
                    >
                        AI 生成
                    </Badge>
                    <Badge
                        v-if="isEditing && keyword?.source === 'manual'"
                        variant="outline"
                    >
                        手动添加
                    </Badge>
                </CardTitle>
            </CardHeader>
            <CardContent>
                <form class="grid gap-6" @submit.prevent="submit">
                    <!-- Pattern -->
                    <div class="grid gap-2">
                        <Label for="pattern">关键词</Label>
                        <input
                            id="pattern"
                            v-model="form.pattern"
                            type="text"
                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                            placeholder="例如：紫砂"
                            maxlength="255"
                            required
                        />
                        <InputError :message="form.errors.pattern" />
                        <p class="text-xs text-muted-foreground">
                            输入完整关键词。系统会在用户消息的规范化文本中进行子串匹配。
                        </p>
                    </div>

                    <!-- Level -->
                    <div class="grid gap-2">
                        <Label for="level">级别</Label>
                        <Select
                            :model-value="form.level"
                            @update:model-value="
                                (value) => {
                                    if (typeof value === 'string') {
                                        form.level = value;
                                    }
                                }
                            "
                        >
                            <SelectTrigger id="level" class="w-48">
                                <SelectValue placeholder="选择级别" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="(label, value) in levelOptions"
                                    :key="value"
                                    :value="value"
                                >
                                    {{ label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.level" />
                        <p class="text-xs text-muted-foreground">
                            <span class="font-medium">紧急</span>
                            ：匹配后立即停止训练。
                            <span class="font-medium">需关注</span>
                            ：匹配后继续训练但标记此轮。
                        </p>
                    </div>

                    <!-- Category -->
                    <div class="grid gap-2">
                        <Label for="category">分类</Label>
                        <Select
                            :model-value="form.category"
                            @update:model-value="
                                (value) => {
                                    if (typeof value === 'string') {
                                        form.category = value;
                                    }
                                }
                            "
                        >
                            <SelectTrigger id="category" class="w-48">
                                <SelectValue placeholder="选择分类" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="(label, value) in categoryOptions"
                                    :key="value"
                                    :value="value"
                                >
                                    {{ label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.category" />
                    </div>

                    <!-- Active toggle -->
                    <div class="flex items-center gap-3">
                        <button
                            type="button"
                            role="switch"
                            :aria-checked="form.is_active"
                            :class="form.is_active ? 'bg-primary' : 'bg-input'"
                            class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full border-2 border-transparent transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
                            @click="form.is_active = !form.is_active"
                        >
                            <span
                                :class="
                                    form.is_active
                                        ? 'translate-x-5'
                                        : 'translate-x-0'
                                "
                                class="pointer-events-none block h-5 w-5 rounded-full bg-background shadow-lg ring-0 transition-transform"
                            />
                        </button>
                        <div>
                            <Label>启用</Label>
                            <p class="text-xs text-muted-foreground">
                                停用后该关键词不会参与安全分类匹配。
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <Button type="submit" :disabled="form.processing">
                            <Save class="size-4" />
                            {{
                                form.processing
                                    ? '保存中…'
                                    : isEditing
                                      ? '保存修改'
                                      : '添加关键词'
                            }}
                        </Button>
                        <Button variant="outline" as-child>
                            <Link :href="safetyKeywordsIndex()">取消</Link>
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
