<script setup lang="ts">
import { Head, usePoll } from '@inertiajs/vue3';
import { ArrowUp } from '@lucide/vue';
import { nextTick, onMounted, ref, useTemplateRef, watch } from 'vue';
import AnswerCard from '@/components/AnswerCard.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { askQuestion } from '@/lib/askQuestion';
import { index } from '@/routes/documents';
import { store } from '@/routes/documents/questions';
import type { DocumentSummary, Exchange } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Knowledge base', href: index() }] },
});

const props = defineProps<{
    document: Omit<DocumentSummary, 'created_at'>;
    questions: Exchange[];
}>();

const exchanges = ref<Exchange[]>([...props.questions]);
const question = ref('');
const asking = ref(false);
const error = ref('');
const bottom = useTemplateRef<HTMLDivElement>('bottom');

const { start, stop } = usePoll(
    2000,
    { only: ['document'] },
    { autoStart: false },
);

watch(
    () => props.document.status,
    (status) => (status === 'processing' ? start() : stop()),
    { immediate: true },
);

async function scrollToBottom() {
    await nextTick();
    bottom.value?.scrollIntoView({ block: 'end' });
}

onMounted(scrollToBottom);

async function ask() {
    const text = question.value.trim();

    if (!text || asking.value) {
        return;
    }

    asking.value = true;
    error.value = '';
    question.value = '';

    exchanges.value.push({
        id: -Date.now(),
        question: text,
        answer: '',
        sources: [],
    });

    // Read back through the ref so that changes are reactive.
    const exchange = exchanges.value[exchanges.value.length - 1];
    void scrollToBottom();

    try {
        await askQuestion(store(props.document.id).url, text, {
            onSources: (sources) => (exchange.sources = sources),
            onDelta: (delta) => {
                exchange.answer += delta;
                void scrollToBottom();
            },
        });
    } catch (e) {
        // The server saves complete answers only, so drop the partial one and let the user retry.
        exchanges.value.pop();
        question.value = text;
        error.value =
            e instanceof Error && !(e instanceof TypeError)
                ? e.message
                : 'The connection was lost. Please try again.';
    } finally {
        asking.value = false;
    }
}
</script>

<template>
    <Head :title="document.name" />

    <div class="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-6 p-4">
        <header>
            <h1 class="text-lg font-semibold break-words">
                {{ document.name }}
            </h1>
            <p class="text-sm text-muted-foreground">
                {{ document.page_count }}
                {{ document.page_count === 1 ? 'page' : 'pages' }}
            </p>
        </header>

        <div class="flex-1 space-y-8" aria-live="polite">
            <p
                v-if="document.status === 'processing'"
                class="flex items-center gap-2 text-sm text-muted-foreground"
            >
                <Spinner /> Preparing this document for questions…
            </p>
            <p
                v-else-if="document.status === 'failed'"
                class="text-sm text-destructive"
            >
                This document could not be processed. Delete it and upload it
                again.
            </p>
            <p
                v-else-if="!exchanges.length"
                class="text-sm text-muted-foreground"
            >
                Ask anything about this document. Answers link to the passages
                they come from.
            </p>

            <AnswerCard
                v-for="exchange in exchanges"
                :key="exchange.id"
                :question="exchange.question"
                :answer="exchange.answer"
                :sources="exchange.sources"
            />
        </div>

        <form
            class="sticky bottom-0 space-y-2 bg-background py-4"
            @submit.prevent="ask"
        >
            <p v-if="error" role="alert" class="text-sm text-destructive">
                {{ error }}
            </p>
            <div class="flex gap-2">
                <Input
                    v-model="question"
                    aria-label="Question"
                    placeholder="Ask a question about this document"
                    maxlength="1000"
                    autocomplete="off"
                    :disabled="document.status !== 'ready'"
                />
                <Button
                    type="submit"
                    size="icon"
                    aria-label="Ask"
                    :disabled="
                        asking ||
                        !question.trim() ||
                        document.status !== 'ready'
                    "
                >
                    <Spinner v-if="asking" />
                    <ArrowUp v-else />
                </Button>
            </div>
        </form>
        <div ref="bottom" />
    </div>
</template>
