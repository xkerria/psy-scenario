<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Bot, KeyRound, Plus, Save, Star } from '@lucide/vue';
import { computed, ref } from 'vue';
import {
    store,
    update,
} from '@/actions/App/Http/Controllers/LlmProviderController';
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
                                    placeholder="Leave blank to keep existing key"
                                />
                                <Badge
                                    variant="outline"
                                    class="h-9 shrink-0 gap-1 px-3"
                                    data-test="api-key-status"
                                >
                                    {{
                                        selectedProvider.has_api_key
                                            ? (selectedProvider.api_key_preview ??
                                              'Configured')
                                            : 'Required'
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
                            variant="outline"
                            class="gap-2"
                            @click="showCustomProviderForm = true"
                        >
                            <Plus class="size-4" />
                            Custom provider
                        </Button>
                    </div>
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
