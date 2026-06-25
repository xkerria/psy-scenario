<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    Clock3,
    FileText,
    MessageSquare,
    ShieldAlert,
    TrendingUp,
    UserRound,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { index, show, approveAppeal, denyAppeal } from '@/routes/admin/safety-reviews';

type TrainingRound = {
    id: string;
    round_number: number;
    status: string;
    user_message: string | null;
    roleplay_response: string | null;
    generated_at: string | null;
};

type SafetyReviewDetail = {
    id: string;
    training_session_id: string;
    reviewer_id: string | null;
    reviewer: { id: string; name: string } | null;
    status: string;
    resolution: string | null;
    review_notes: string | null;
    reviewed_at: string | null;
    appealed_at: string | null;
    appeal_reason: string | null;
    created_at: string | null;
    updated_at: string | null;
};

type TrainingSessionDetail = {
    id: string;
    status: string;
    safety_level: string;
    end_reason: string | null;
    concern: string;
    goal: string | null;
    goal_options: Array<{ value: string; label: string }> | null;
    feedback_error: string | null;
    learner: { id: string; name: string; email: string } | null;
    scenario: string | null;
    created_at: string | null;
    rounds: TrainingRound[];
};

const props = defineProps<{
    safetyReview: SafetyReviewDetail;
    trainingSession: TrainingSessionDetail;
    canReviewTrainingContent: boolean;
    statusOptions: Record<string, string>;
    resolutionOptions: Record<string, string>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: '安全审查', href: index() },
            { title: '审查详情', href: index() },
        ],
    },
});

const formatDate = (value: string | null): string => {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat('zh-CN', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(value));
};

const reviewStatusVariant = (status: string) => {
    if (status === 'pending_review') {
        return 'outline';
    }
    if (status === 'in_review') {
        return 'default';
    }
    if (status === 'resolved') {
        return 'secondary';
    }
    if (status === 'escalated') {
        return 'destructive';
    }
    return 'outline';
};

const safetyLevelVariant = (level: string) => {
    if (level === 'urgent') {
        return 'destructive';
    }
    if (level === 'flagged') {
        return 'outline';
    }
    return null;
};

const safetyLevelLabel = (level: string): string => {
    if (level === 'urgent') {
        return '紧急';
    }
    if (level === 'flagged') {
        return '需关注';
    }
    return level;
};

const roundStatusVariant = (status: string) => {
    if (status === 'safety_hold') {
        return 'destructive';
    }
    if (status === 'completed') {
        return 'secondary';
    }
    if (status === 'failed') {
        return 'destructive';
    }
    return 'outline';
};

const isPending = computed(() => props.safetyReview.status === 'pending_review');
const isInReview = computed(() => props.safetyReview.status === 'in_review');
const isResolved = computed(() => props.safetyReview.status === 'resolved');
const isEscalated = computed(() => props.safetyReview.status === 'escalated');
const canEdit = computed(() => isPending.value || isInReview.value);
const isAppealed = computed(() => props.safetyReview.appealed_at !== null);
const isAppealResolved = computed(
    () =>
        isAppealed.value &&
        props.safetyReview.status === 'resolved' &&
        props.safetyReview.resolution === 'appeal_approved',
);

const notesForm = useForm({
    review_notes: props.safetyReview.review_notes ?? '',
});

const resolveForm = useForm({
    resolution: props.safetyReview.resolution ?? 'confirmed',
    review_notes: props.safetyReview.review_notes ?? '',
});

const escalateForm = useForm({
    review_notes: props.safetyReview.review_notes ?? '',
});

// Appeal approve/deny forms
const approveAppealForm = useForm({});
const denyAppealForm = useForm({
    review_notes: '',
});
const denyDialogOpen = ref(false);

const submitNotes = () => {
    notesForm.patch(`/admin/safety-reviews/${props.safetyReview.id}/notes`, {
        preserveScroll: true,
    });
};

const startReviewAction = () => {
    const form = useForm({});
    form.post(
        `/admin/safety-reviews/${props.safetyReview.id}/start-review`,
        {},
        { preserveScroll: true },
    );
};

const submitResolve = () => {
    resolveForm.post(
        `/admin/safety-reviews/${props.safetyReview.id}/resolve`,
        { preserveScroll: true },
    );
};

const submitEscalate = () => {
    escalateForm.post(
        `/admin/safety-reviews/${props.safetyReview.id}/escalate`,
        { preserveScroll: true },
    );
};

const submitApproveAppeal = () => {
    approveAppealForm.transform(() => ({
        review_notes: props.safetyReview.review_notes,
    })).post(
        approveAppeal(props.safetyReview.id),
        { preserveScroll: true },
    );
};

const submitDenyAppeal = () => {
    denyAppealForm.post(
        denyAppeal(props.safetyReview.id),
        {
            preserveScroll: true,
            onSuccess: () => {
                denyDialogOpen.value = false;
            },
        },
    );
};

// Find safety_hold rounds that triggered the hold
const safetyHoldRounds = computed(() =>
    props.trainingSession.rounds.filter(
        (r) => r.status === 'safety_hold',
    ),
);
</script>

<template>
    <Head title="安全审查详情" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <div class="flex flex-col gap-4 lg:flex-row lg:justify-between">
            <Heading
                title="安全审查详情"
                :description="`会话 ${trainingSession.id}`"
            />
            <Button variant="outline" as-child>
                <Link :href="index()">
                    <ArrowLeft class="size-4" />
                    返回列表
                </Link>
            </Button>
        </div>

        <!-- 会话基本信息 -->
        <section class="grid gap-3 border-y py-4 md:grid-cols-2 xl:grid-cols-4">
            <div>
                <p class="text-xs text-muted-foreground">学员</p>
                <p class="mt-2 text-sm font-medium">
                    <template v-if="trainingSession.learner">
                        {{ trainingSession.learner.name }}
                        <span class="font-normal text-muted-foreground">
                            ({{ trainingSession.learner.email }})
                        </span>
                    </template>
                    <template v-else>
                        历史匿名访客
                    </template>
                </p>
            </div>
            <div>
                <p class="text-xs text-muted-foreground">情境</p>
                <p class="mt-2 text-sm">
                    {{ trainingSession.scenario ?? '—' }}
                </p>
            </div>
            <div>
                <p class="text-xs text-muted-foreground">安全等级</p>
                <Badge
                    v-if="safetyLevelVariant(trainingSession.safety_level)"
                    class="mt-2"
                    :variant="safetyLevelVariant(trainingSession.safety_level)"
                >
                    {{ safetyLevelLabel(trainingSession.safety_level) }}
                </Badge>
                <p v-else class="mt-2 text-sm">正常</p>
            </div>
            <div>
                <p class="text-xs text-muted-foreground">触发时间</p>
                <p class="mt-2 text-sm">
                    {{ formatDate(safetyReview.created_at) }}
                </p>
            </div>
            <div>
                <p class="text-xs text-muted-foreground">审查状态</p>
                <Badge
                    class="mt-2"
                    :variant="reviewStatusVariant(safetyReview.status)"
                >
                    {{
                        statusOptions[safetyReview.status] ??
                        safetyReview.status
                    }}
                </Badge>
            </div>
            <div v-if="isAppealed">
                <p class="text-xs text-muted-foreground">学员申诉</p>
                <Badge
                    class="mt-2 bg-amber-100 text-amber-700 dark:bg-amber-900 dark:text-amber-200"
                    variant="secondary"
                >
                    已申诉
                </Badge>
            </div>
            <div v-if="safetyReview.resolution">
                <p class="text-xs text-muted-foreground">处理结果</p>
                <p class="mt-2 text-sm">
                    {{
                        resolutionOptions[safetyReview.resolution] ??
                        safetyReview.resolution
                    }}
                </p>
            </div>
            <div v-if="safetyReview.reviewer">
                <p class="text-xs text-muted-foreground">审查人</p>
                <p class="mt-2 text-sm">{{ safetyReview.reviewer.name }}</p>
            </div>
            <div v-if="safetyReview.reviewed_at">
                <p class="text-xs text-muted-foreground">审查完成时间</p>
                <p class="mt-2 text-sm">
                    {{ formatDate(safetyReview.reviewed_at) }}
                </p>
            </div>
        </section>

        <!-- 触发消息 -->
        <section class="space-y-4">
            <div class="flex items-center gap-2">
                <ShieldAlert class="size-5" />
                <h2 class="text-lg font-semibold">触发安全分流的消息</h2>
            </div>

            <div
                v-if="!canReviewTrainingContent"
                class="rounded-md border border-dashed p-4 text-sm text-muted-foreground"
            >
                当前账号没有训练内容审查权限，学员消息已隐藏。
            </div>

            <div v-else-if="safetyHoldRounds.length === 0" class="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground">
                未找到触发安全分流的轮次记录。
            </div>

            <article
                v-for="round in safetyHoldRounds"
                :key="round.id"
                class="rounded-md border p-4"
            >
                <div class="mb-3 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <MessageSquare class="size-4 text-muted-foreground" />
                        <p class="font-medium">
                            第 {{ round.round_number }} 轮
                        </p>
                    </div>
                    <Badge :variant="roundStatusVariant(round.status)">
                        {{ round.status }}
                    </Badge>
                </div>
                <div class="rounded-md bg-muted/50 p-3">
                    <p
                        class="flex items-center gap-2 text-xs text-muted-foreground"
                    >
                        <UserRound class="size-3.5" />
                        学习者消息
                    </p>
                    <p class="mt-2 text-sm leading-6 whitespace-pre-wrap">
                        {{ round.user_message ?? '—' }}
                    </p>
                </div>
            </article>
        </section>

        <!-- 学员申诉信息 -->
        <section v-if="isAppealed" class="space-y-4">
            <div class="flex items-center gap-2">
                <AlertTriangle class="size-5 text-amber-500" />
                <h2 class="text-lg font-semibold">学员申诉</h2>
            </div>

            <div class="rounded-md border border-amber-500/40 bg-amber-50/50 p-4">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-amber-700">
                        申诉时间：{{ formatDate(safetyReview.appealed_at) }}
                    </p>
                    <Badge
                        v-if="isAppealResolved"
                        variant="secondary"
                    >
                        已批准
                    </Badge>
                </div>
                <div class="mt-3 rounded-md bg-white p-3">
                    <p class="text-xs text-muted-foreground">申诉理由</p>
                    <p class="mt-2 text-sm leading-6 whitespace-pre-wrap">
                        {{ safetyReview.appeal_reason ?? '—' }}
                    </p>
                </div>
            </div>
        </section>

        <!-- 审查操作区 -->
        <section class="space-y-4">
            <div class="flex items-center gap-2">
                <FileText class="size-5" />
                <h2 class="text-lg font-semibold">审查操作</h2>
            </div>

            <div
                v-if="isResolved || isEscalated"
                class="rounded-md border p-4 text-sm"
            >
                <div class="flex items-center gap-2">
                    <CheckCircle2 v-if="isResolved" class="size-4 text-muted-foreground" />
                    <TrendingUp v-else class="size-4 text-muted-foreground" />
                    <span class="text-muted-foreground">
                        此审查已{{
                            isResolved ? '完成' : '升级'
                        }}，如需修改请重新开始审查。
                    </span>
                </div>
            </div>

            <!-- 操作按钮 -->
            <div
                v-if="isPending || isInReview"
                class="flex flex-wrap gap-3"
            >
                <Button
                    v-if="isPending"
                    @click="startReviewAction"
                >
                    开始审查
                </Button>
                <Button
                    v-if="isInReview || isPending"
                    variant="destructive"
                    @click="submitEscalate"
                    :disabled="escalateForm.processing"
                >
                    升级处理
                </Button>
                <Button
                    v-if="isInReview || isPending"
                    variant="secondary"
                    @click="submitResolve"
                    :disabled="resolveForm.processing"
                >
                    标记已解决
                </Button>
            </div>

            <!-- 申诉审核按钮 -->
            <div
                v-if="isAppealed && !isAppealResolved"
                class="rounded-md border border-amber-500/40 p-4"
            >
                <p class="mb-3 text-sm font-medium text-amber-700">
                    学员已提交申诉，请审核后批准或驳回。
                </p>
                <div class="flex flex-wrap gap-3">
                    <Button
                        variant="secondary"
                        @click="submitApproveAppeal"
                        :disabled="approveAppealForm.processing"
                    >
                        <CheckCircle2 class="size-4" />
                        批准申诉并恢复训练
                    </Button>
                    <Button
                        variant="outline"
                        @click="denyDialogOpen = true"
                    >
                        驳回申诉
                    </Button>
                </div>
            </div>

            <!-- 解决表单 -->
            <div
                v-if="isInReview || isPending"
                class="rounded-md border p-4"
            >
                <div class="grid gap-4">
                    <div class="grid gap-2">
                        <Label for="resolution">处理结果</Label>
                        <Select
                            v-model="resolveForm.resolution"
                        >
                            <SelectTrigger id="resolution">
                                <SelectValue placeholder="选择处理结果" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="(label, value) in resolutionOptions"
                                    :key="value"
                                    :value="value"
                                >
                                    {{ label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="grid gap-2">
                        <Label for="resolve-notes">备注说明</Label>
                        <Textarea
                            id="resolve-notes"
                            v-model="resolveForm.review_notes"
                            placeholder="记录审查发现和处理说明…"
                            rows="4"
                        />
                    </div>
                </div>
            </div>

            <!-- 备注编辑区 -->
            <div
                v-if="canEdit"
                class="rounded-md border p-4"
            >
                <form
                    class="grid gap-4"
                    @submit.prevent="submitNotes"
                >
                    <div class="grid gap-2">
                        <Label for="review-notes">审查备注</Label>
                        <Textarea
                            id="review-notes"
                            v-model="notesForm.review_notes"
                            placeholder="记录审查过程中的观察和备注…"
                            rows="4"
                        />
                    </div>
                    <div>
                        <Button
                            type="submit"
                            variant="outline"
                            :disabled="notesForm.processing"
                        >
                            保存备注
                        </Button>
                    </div>
                </form>
            </div>

            <!-- 已完成审查的备注展示 -->
            <div
                v-if="(isResolved || isEscalated) && safetyReview.review_notes"
                class="rounded-md border p-4"
            >
                <p class="text-xs text-muted-foreground">审查备注</p>
                <p class="mt-2 text-sm leading-6 whitespace-pre-wrap">
                    {{ safetyReview.review_notes }}
                </p>
            </div>
        </section>

        <!-- 审查时间线 -->
        <section class="space-y-4">
            <div class="flex items-center gap-2">
                <Clock3 class="size-5" />
                <h2 class="text-lg font-semibold">审查记录</h2>
            </div>

            <div class="rounded-md border">
                <div class="divide-y">
                    <div class="flex items-start gap-4 p-4">
                        <div class="grid size-8 shrink-0 place-items-center rounded-full bg-muted">
                            <Clock3 class="size-4 text-muted-foreground" />
                        </div>
                        <div>
                            <p class="text-sm font-medium">安全审查记录创建</p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                {{ formatDate(safetyReview.created_at) }}
                            </p>
                        </div>
                    </div>
                    <div
                        v-if="
                            safetyReview.reviewed_at &&
                            safetyReview.status !== 'pending_review'
                        "
                        class="flex items-start gap-4 p-4"
                    >
                        <div class="grid size-8 shrink-0 place-items-center rounded-full bg-muted">
                            <CheckCircle2 class="size-4 text-muted-foreground" />
                        </div>
                        <div>
                            <p class="text-sm font-medium">
                                审查{{
                                    isResolved ? '完成' : '升级'
                                }}
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                {{
                                    formatDate(safetyReview.reviewed_at)
                                }}
                            </p>
                            <p
                                v-if="safetyReview.reviewer"
                                class="text-xs text-muted-foreground"
                            >
                                审查人：{{ safetyReview.reviewer.name }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <!-- 驳回申诉对话框 -->
    <Dialog v-model:open="denyDialogOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>驳回申诉</DialogTitle>
                <DialogDescription>
                    请输入驳回理由，系统将展示给学员。
                </DialogDescription>
            </DialogHeader>
            <form class="grid gap-4" @submit.prevent="submitDenyAppeal">
                <div class="grid gap-2">
                    <Label for="deny-notes">驳回理由</Label>
                    <textarea
                        id="deny-notes"
                        v-model="denyAppealForm.review_notes"
                        class="min-h-24 w-full rounded-md border bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                        maxlength="5000"
                        placeholder="请填写驳回理由…"
                    />
                    <p
                        v-if="denyAppealForm.errors.review_notes"
                        class="text-sm text-destructive"
                    >
                        {{ denyAppealForm.errors.review_notes }}
                    </p>
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="denyAppealForm.processing"
                        @click="denyDialogOpen = false"
                    >
                        取消
                    </Button>
                    <Button
                        type="submit"
                        variant="destructive"
                        :disabled="
                            denyAppealForm.processing ||
                            denyAppealForm.review_notes.trim().length === 0
                        "
                    >
                        确认驳回
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
