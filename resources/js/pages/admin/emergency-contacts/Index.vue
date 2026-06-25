<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    Building2,
    Filter,
    Heart,
    Phone,
    Pencil,
    Plus,
    Scale,
    SearchX,
    Shield,
    Trash2,
    Users,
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
    create as emergencyContactsCreate,
    destroy,
    edit as emergencyContactsEdit,
    index as emergencyContactsIndex,
} from '@/routes/admin/emergency-contacts';

type Contact = {
    id: string;
    region: string;
    country: string;
    province: string | null;
    city: string | null;
    name: string;
    phone: string;
    type: string;
    description: string | null;
    sort_order: number;
    is_active: boolean;
    created_at: string | null;
};

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type ContactPage = {
    data: Contact[];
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
    hotline: number;
    medical: number;
    psychological: number;
    legal: number;
    social: number;
};

const props = defineProps<{
    contacts: ContactPage;
    stats: Stats;
    filters: {
        region?: string;
        city?: string;
        type?: string;
        is_active?: string;
    };
    regionOptions: Record<string, string>;
    typeOptions: Record<string, string>;
}>();

const deleteForm = useForm({});

const contactToDelete = ref<Contact | null>(null);

const typeLabel = (type: string): string =>
    props.typeOptions[type] ?? type;

const typeVariant = (type: string) => {
    const map: Record<string, string> = {
        hotline: 'destructive',
        medical: 'default',
        psychological: 'secondary',
        legal: 'outline',
        social: 'outline',
    };

    return map[type] ?? 'secondary';
};

const paginationLabel = (label: string): string =>
    label.replace('&laquo;', '«').replace('&raquo;', '»');

const hasActiveFilters = computed(
    () => props.filters.region || props.filters.city || props.filters.type || (props.filters.is_active !== undefined && props.filters.is_active !== '' && props.filters.is_active !== null),
);

const navigateWithFilter = (key: string, value: string) => {
    const query: Record<string, string> = {};

    if (props.filters.region && key !== 'region') {
        query.region = props.filters.region;
    }

    if (props.filters.city && key !== 'city') {
        query.city = props.filters.city;
    }

    if (props.filters.type && key !== 'type') {
        query.type = props.filters.type;
    }

    if (props.filters.is_active !== undefined && props.filters.is_active !== '' && props.filters.is_active !== null && key !== 'is_active') {
        query.is_active = props.filters.is_active;
    }

    if (value && value !== 'all') {
        query[key] = value;
    }

    router.get(emergencyContactsIndex({ query }), {}, { preserveState: false });
};

const clearFilters = () => {
    router.get(emergencyContactsIndex());
};

const confirmDelete = (contact: Contact) => {
    contactToDelete.value = contact;
};

const doDelete = () => {
    if (!contactToDelete.value) {
        return;
    }

    deleteForm.submit(destroy(contactToDelete.value), {
        preserveScroll: true,
        onFinish: () => {
            contactToDelete.value = null;
        },
    });
};
</script>

<template>
    <Head title="紧急联系方式" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
        >
            <Heading
                title="紧急联系方式"
                description="管理各地区的紧急求助联系方式。学员触发安全停止后将看到相关资源。"
            />

            <div class="flex items-center gap-2">
                <Button variant="outline" as-child>
                    <Link :href="emergencyContactsCreate()">
                        <Plus class="size-4" />
                        添加联系
                    </Link>
                </Button>
            </div>
        </div>

        <!-- Stats -->
        <section class="grid gap-3 md:grid-cols-2 xl:grid-cols-6">
            <div class="flex items-center gap-3 rounded-md border p-4">
                <div
                    class="grid size-10 shrink-0 place-items-center rounded-full bg-muted"
                >
                    <Phone class="size-5 text-muted-foreground" />
                </div>
                <div>
                    <p class="text-2xl font-semibold">{{ stats.total }}</p>
                    <p class="text-xs text-muted-foreground">全部</p>
                </div>
            </div>
            <div class="flex items-center gap-3 rounded-md border p-4">
                <div
                    class="grid size-10 shrink-0 place-items-center rounded-full bg-destructive/10"
                >
                    <Shield class="size-5 text-destructive" />
                </div>
                <div>
                    <p class="text-2xl font-semibold">{{ stats.hotline }}</p>
                    <p class="text-xs text-muted-foreground">全国热线</p>
                </div>
            </div>
            <div class="flex items-center gap-3 rounded-md border p-4">
                <div
                    class="grid size-10 shrink-0 place-items-center rounded-full bg-amber-500/10"
                >
                    <Heart class="size-5 text-amber-500" />
                </div>
                <div>
                    <p class="text-2xl font-semibold">{{ stats.psychological }}</p>
                    <p class="text-xs text-muted-foreground">心理援助</p>
                </div>
            </div>
            <div class="flex items-center gap-3 rounded-md border p-4">
                <div
                    class="grid size-10 shrink-0 place-items-center rounded-full bg-blue-500/10"
                >
                    <Building2 class="size-5 text-blue-500" />
                </div>
                <div>
                    <p class="text-2xl font-semibold">{{ stats.medical }}</p>
                    <p class="text-xs text-muted-foreground">医疗机构</p>
                </div>
            </div>
            <div class="flex items-center gap-3 rounded-md border p-4">
                <div
                    class="grid size-10 shrink-0 place-items-center rounded-full bg-green-500/10"
                >
                    <Scale class="size-5 text-green-500" />
                </div>
                <div>
                    <p class="text-2xl font-semibold">{{ stats.legal }}</p>
                    <p class="text-xs text-muted-foreground">法律援助</p>
                </div>
            </div>
            <div class="flex items-center gap-3 rounded-md border p-4">
                <div
                    class="grid size-10 shrink-0 place-items-center rounded-full bg-purple-500/10"
                >
                    <Users class="size-5 text-purple-500" />
                </div>
                <div>
                    <p class="text-2xl font-semibold">{{ stats.social }}</p>
                    <p class="text-xs text-muted-foreground">社会服务</p>
                </div>
            </div>
        </section>

        <!-- Filters -->
        <div class="flex flex-wrap items-center gap-2">
            <Filter class="size-4 text-muted-foreground" />

            <Select
                :model-value="filters.region ?? 'all'"
                @update:model-value="
                    (value) => {
                        if (typeof value === 'string') {
                            navigateWithFilter('region', value);
                        }
                    }
                "
            >
                <SelectTrigger class="w-36">
                    <SelectValue placeholder="地区" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">全部地区</SelectItem>
                    <SelectItem
                        v-for="(label, value) in regionOptions"
                        :key="value"
                        :value="value"
                    >
                        {{ label }}
                    </SelectItem>
                </SelectContent>
            </Select>

            <Select
                :model-value="filters.type ?? 'all'"
                @update:model-value="
                    (value) => {
                        if (typeof value === 'string') {
                            navigateWithFilter('type', value);
                        }
                    }
                "
            >
                <SelectTrigger class="w-32">
                    <SelectValue placeholder="类型" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">全部类型</SelectItem>
                    <SelectItem
                        v-for="(label, value) in typeOptions"
                        :key="value"
                        :value="value"
                    >
                        {{ label }}
                    </SelectItem>
                </SelectContent>
            </Select>

            <Select
                :model-value="filters.is_active ?? 'all'"
                @update:model-value="
                    (value) => {
                        if (typeof value === 'string') {
                            navigateWithFilter('is_active', value);
                        }
                    }
                "
            >
                <SelectTrigger class="w-28">
                    <SelectValue placeholder="状态" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">全部状态</SelectItem>
                    <SelectItem value="1">启用</SelectItem>
                    <SelectItem value="0">停用</SelectItem>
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
            v-if="contacts.data.length"
            class="overflow-hidden rounded-lg border"
        >
            <table class="w-full text-sm">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-4 py-2 text-left font-medium">机构名称</th>
                        <th class="px-4 py-2 text-left font-medium">电话</th>
                        <th class="px-4 py-2 text-left font-medium">类型</th>
                        <th class="px-4 py-2 text-left font-medium">地区</th>
                        <th class="px-4 py-2 text-left font-medium">顺序</th>
                        <th class="px-4 py-2 text-left font-medium">状态</th>
                        <th class="w-20 px-4 py-2 text-right font-medium">
                            操作
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="contact in contacts.data"
                        :key="contact.id"
                        class="border-t transition-colors hover:bg-muted/30"
                        :class="{ 'opacity-50': !contact.is_active }"
                    >
                        <td class="px-4 py-2.5">
                            <div class="font-medium">{{ contact.name }}</div>
                            <div
                                v-if="contact.description"
                                class="text-xs text-muted-foreground"
                            >
                                {{ contact.description }}
                            </div>
                        </td>
                        <td class="px-4 py-2.5 font-mono text-xs whitespace-nowrap">
                            {{ contact.phone }}
                        </td>
                        <td class="px-4 py-2.5 whitespace-nowrap">
                            <Badge :variant="typeVariant(contact.type)">
                                {{ typeLabel(contact.type) }}
                            </Badge>
                        </td>
                        <td class="px-4 py-2.5 text-xs whitespace-nowrap">
                            {{ contact.province ?? contact.country }}
                            <span
                                v-if="contact.city"
                                class="text-muted-foreground"
                            >
                                · {{ contact.city }}
                            </span>
                        </td>
                        <td class="px-4 py-2.5 text-xs whitespace-nowrap">
                            {{ contact.sort_order }}
                        </td>
                        <td class="px-4 py-2.5 whitespace-nowrap">
                            <Badge
                                :variant="
                                    contact.is_active ? 'default' : 'secondary'
                                "
                            >
                                {{ contact.is_active ? '启用' : '停用' }}
                            </Badge>
                        </td>
                        <td class="px-4 py-2.5 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <Button variant="ghost" size="icon" as-child>
                                    <Link
                                        :href="
                                            emergencyContactsEdit(contact)
                                        "
                                    >
                                        <Pencil :size="16" />
                                    </Link>
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    @click="confirmDelete(contact)"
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
            <p v-if="hasActiveFilters">当前筛选条件下没有找到联系方式。</p>
            <p v-else>还没有紧急联系方式。请手动添加。</p>
        </div>

        <!-- Pagination -->
        <div
            v-if="contacts.last_page > 1"
            class="flex items-center justify-between gap-4"
        >
            <p class="text-xs text-muted-foreground">
                共 {{ contacts.total }} 条，第 {{ contacts.current_page }}/{{
                    contacts.last_page
                }}
                页
            </p>

            <div class="flex items-center gap-1">
                <Button
                    v-for="link in contacts.links"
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
                    <Link v-if="link.url" :href="link.url">
                        {{ paginationLabel(link.label) }}
                    </Link>
                    <span v-else>{{ paginationLabel(link.label) }}</span>
                </Button>
            </div>
        </div>

        <!-- Delete confirmation dialog -->
        <Dialog
            :open="contactToDelete !== null"
            @update:open="
                (open: boolean) => {
                    if (!open) {
                        contactToDelete = null;
                    }
                }
            "
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>确认删除</DialogTitle>
                    <DialogDescription>
                        将永久删除紧急联系方式「{{
                            contactToDelete?.name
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
                        {{ deleteForm.processing ? '删除中…' : '确认删除' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
