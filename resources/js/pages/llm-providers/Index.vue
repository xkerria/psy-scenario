<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Bot, KeyRound, Star } from '@lucide/vue';
import DefaultLlmProviderController from '@/actions/App/Http/Controllers/DefaultLlmProviderController';
import { update } from '@/actions/App/Http/Controllers/LlmProviderController';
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
import { index } from '@/routes/llm-providers';

type LlmProvider = {
    id: string;
    provider: string;
    name: string;
    base_url: string | null;
    default_model: string | null;
    is_enabled: boolean;
    is_default: boolean;
    priority: number;
    has_api_key: boolean;
    api_key_preview: string | null;
    updated_at: string | null;
};

type ProviderForm = {
    name: string;
    base_url: string;
    api_key: string;
    default_model: string;
    is_enabled: boolean;
    is_default: boolean;
    priority: number;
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

const providerForms = Object.fromEntries(
    props.providers.map((provider) => [
        provider.id,
        useForm<ProviderForm>({
            name: provider.name,
            base_url: provider.base_url ?? '',
            api_key: '',
            default_model: provider.default_model ?? '',
            is_enabled: provider.is_enabled,
            is_default: provider.is_default,
            priority: provider.priority,
        }),
    ]),
) as Record<string, ReturnType<typeof useForm<ProviderForm>>>;

const submitProvider = (provider: LlmProvider) => {
    const form = providerForms[provider.id];

    form.transform((data) => ({
        ...data,
        api_key: data.api_key.trim(),
        base_url: data.base_url.trim(),
        default_model: data.default_model.trim(),
    })).submit(update(provider.id), {
        preserveScroll: true,
        onSuccess: () => form.reset('api_key'),
    });
};

const setDefaultProvider = (provider: LlmProvider) => {
    router.visit(DefaultLlmProviderController(provider.id), {
        preserveScroll: true,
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
                    description="Configure API credentials and model defaults for AI providers. The current training flow can continue using the fake provider until a real adapter is enabled."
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
                    Leave the API key field blank to keep the existing
                    credential.
                </div>
                <div>
                    Setting a default provider also enables that provider.
                </div>
            </div>
        </div>

        <div class="grid gap-4 xl:grid-cols-2">
            <Card v-for="provider in props.providers" :key="provider.id">
                <CardHeader>
                    <div class="flex items-start justify-between gap-4">
                        <div class="space-y-1">
                            <CardTitle class="flex items-center gap-2">
                                {{ provider.name }}
                                <Badge v-if="provider.is_default" class="gap-1">
                                    <Star class="size-3" />
                                    Default
                                </Badge>
                            </CardTitle>
                            <CardDescription>
                                Provider key: {{ provider.provider }}
                            </CardDescription>
                        </div>

                        <Badge
                            :variant="
                                provider.is_enabled ? 'secondary' : 'outline'
                            "
                        >
                            {{ provider.is_enabled ? 'Enabled' : 'Disabled' }}
                        </Badge>
                    </div>
                </CardHeader>

                <CardContent>
                    <form
                        class="space-y-5"
                        @submit.prevent="submitProvider(provider)"
                    >
                        <div class="grid gap-4 md:grid-cols-2">
                            <div class="grid gap-2">
                                <Label :for="`${provider.id}-name`"
                                    >Display name</Label
                                >
                                <Input
                                    :id="`${provider.id}-name`"
                                    v-model="providerForms[provider.id].name"
                                    autocomplete="off"
                                />
                                <InputError
                                    :message="
                                        providerForms[provider.id].errors.name
                                    "
                                />
                            </div>

                            <div class="grid gap-2">
                                <Label :for="`${provider.id}-priority`"
                                    >Priority</Label
                                >
                                <Input
                                    :id="`${provider.id}-priority`"
                                    v-model="
                                        providerForms[provider.id].priority
                                    "
                                    type="number"
                                    min="0"
                                    max="1000"
                                />
                                <InputError
                                    :message="
                                        providerForms[provider.id].errors
                                            .priority
                                    "
                                />
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Label :for="`${provider.id}-base-url`"
                                >Base URL</Label
                            >
                            <Input
                                :id="`${provider.id}-base-url`"
                                v-model="providerForms[provider.id].base_url"
                                type="url"
                                autocomplete="off"
                                placeholder="https://example.com/v1"
                            />
                            <InputError
                                :message="
                                    providerForms[provider.id].errors.base_url
                                "
                            />
                        </div>

                        <div class="grid gap-2">
                            <Label :for="`${provider.id}-model`"
                                >Default model</Label
                            >
                            <Input
                                :id="`${provider.id}-model`"
                                v-model="
                                    providerForms[provider.id].default_model
                                "
                                autocomplete="off"
                                placeholder="Provider model name"
                            />
                            <InputError
                                :message="
                                    providerForms[provider.id].errors
                                        .default_model
                                "
                            />
                        </div>

                        <div class="grid gap-2">
                            <div
                                class="flex items-center justify-between gap-3"
                            >
                                <Label :for="`${provider.id}-api-key`"
                                    >API Key</Label
                                >
                                <span
                                    class="text-xs text-muted-foreground"
                                    data-test="api-key-status"
                                >
                                    {{
                                        provider.has_api_key
                                            ? `Configured ${provider.api_key_preview ?? ''}`
                                            : 'Not configured'
                                    }}
                                </span>
                            </div>
                            <Input
                                :id="`${provider.id}-api-key`"
                                v-model="providerForms[provider.id].api_key"
                                type="password"
                                autocomplete="new-password"
                                placeholder="Leave blank to keep the existing key"
                            />
                            <InputError
                                :message="
                                    providerForms[provider.id].errors.api_key
                                "
                            />
                        </div>

                        <div
                            class="grid gap-3 rounded-lg border bg-muted/20 p-4 text-sm md:grid-cols-2"
                        >
                            <label class="flex items-center gap-2">
                                <input
                                    v-model="
                                        providerForms[provider.id].is_enabled
                                    "
                                    type="checkbox"
                                    class="size-4 rounded border-input"
                                />
                                <span>Enable provider</span>
                            </label>

                            <label class="flex items-center gap-2">
                                <input
                                    v-model="
                                        providerForms[provider.id].is_default
                                    "
                                    type="checkbox"
                                    class="size-4 rounded border-input"
                                />
                                <span>Make default on save</span>
                            </label>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <Button
                                type="submit"
                                :disabled="
                                    providerForms[provider.id].processing
                                "
                            >
                                Save provider
                            </Button>

                            <Button
                                type="button"
                                variant="outline"
                                :disabled="provider.is_default"
                                @click="setDefaultProvider(provider)"
                            >
                                Set as default
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
