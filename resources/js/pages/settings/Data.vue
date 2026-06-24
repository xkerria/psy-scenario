<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { edit, export as exportData } from '@/routes/data';
import { destroy } from '@/routes/data/training';

defineProps<{
    trainingSessionCount: number;
    latestTrainingSessionAt: string | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Data settings',
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Data settings" />

    <h1 class="sr-only">Data settings</h1>

    <div class="flex flex-col space-y-8">
        <Heading
            variant="small"
            title="Data"
            description="Download or delete your training data"
        />

        <section class="grid gap-4 rounded-lg border bg-card p-4">
            <div class="grid gap-1">
                <h2 class="font-medium">Training data</h2>
                <p class="text-sm text-muted-foreground">
                    {{ trainingSessionCount }} saved training sessions
                </p>
                <p
                    v-if="latestTrainingSessionAt"
                    class="text-xs text-muted-foreground"
                >
                    Latest update: {{ latestTrainingSessionAt }}
                </p>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row">
                <Button as-child variant="outline">
                    <Link :href="exportData()" target="_blank">
                        Download JSON
                    </Link>
                </Button>
            </div>
        </section>

        <section
            class="grid gap-4 rounded-lg border border-red-100 bg-red-50 p-4 dark:border-red-200/10 dark:bg-red-700/10"
        >
            <div class="grid gap-1 text-red-700 dark:text-red-100">
                <h2 class="font-medium">Delete training data</h2>
                <p class="text-sm">
                    This removes your training sessions, messages, roleplay
                    replies, feedback, and reports. LLM usage ledgers are kept
                    without training content or user attribution.
                </p>
            </div>

            <Form
                v-bind="destroy.form()"
                :options="{ preserveScroll: true }"
                v-slot="{ processing }"
            >
                <Button
                    type="submit"
                    variant="destructive"
                    :disabled="processing || trainingSessionCount === 0"
                >
                    {{ processing ? 'Deleting...' : 'Delete training data' }}
                </Button>
            </Form>
        </section>
    </div>
</template>
