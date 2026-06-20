<script setup lang="ts">
import { Head, useForm, useHttp } from '@inertiajs/vue3';
import {
    Bot,
    CircleCheck,
    CircleX,
    KeyRound,
    LoaderCircle,
    Plus,
    Save,
    Star,
    Wifi,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import {
    store,
    update,
} from '@/actions/App/Http/Controllers/LlmProviderController';
import TestLlmProviderConnectionController from '@/actions/App/Http/Controllers/TestLlmProviderConnectionController';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { index } from '@/routes/llm-providers';

type LlmProvider = {
    id: string;
    provider: string;
    name: string;
    base_url: string | null;
    default_model: string | null;
    supported_models: string[];
    is_enabled: boolean;
    is_default: boolean;
    is_custom: boolean;
    priority: number;
    has_api_key: boolean;
    api_key_preview: string | null;
    updated_at: string | null;
};

type ProviderForm = {
    name: string;
    base_url: string;
    api_key: string;
    supported_models: string[];
    supported_models_text: string;
    default_model: string;
    is_enabled: boolean;
    is_default: boolean;
    priority: number;
};

type CustomProviderForm = {
    name: string;
    base_url: string;
    api_key: string;
    supported_models: string[];
    supported_models_text: string;
    default_model: string;
    is_default: boolean;
};

type ConnectionTestResponse = {
    successful: boolean;
    message: string;
    provider: string;
    model: string;
    duration_ms: number;
    error_code: string | null;
};

const props = defineProps<{
    providers: LlmProvider[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'LLM Providers',
                href: index(),
            },
        ],
    },
});

const parseModels = (value: string): string[] => {
    return Array.from(
        new Set(
            value
                .split(',')
                .map((model) => model.trim())
                .filter(Boolean),
        ),
    );
};

const formatModels = (models: string[]): string => models.join(', ');

const selectedProviderId = ref(
    props.providers.find((provider) => provider.is_default)?.id ??
        props.providers[0]?.id ??
        '',
);
const showCustomProviderForm = ref(false);
const testingProviderId = ref<string | null>(null);
const connectionTestResults = ref<
    Record<string, ConnectionTestResponse | undefined>
>({});

const providerForms = Object.fromEntries(
    props.providers.map((provider) => [
        provider.id,
        useForm<ProviderForm>({
            name: provider.name,
            base_url: provider.base_url ?? '',
            api_key: '',
            supported_models: provider.supported_models,
            supported_models_text: formatModels(provider.supported_models),
            default_model:
                provider.default_model ?? provider.supported_models[0] ?? '',
            is_enabled: true,
            is_default: true,
            priority: provider.priority,
        }),
    ]),
) as Record<string, ReturnType<typeof useForm<ProviderForm>>>;

const customProviderForm = useForm<CustomProviderForm>({
    name: '',
    base_url: '',
    api_key: '',
    supported_models: [],
    supported_models_text: '',
    default_model: '',
    is_default: true,
});
const connectionTest = useHttp<Record<string, never>, ConnectionTestResponse>(
    {},
);

const selectedProvider = computed(() => {
    return props.providers.find(
        (provider) => provider.id === selectedProviderId.value,
    );
});

const modelOptionsFor = (providerId: string): string[] => {
    return parseModels(providerForms[providerId].supported_models_text);
};

const customModelOptions = computed(() =>
    parseModels(customProviderForm.supported_models_text),
);

const connectionFailure = (
    provider: LlmProvider,
    message: string,
    errorCode: string,
): ConnectionTestResponse => ({
    successful: false,
    message,
    provider: provider.name,
    model: providerForms[provider.id].default_model,
    duration_ms: 0,
    error_code: errorCode,
});

const parseConnectionTestResponse = (
    payload: unknown,
    provider: LlmProvider,
): ConnectionTestResponse => {
    let decoded = payload;

    if (typeof decoded === 'string') {
        try {
            decoded = JSON.parse(decoded) as unknown;
        } catch {
            return connectionFailure(
                provider,
                '连接测试失败，服务器返回了无法解析的响应。',
                'invalid_server_response',
            );
        }
    }

    if (
        typeof decoded === 'object' &&
        decoded !== null &&
        'message' in decoded &&
        typeof decoded.message === 'string'
    ) {
        return decoded as ConnectionTestResponse;
    }

    return connectionFailure(
        provider,
        '连接测试失败，请稍后重试。',
        'unknown_error',
    );
};

const syncProviderDefaultModel = (providerId: string) => {
    const form = providerForms[providerId];
    const models = modelOptionsFor(providerId);

    if (!models.includes(form.default_model)) {
        form.default_model = models[0] ?? '';
    }
};

const syncCustomDefaultModel = () => {
    if (!customModelOptions.value.includes(customProviderForm.default_model)) {
        customProviderForm.default_model = customModelOptions.value[0] ?? '';
    }
};

const submitProvider = (provider: LlmProvider) => {
    const form = providerForms[provider.id];

    form.transform((data) => ({
        ...data,
        name: data.name.trim(),
        api_key: data.api_key.trim(),
        base_url: data.base_url.trim(),
        default_model: data.default_model.trim(),
        supported_models: parseModels(data.supported_models_text),
        is_enabled: true,
        is_default: true,
    })).submit(update(provider.id), {
        preserveScroll: true,
        onSuccess: () => form.reset('api_key'),
    });
};

const submitCustomProvider = () => {
    customProviderForm
        .transform((data) => ({
            ...data,
            name: data.name.trim(),
            api_key: data.api_key.trim(),
            base_url: data.base_url.trim(),
            default_model: data.default_model.trim(),
            supported_models: parseModels(data.supported_models_text),
        }))
        .submit(store(), {
            preserveScroll: true,
            preserveState: false,
        });
};

const testProviderConnection = (provider: LlmProvider) => {
    const form = providerForms[provider.id];

    if (form.isDirty) {
        connectionTestResults.value[provider.id] = connectionFailure(
            provider,
            '请先保存当前配置，再测试已保存的连接。',
            'unsaved_changes',
        );

        return;
    }

    testingProviderId.value = provider.id;
    connectionTestResults.value[provider.id] = undefined;

    void connectionTest
        .submit(TestLlmProviderConnectionController(provider.id), {
            onSuccess: (response) => {
                connectionTestResults.value[provider.id] =
                    parseConnectionTestResponse(response, provider);
            },
            onHttpException: (response) => {
                connectionTestResults.value[provider.id] =
                    parseConnectionTestResponse(response.data, provider);
            },
            onNetworkError: () => {
                connectionTestResults.value[provider.id] = connectionFailure(
                    provider,
                    '连接测试请求失败，请检查当前网络。',
                    'browser_network_error',
                );
            },
            onFinish: () => {
                testingProviderId.value = null;
            },
        })
        .catch(() => undefined);
};
</script>

<template>
    <Head title="LLM Providers" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <div
            class="flex flex-col gap-4 rounded-xl border border-sidebar-border/70 bg-card p-6 dark:border-sidebar-border"
        >
            <div
                class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between"
            >
                <Heading
                    title="LLM Providers"
                    description="Configure provider credentials, Base URL, supported models, and the active model used by the AI training backend."
                />

                <Badge variant="outline" class="gap-2">
                    <Bot class="size-3.5" />
                    Backend configuration
                </Badge>
            </div>

            <div
                class="grid gap-3 rounded-lg border bg-muted/30 p-4 text-sm text-muted-foreground md:grid-cols-3"
            >
                <div class="flex gap-2">
                    <KeyRound class="mt-0.5 size-4 shrink-0" />
                    <span
                        >API keys are encrypted at rest and never displayed in
                        full.</span
                    >
                </div>
                <div>
                    Saving a provider enables it and sets it as the active AI.
                </div>
                <div>
                    Model choices are parsed from the comma-separated model
                    list.
                </div>
            </div>
        </div>

        <Card>
            <CardHeader>
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start">
                    <div class="min-w-0 flex-1 space-y-1">
                        <CardTitle>Provider setup</CardTitle>
                        <CardDescription>
                            Choose a preset provider, fill the required fields,
                            then save it as the active configuration.
                        </CardDescription>
                    </div>

                    <div class="flex flex-col gap-2 sm:min-w-80">
                        <Label for="provider-select">LLM provider</Label>
                        <Select v-model="selectedProviderId">
                            <SelectTrigger id="provider-select">
                                <SelectValue placeholder="Select provider" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="provider in props.providers"
                                    :key="provider.id"
                                    :value="provider.id"
                                >
                                    {{ provider.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>
            </CardHeader>

            <CardContent v-if="selectedProvider">
                <form
                    class="space-y-5"
                    @submit.prevent="submitProvider(selectedProvider)"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <Badge
                            :variant="
                                selectedProvider.is_enabled
                                    ? 'secondary'
                                    : 'outline'
                            "
                        >
                            {{
                                selectedProvider.is_enabled
                                    ? 'Enabled'
                                    : 'Not enabled'
                            }}
                        </Badge>
                        <Badge v-if="selectedProvider.is_default" class="gap-1">
                            <Star class="size-3" />
                            Active AI
                        </Badge>
                        <Badge
                            v-if="selectedProvider.is_custom"
                            variant="outline"
                        >
                            Custom
                        </Badge>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="grid gap-2">
                            <Label :for="`${selectedProvider.id}-name`"
                                >Display name</Label
                            >
                            <Input
                                :id="`${selectedProvider.id}-name`"
                                v-model="
                                    providerForms[selectedProvider.id].name
                                "
                                autocomplete="off"
                            />
                            <InputError
                                :message="
                                    providerForms[selectedProvider.id].errors
                                        .name
                                "
                            />
                        </div>

                        <div class="grid gap-2">
                            <Label :for="`${selectedProvider.id}-api-key`"
                                >API Key</Label
                            >
                            <div class="flex gap-2">
                                <Input
                                    :id="`${selectedProvider.id}-api-key`"
                                    v-model="
                                        providerForms[selectedProvider.id]
                                            .api_key
                                    "
                                    type="password"
                                    autocomplete="new-password"
                                    :placeholder="
                                        selectedProvider.has_api_key
                                            ? `${selectedProvider.api_key_preview ?? '••••'} 已保存；输入新 Key 才会替换`
                                            : '请输入 API Key'
                                    "
                                />
                                <Badge
                                    variant="outline"
                                    class="h-9 shrink-0 gap-1 px-3"
                                    data-test="api-key-status"
                                >
                                    {{
                                        selectedProvider.has_api_key
                                            ? '已保存'
                                            : '未配置'
                                    }}
                                </Badge>
                            </div>
                            <InputError
                                :message="
                                    providerForms[selectedProvider.id].errors
                                        .api_key
                                "
                            />
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label :for="`${selectedProvider.id}-base-url`"
                            >Base URL</Label
                        >
                        <Input
                            :id="`${selectedProvider.id}-base-url`"
                            v-model="
                                providerForms[selectedProvider.id].base_url
                            "
                            type="url"
                            autocomplete="off"
                            placeholder="https://example.com/v1"
                        />
                        <InputError
                            :message="
                                providerForms[selectedProvider.id].errors
                                    .base_url
                            "
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label :for="`${selectedProvider.id}-models`"
                            >Supported models</Label
                        >
                        <textarea
                            :id="`${selectedProvider.id}-models`"
                            v-model="
                                providerForms[selectedProvider.id]
                                    .supported_models_text
                            "
                            class="min-h-24 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50"
                            autocomplete="off"
                            @blur="
                                syncProviderDefaultModel(selectedProvider.id)
                            "
                        />
                        <InputError
                            :message="
                                providerForms[selectedProvider.id].errors
                                    .supported_models
                            "
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label :for="`${selectedProvider.id}-model`"
                            >Active model</Label
                        >
                        <Select
                            v-model="
                                providerForms[selectedProvider.id].default_model
                            "
                        >
                            <SelectTrigger :id="`${selectedProvider.id}-model`">
                                <SelectValue placeholder="Select model" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="model in modelOptionsFor(
                                        selectedProvider.id,
                                    )"
                                    :key="model"
                                    :value="model"
                                >
                                    {{ model }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError
                            :message="
                                providerForms[selectedProvider.id].errors
                                    .default_model
                            "
                        />
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <Button
                            type="submit"
                            :disabled="
                                providerForms[selectedProvider.id].processing
                            "
                            class="gap-2"
                        >
                            <Save class="size-4" />
                            Save and activate
                        </Button>

                        <Button
                            type="button"
                            variant="secondary"
                            class="gap-2"
                            :disabled="
                                providerForms[selectedProvider.id].processing ||
                                testingProviderId === selectedProvider.id
                            "
                            @click="testProviderConnection(selectedProvider)"
                        >
                            <LoaderCircle
                                v-if="testingProviderId === selectedProvider.id"
                                class="size-4 animate-spin"
                            />
                            <Wifi v-else class="size-4" />
                            {{
                                testingProviderId === selectedProvider.id
                                    ? 'Testing...'
                                    : 'Test saved connection'
                            }}
                        </Button>

                        <Button
                            type="button"
                            variant="outline"
                            class="gap-2"
                            @click="showCustomProviderForm = true"
                        >
                            <Plus class="size-4" />
                            Custom provider
                        </Button>
                    </div>

                    <div
                        v-if="connectionTestResults[selectedProvider.id]"
                        class="flex items-start gap-3 rounded-lg border p-4 text-sm"
                        :class="
                            connectionTestResults[selectedProvider.id]
                                ?.successful
                                ? 'border-emerald-300 bg-emerald-50 text-emerald-950 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-100'
                                : 'border-destructive/40 bg-destructive/5 text-destructive'
                        "
                        data-test="connection-test-result"
                    >
                        <CircleCheck
                            v-if="
                                connectionTestResults[selectedProvider.id]
                                    ?.successful
                            "
                            class="mt-0.5 size-4 shrink-0"
                        />
                        <CircleX v-else class="mt-0.5 size-4 shrink-0" />
                        <div class="grid gap-1">
                            <p>
                                {{
                                    connectionTestResults[selectedProvider.id]
                                        ?.message
                                }}
                            </p>
                            <p
                                v-if="
                                    connectionTestResults[selectedProvider.id]
                                        ?.successful
                                "
                                class="text-xs opacity-75"
                            >
                                {{
                                    connectionTestResults[selectedProvider.id]
                                        ?.provider
                                }}
                                ·
                                {{
                                    connectionTestResults[selectedProvider.id]
                                        ?.model
                                }}
                                ·
                                {{
                                    connectionTestResults[selectedProvider.id]
                                        ?.duration_ms
                                }}
                                ms
                            </p>
                        </div>
                    </div>

                    <p class="text-xs text-muted-foreground">
                        The test uses the last saved API key, Base URL, and
                        active model. Unsaved field changes are not sent.
                    </p>
                </form>
            </CardContent>
        </Card>

        <Card v-if="showCustomProviderForm">
            <CardHeader>
                <CardTitle>Custom provider</CardTitle>
                <CardDescription>
                    Add any OpenAI-compatible or provider-specific LLM endpoint.
                </CardDescription>
            </CardHeader>

            <CardContent>
                <form class="space-y-5" @submit.prevent="submitCustomProvider">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="custom-name">Display name</Label>
                            <Input
                                id="custom-name"
                                v-model="customProviderForm.name"
                                autocomplete="off"
                            />
                            <InputError
                                :message="customProviderForm.errors.name"
                            />
                        </div>

                        <div class="grid gap-2">
                            <Label for="custom-api-key">API Key</Label>
                            <Input
                                id="custom-api-key"
                                v-model="customProviderForm.api_key"
                                type="password"
                                autocomplete="new-password"
                            />
                            <InputError
                                :message="customProviderForm.errors.api_key"
                            />
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="custom-base-url">Base URL</Label>
                        <Input
                            id="custom-base-url"
                            v-model="customProviderForm.base_url"
                            type="url"
                            autocomplete="off"
                            placeholder="https://example.com/v1"
                        />
                        <InputError
                            :message="customProviderForm.errors.base_url"
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label for="custom-models">Supported models</Label>
                        <textarea
                            id="custom-models"
                            v-model="customProviderForm.supported_models_text"
                            class="min-h-24 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50"
                            autocomplete="off"
                            @blur="syncCustomDefaultModel"
                        />
                        <InputError
                            :message="
                                customProviderForm.errors.supported_models
                            "
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label for="custom-model">Active model</Label>
                        <Select v-model="customProviderForm.default_model">
                            <SelectTrigger id="custom-model">
                                <SelectValue placeholder="Select model" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="model in customModelOptions"
                                    :key="model"
                                    :value="model"
                                >
                                    {{ model }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError
                            :message="customProviderForm.errors.default_model"
                        />
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <Button
                            type="submit"
                            :disabled="customProviderForm.processing"
                            class="gap-2"
                        >
                            <Save class="size-4" />
                            Create and activate
                        </Button>

                        <Button
                            type="button"
                            variant="outline"
                            @click="showCustomProviderForm = false"
                        >
                            Cancel
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
