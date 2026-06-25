<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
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
    index as emergencyContactsIndex,
    store,
    update,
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
};

const props = defineProps<{
    contact: Contact | null;
    typeOptions: Record<string, string>;
    regionOptions: Record<string, string>;
}>();

const isEditing = props.contact !== null;

const form = useForm({
    region: props.contact?.region ?? 'cn',
    country: props.contact?.country ?? '中国',
    province: props.contact?.province ?? '',
    city: props.contact?.city ?? '',
    name: props.contact?.name ?? '',
    phone: props.contact?.phone ?? '',
    type: props.contact?.type ?? 'psychological',
    description: props.contact?.description ?? '',
    sort_order: props.contact?.sort_order ?? 0,
    is_active: props.contact?.is_active ?? true,
});

const submit = () => {
    if (isEditing) {
        form.submit(update(props.contact!));
    } else {
        form.submit(store());
    }
};
</script>

<template>
    <Head
        :title="
            isEditing
                ? `编辑紧急联系 — ${contact?.name}`
                : '新增紧急联系'
        "
    />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <div class="flex items-center gap-4">
            <Button variant="ghost" size="icon" as-child>
                <Link :href="emergencyContactsIndex()">
                    <ArrowLeft class="size-4" />
                </Link>
            </Button>
            <Heading
                :title="isEditing ? '编辑紧急联系' : '新增紧急联系'"
                description="紧急联系方式将在学员触发安全停止后展示，帮助学员获取专业支持。"
            />
        </div>

        <Card class="max-w-2xl">
            <CardHeader>
                <CardTitle>
                    {{ isEditing ? '编辑' : '新增' }}紧急联系
                </CardTitle>
            </CardHeader>
            <CardContent>
                <form class="grid gap-6" @submit.prevent="submit">
                    <!-- Region -->
                    <div class="grid gap-2">
                        <Label for="region">地区</Label>
                        <Select
                            :model-value="form.region"
                            @update:model-value="
                                (value) => {
                                    if (typeof value === 'string') {
                                        form.region = value;
                                    }
                                }
                            "
                        >
                            <SelectTrigger id="region" class="w-48">
                                <SelectValue placeholder="选择地区" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="(label, value) in regionOptions"
                                    :key="value"
                                    :value="value"
                                >
                                    {{ label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.region" />
                    </div>

                    <!-- Country -->
                    <div class="grid gap-2">
                        <Label for="country">国家</Label>
                        <input
                            id="country"
                            v-model="form.country"
                            type="text"
                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                            placeholder="例如：中国"
                            maxlength="100"
                            required
                        />
                        <InputError :message="form.errors.country" />
                    </div>

                    <!-- Province / City -->
                    <div class="grid grid-cols-2 gap-4">
                        <div class="grid gap-2">
                            <Label for="province">省份</Label>
                            <input
                                id="province"
                                v-model="form.province"
                                type="text"
                                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                                placeholder="例如：广东省"
                                maxlength="100"
                            />
                            <InputError :message="form.errors.province" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="city">城市</Label>
                            <input
                                id="city"
                                v-model="form.city"
                                type="text"
                                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                                placeholder="例如：广州市"
                                maxlength="100"
                            />
                            <InputError :message="form.errors.city" />
                        </div>
                    </div>

                    <!-- Name -->
                    <div class="grid gap-2">
                        <Label for="name">机构名称</Label>
                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                            placeholder="例如：全国心理援助热线"
                            maxlength="255"
                            required
                        />
                        <InputError :message="form.errors.name" />
                    </div>

                    <!-- Phone -->
                    <div class="grid gap-2">
                        <Label for="phone">电话</Label>
                        <input
                            id="phone"
                            v-model="form.phone"
                            type="text"
                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                            placeholder="例如：400-161-9995"
                            maxlength="50"
                            required
                        />
                        <InputError :message="form.errors.phone" />
                    </div>

                    <!-- Type -->
                    <div class="grid gap-2">
                        <Label for="type">类型</Label>
                        <Select
                            :model-value="form.type"
                            @update:model-value="
                                (value) => {
                                    if (typeof value === 'string') {
                                        form.type = value;
                                    }
                                }
                            "
                        >
                            <SelectTrigger id="type" class="w-48">
                                <SelectValue placeholder="选择类型" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="(label, value) in typeOptions"
                                    :key="value"
                                    :value="value"
                                >
                                    {{ label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.type" />
                    </div>

                    <!-- Description -->
                    <div class="grid gap-2">
                        <Label for="description">描述</Label>
                        <textarea
                            id="description"
                            v-model="form.description"
                            class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                            placeholder="描述该机构的服务范围或特色（可选）"
                        />
                        <InputError :message="form.errors.description" />
                    </div>

                    <!-- Sort Order -->
                    <div class="grid gap-2">
                        <Label for="sort_order">排序号</Label>
                        <input
                            id="sort_order"
                            v-model.number="form.sort_order"
                            type="number"
                            min="0"
                            class="flex h-10 w-24 rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                        />
                        <InputError :message="form.errors.sort_order" />
                        <p class="text-xs text-muted-foreground">
                            值越小越靠前。全国热线排在最前面。
                        </p>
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
                                停用后该联系方式不会在前端展示。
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
                                      : '添加联系'
                            }}
                        </Button>
                        <Button variant="outline" as-child>
                            <Link :href="emergencyContactsIndex()">取消</Link>
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
