<script setup lang="ts">
import { Head, Link, router, useForm, usePoll } from '@inertiajs/vue3';
import { FileText, Trash2, Upload } from '@lucide/vue';
import { computed, useTemplateRef, watch } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { dashboard } from '@/routes';
import { destroy, index, show, store } from '@/routes/documents';
import type { DocumentStatus, DocumentSummary } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Knowledge base', href: index() }] },
});

const props = defineProps<{
    documents: DocumentSummary[];
    maxUploadKb: number;
}>();

const fileInput = useTemplateRef<HTMLInputElement>('fileInput');
const form = useForm<{ file: File | null }>({ file: null });

const maxSize = computed(() => `${+(props.maxUploadKb / 1024).toFixed(1)} MB`);

const statusLabels: Record<DocumentStatus, string> = {
    processing: 'Processing',
    ready: 'Ready',
    failed: 'Failed',
};

const statusVariants = {
    processing: 'info',
    ready: 'success',
    failed: 'destructive',
} as const;

const { start, stop } = usePoll(
    2000,
    { only: ['documents'] },
    { autoStart: false },
);

watch(
    () => props.documents.some((document) => document.status === 'processing'),
    (processing) => (processing ? start() : stop()),
    { immediate: true },
);

function upload(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    input.value = '';

    if (!file) {
        return;
    }

    if (file.size > props.maxUploadKb * 1024) {
        form.setError('file', `The file is larger than ${maxSize.value}.`);

        return;
    }

    form.clearErrors();
    form.file = file;
    form.submit(store(), {
        onHttpException: (response) => {
            form.setError(
                'file',
                response.status === 429
                    ? 'You have reached the upload limit. Please try again later.'
                    : 'The file could not be uploaded. Please try again.',
            );

            return false;
        },
    });
}

function remove(document: DocumentSummary) {
    if (window.confirm(`Delete “${document.name}”? This cannot be undone.`)) {
        router.delete(destroy(document.id).url, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Knowledge base" />

    <div class="mx-auto w-full max-w-3xl space-y-6 p-4 lg:max-w-6xl">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                title="Knowledge base"
                description="The AI answers from these documents only. Open one to see its passages and vectors."
            />
            <div>
                <input
                    ref="fileInput"
                    type="file"
                    accept=".pdf,.txt,.md"
                    class="hidden"
                    data-test="file-input"
                    @change="upload"
                />
                <Button :disabled="form.processing" @click="fileInput?.click()">
                    <Spinner v-if="form.processing" />
                    <Upload v-else />
                    {{ form.processing ? 'Reading file…' : 'Upload document' }}
                </Button>
                <p class="mt-2 text-xs text-muted-foreground">
                    PDF, TXT or Markdown, up to {{ maxSize }}
                </p>
            </div>
        </div>

        <InputError :message="form.errors.file" />

        <ul v-if="documents.length" class="divide-y rounded-xl border bg-card">
            <li
                v-for="document in documents"
                :key="document.id"
                class="flex items-center gap-3 p-4"
            >
                <span
                    class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-secondary text-secondary-foreground"
                    ><FileText class="size-5"
                /></span>
                <Link :href="show(document.id)" class="min-w-0 flex-1">
                    <span
                        class="block truncate text-sm font-medium hover:underline"
                        >{{ document.name }}</span
                    >
                    <span class="text-xs text-muted-foreground">
                        {{ document.page_count }}
                        {{ document.page_count === 1 ? 'page' : 'pages' }}
                    </span>
                </Link>
                <Badge :variant="statusVariants[document.status]">
                    {{ statusLabels[document.status] }}
                </Badge>
                <Button
                    variant="ghost"
                    size="icon"
                    :aria-label="`Delete ${document.name}`"
                    @click="remove(document)"
                >
                    <Trash2 />
                </Button>
            </li>
        </ul>

        <div
            v-else
            class="rounded-xl border border-dashed p-12 text-center text-sm text-muted-foreground"
        >
            No documents yet. Upload one so that replies can be drafted.
        </div>

        <p
            v-if="documents.some((document) => document.status === 'ready')"
            class="text-sm text-muted-foreground"
        >
            Next step:
            <Link
                :href="dashboard()"
                class="font-medium text-foreground underline underline-offset-4"
                >ask a question about your document</Link
            >
        </p>
    </div>
</template>
