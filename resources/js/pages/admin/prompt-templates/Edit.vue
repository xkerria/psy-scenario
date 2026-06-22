<script setup lang="ts">
import { Head, Link, useForm, usePoll } from '@inertiajs/vue3';
import {
    Archive,
    ArrowLeft,
    CheckCircle2,
    FlaskConical,
    Play,
    RotateCcw,
    Rocket,
    Save,
    Trash2,
} from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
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
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { index as promptEvaluationsIndex } from '@/routes/admin/prompt-evaluations';
import {
    activate,
    archive,
    destroy,
    index as promptTemplatesIndex,
    restore,
    update as promptTemplatesUpdate,
} from '@/routes/admin/prompt-templates';
import { store as evaluationStore } from '@/routes/admin/prompt-templates/evaluations';

type Template = {
    id: string;
    version: string;
    type: string;
    revision: number | null;
    system_prompt: string;
    user_prompt_template: string;
    is_active: boolean;
    archived_at: string | null;
};

type EvaluationBatch = {
    id: string;
    mode: string;
    scope: string;
    status: string;
    total_cases: number;
    completed_cases: number;
    passed_cases: number;
    failed_cases: number;
    error_cases: number;
    created_at: string | null;
};

const props = defineProps<{
    template: Template;
    typeOptions: Record<string, string>;
    nextVersion: string;
    canActivate: boolean;
    canDelete: boolean;
    deleteBlockReason: string | null;
    evaluationBatchCount: number;
    evaluationRunCount: number;
    evaluationBatches: EvaluationBatch[];
}>();

const form = useForm({
    system_prompt: props.template.system_prompt,
    user_prompt_template: props.template.user_prompt_template,
});

const evaluationForm = useForm({
    mode: 'fake',
    scope: 'regression',
});

const activationForm = useForm({});
const archiveForm = useForm({});
const restoreForm = useForm({});
const deleteForm = useForm({});

const hasRunningBatch = props.evaluationBatches.some(
    (batch) => batch.status !== 'completed',
);

if (hasRunningBatch) {
    usePoll(5000, {
        only: ['evaluationBatches', 'canActivate'],
    });
}

const submit = () => {
    form.submit(promptTemplatesUpdate(props.template));
};

const runEvaluation = () => {
    evaluationForm.submit(evaluationStore(props.template), {
        preserveScroll: true,
    });
};

const activateTemplate = () => {
    activationForm.submit(activate(props.template), {
        preserveScroll: true,
    });
};

const archiveTemplate = () => {
    archiveForm.submit(archive(props.template));
};

const restoreTemplate = () => {
    restoreForm.submit(restore(props.template));
};

const deleteTemplate = () => {
    deleteForm.submit(destroy(props.template));
};

const formatDate = (value: string | null): string => {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat('zh-CN', {
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(value));
};
</script>

<template>
    <Head :title="`编辑 Prompt 模板 — ${template.version}`" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <div class="flex max-w-6xl items-start gap-4">
            <Button variant="ghost" size="icon" as-child>
                <Link :href="promptTemplatesIndex()">
                    <ArrowLeft class="size-4" />
                </Link>
            </Button>
            <div class="flex-1">
                <Heading
                    :title="template.version"
                    :description="typeOptions[template.type] ?? template.type"
                />
            </div>
            <Badge :variant="template.is_active ? 'default' : 'secondary'">
                {{
                    template.archived_at
                        ? '已归档'
                        : template.is_active
                          ? '当前激活'
                          : '草稿版本'
                }}
            </Badge>
        </div>

        <div class="grid max-w-6xl gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
            <form class="space-y-6" @submit.prevent="submit">
                <Alert v-if="template.archived_at">
                    <Archive class="size-4" />
                    <AlertTitle>此模板已归档</AlertTitle>
                    <AlertDescription>
                        归档版本保持只读，不参与激活模板查询，也不能运行新评估。恢复后才能继续操作。
                    </AlertDescription>
                </Alert>
                <Alert v-else>
                    <Save class="size-4" />
                    <AlertTitle>保存会创建 {{ nextVersion }}</AlertTitle>
                    <AlertDescription>
                        当前版本保持不变，新版本默认是未激活草稿。这样历史评估结果始终可追溯。
                    </AlertDescription>
                </Alert>

                <div class="space-y-1.5">
                    <Label for="system_prompt">System Prompt</Label>
                    <textarea
                        id="system_prompt"
                        v-model="form.system_prompt"
                        :disabled="template.archived_at !== null"
                        rows="18"
                        class="w-full resize-y rounded-lg border bg-background px-3 py-2 font-mono text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                    />
                    <p
                        v-if="form.errors.system_prompt"
                        class="text-sm text-destructive"
                    >
                        {{ form.errors.system_prompt }}
                    </p>
                </div>

                <div class="space-y-1.5">
                    <Label for="user_prompt_template">User Prompt 模板</Label>
                    <textarea
                        id="user_prompt_template"
                        v-model="form.user_prompt_template"
                        :disabled="template.archived_at !== null"
                        rows="5"
                        class="w-full resize-y rounded-lg border bg-background px-3 py-2 font-mono text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                    />
                    <p class="text-xs text-muted-foreground">
                        必须包含
                        <code class="rounded bg-muted px-1">{context}</code>
                        占位符。
                    </p>
                    <p
                        v-if="form.errors.user_prompt_template"
                        class="text-sm text-destructive"
                    >
                        {{ form.errors.user_prompt_template }}
                    </p>
                </div>

                <div
                    v-if="!template.archived_at"
                    class="flex flex-wrap items-center gap-3"
                >
                    <Button type="submit" :disabled="form.processing">
                        <Save class="size-4" />
                        {{
                            form.processing
                                ? '正在保存…'
                                : `保存为 ${nextVersion}`
                        }}
                    </Button>
                    <Button variant="outline" as-child>
                        <Link :href="promptTemplatesIndex()">取消</Link>
                    </Button>
                </div>
            </form>

            <aside class="space-y-5">
                <section
                    v-if="!template.archived_at"
                    class="space-y-4 rounded-lg border p-4"
                >
                    <div>
                        <h2 class="flex items-center gap-2 font-semibold">
                            <FlaskConical class="size-4" />
                            评估此版本
                        </h2>
                        <p class="mt-1 text-sm text-muted-foreground">
                            评估直接绑定
                            {{ template.version }}，不会改变线上激活模板。
                        </p>
                    </div>

                    <div class="grid gap-2">
                        <Label for="evaluation-mode">运行模式</Label>
                        <Select v-model="evaluationForm.mode">
                            <SelectTrigger id="evaluation-mode">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="fake"
                                    >本地结构基线</SelectItem
                                >
                                <SelectItem value="live">真实 LLM</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="grid gap-2">
                        <Label for="evaluation-scope">案例范围</Label>
                        <Select v-model="evaluationForm.scope">
                            <SelectTrigger id="evaluation-scope">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="regression"
                                    >仅回归案例</SelectItem
                                >
                                <SelectItem value="all"
                                    >全部活跃案例</SelectItem
                                >
                            </SelectContent>
                        </Select>
                    </div>

                    <Alert v-if="evaluationForm.mode === 'fake'">
                        <AlertTitle>本地基线不衡量 Prompt 文案质量</AlertTitle>
                        <AlertDescription>
                            它适合验证数据结构和评估规则。发布前应至少运行一次真实
                            LLM 评估。
                        </AlertDescription>
                    </Alert>

                    <p
                        v-if="evaluationForm.errors.scope"
                        class="text-sm text-destructive"
                    >
                        {{ evaluationForm.errors.scope }}
                    </p>

                    <Button
                        class="w-full"
                        variant="outline"
                        :disabled="evaluationForm.processing"
                        @click="runEvaluation"
                    >
                        <Play class="size-4" />
                        {{
                            evaluationForm.processing ? '正在提交…' : '运行评估'
                        }}
                    </Button>

                    <Button class="w-full" variant="ghost" as-child>
                        <Link
                            :href="
                                promptEvaluationsIndex({
                                    query: {
                                        prompt_template_id: template.id,
                                    },
                                })
                            "
                        >
                            查看该版本全部结果
                        </Link>
                    </Button>
                </section>

                <section
                    v-if="!template.archived_at"
                    class="space-y-3 rounded-lg border p-4"
                >
                    <div>
                        <h2 class="flex items-center gap-2 font-semibold">
                            <Rocket class="size-4" />
                            发布
                        </h2>
                        <p class="mt-1 text-sm text-muted-foreground">
                            只有完整通过至少一个真实 LLM 评估批次后才能激活。
                        </p>
                    </div>

                    <div
                        v-if="template.is_active"
                        class="flex items-center gap-2 text-sm text-green-600"
                    >
                        <CheckCircle2 class="size-4" />
                        此版本正在用于新训练。
                    </div>
                    <Button
                        v-else
                        class="w-full"
                        :disabled="!canActivate || activationForm.processing"
                        @click="activateTemplate"
                    >
                        <Rocket class="size-4" />
                        {{
                            activationForm.processing
                                ? '正在激活…'
                                : '激活此版本'
                        }}
                    </Button>
                </section>

                <section class="space-y-3 rounded-lg border p-4">
                    <h2 class="font-semibold">最近评估</h2>
                    <p
                        v-if="evaluationBatches.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        此版本尚未运行评估。
                    </p>
                    <div
                        v-for="batch in evaluationBatches"
                        :key="batch.id"
                        class="space-y-2 border-t pt-3 first:border-t-0 first:pt-0"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-sm">
                                {{
                                    batch.mode === 'live'
                                        ? '真实 LLM'
                                        : '本地基线'
                                }}
                                ·
                                {{
                                    batch.scope === 'regression'
                                        ? '回归'
                                        : '全部'
                                }}
                            </span>
                            <Badge variant="outline">{{ batch.status }}</Badge>
                        </div>
                        <div class="text-xs text-muted-foreground">
                            进度 {{ batch.completed_cases }}/{{
                                batch.total_cases
                            }}
                            · 通过 {{ batch.passed_cases }} · 失败
                            {{ batch.failed_cases }} · 错误
                            {{ batch.error_cases }}
                        </div>
                        <div class="text-xs text-muted-foreground">
                            {{ formatDate(batch.created_at) }}
                        </div>
                    </div>
                </section>

                <section
                    class="space-y-4 rounded-lg border border-destructive/30 p-4"
                >
                    <div>
                        <h2 class="font-semibold">版本管理</h2>
                        <p class="mt-1 text-sm text-muted-foreground">
                            已用于真实训练的版本只能归档。只有评估历史的草稿可以删除，相关评估数据会同步清理。
                        </p>
                    </div>

                    <Button
                        v-if="template.archived_at"
                        class="w-full"
                        variant="outline"
                        :disabled="restoreForm.processing"
                        @click="restoreTemplate"
                    >
                        <RotateCcw class="size-4" />
                        {{ restoreForm.processing ? '正在恢复…' : '恢复模板' }}
                    </Button>
                    <Button
                        v-else
                        class="w-full"
                        variant="outline"
                        :disabled="template.is_active || archiveForm.processing"
                        @click="archiveTemplate"
                    >
                        <Archive class="size-4" />
                        {{ archiveForm.processing ? '正在归档…' : '归档模板' }}
                    </Button>

                    <p
                        v-if="template.is_active"
                        class="text-xs text-muted-foreground"
                    >
                        激活模板不能归档，请先激活同类型的其他版本。
                    </p>

                    <Dialog v-if="canDelete">
                        <DialogTrigger as-child>
                            <Button class="w-full" variant="destructive">
                                <Trash2 class="size-4" />
                                永久删除草稿
                            </Button>
                        </DialogTrigger>
                        <DialogContent>
                            <DialogHeader>
                                <DialogTitle>
                                    永久删除 {{ template.version }}？
                                </DialogTitle>
                                <DialogDescription>
                                    此操作不可撤销。将删除模板，并同步清理
                                    {{ evaluationBatchCount }} 个评估批次和
                                    {{ evaluationRunCount }} 条评估记录。
                                </DialogDescription>
                            </DialogHeader>
                            <DialogFooter>
                                <DialogClose as-child>
                                    <Button variant="outline">取消</Button>
                                </DialogClose>
                                <Button
                                    variant="destructive"
                                    :disabled="deleteForm.processing"
                                    @click="deleteTemplate"
                                >
                                    {{
                                        deleteForm.processing
                                            ? '正在删除…'
                                            : '确认永久删除'
                                    }}
                                </Button>
                            </DialogFooter>
                        </DialogContent>
                    </Dialog>
                    <div v-else class="space-y-2">
                        <Button
                            class="w-full"
                            variant="destructive"
                            disabled
                            aria-describedby="delete-template-block-reason"
                        >
                            <Trash2 class="size-4" />
                            永久删除不可用
                        </Button>
                        <p
                            id="delete-template-block-reason"
                            class="rounded-md bg-muted px-3 py-2 text-xs text-muted-foreground"
                        >
                            {{
                                deleteBlockReason ??
                                '该模板不符合永久删除条件，只能归档。'
                            }}
                        </p>
                    </div>
                </section>
            </aside>
        </div>
    </div>
</template>
