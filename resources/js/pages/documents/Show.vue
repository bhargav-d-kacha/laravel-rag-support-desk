<script setup lang="ts">
import { Head, usePoll } from '@inertiajs/vue3';
import { watch } from 'vue';
import Heading from '@/components/Heading.vue';
import { Spinner } from '@/components/ui/spinner';
import { index } from '@/routes/documents';
import type { DocumentSummary, Passage } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Knowledge base', href: index() }] },
});

const props = defineProps<{
    document: Omit<DocumentSummary, 'created_at'>;
    dimensions: number;
    passages: Passage[];
}>();

const { start, stop } = usePoll(
    2000,
    { only: ['document', 'passages'] },
    { autoStart: false },
);

watch(
    () => props.document.status,
    (status) => (status === 'processing' ? start() : stop()),
    { immediate: true },
);

function preview(vector: number[]): string {
    return vector.map((value) => value.toFixed(3)).join(', ');
}
</script>

<template>
    <Head :title="document.name" />

    <div class="mx-auto w-full max-w-3xl space-y-6 p-4 lg:max-w-6xl">
        <Heading
            :title="document.name"
            :description="`This is how the AI search sees the document: short passages, each with a vector of ${dimensions} numbers that represents its meaning.`"
        />

        <p
            v-if="document.status === 'processing'"
            class="flex items-center gap-2 text-sm text-muted-foreground"
        >
            <Spinner /> Creating the vectors…
        </p>
        <p
            v-else-if="document.status === 'failed'"
            class="text-sm text-destructive"
        >
            The vectors could not be created. Delete the document and upload it
            again.
        </p>

        <ol class="grid gap-4 lg:grid-cols-2">
            <li
                v-for="(passage, position) in passages"
                :key="passage.id"
                class="min-w-0 space-y-3 rounded-xl border bg-card p-4"
            >
                <p class="text-xs text-muted-foreground">
                    Passage {{ position + 1 }}, page {{ passage.page }}
                </p>
                <p class="text-sm break-words whitespace-pre-wrap">
                    {{ passage.content }}
                </p>
                <code
                    v-if="passage.vector"
                    class="block rounded-md bg-muted px-3 py-2 text-xs break-words"
                    >vector: [{{ preview(passage.vector) }}, …]</code
                >
            </li>
        </ol>
        <p v-if="passages.length === 100" class="text-sm text-muted-foreground">
            Only the first 100 passages are shown.
        </p>
    </div>
</template>
