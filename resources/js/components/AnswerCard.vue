<script setup lang="ts">
import { computed, ref } from 'vue';
import AnswerText from '@/components/AnswerText.vue';
import { Spinner } from '@/components/ui/spinner';
import type { Source } from '@/types';

const props = defineProps<{
    question: string;
    answer: string;
    sources: Source[];
}>();

const openNumber = ref<number | null>(null);

const openSource = computed(() =>
    props.sources.find((source) => source.number === openNumber.value),
);

function toggle(number: number) {
    openNumber.value = openNumber.value === number ? null : number;
}
</script>

<template>
    <article class="space-y-3">
        <p
            class="ml-auto w-fit max-w-[85%] rounded-2xl bg-primary px-4 py-2 text-sm break-words whitespace-pre-wrap text-primary-foreground"
        >
            {{ question }}
        </p>

        <div class="max-w-[85%] space-y-3">
            <AnswerText
                v-if="answer"
                :text="answer"
                :sources="sources"
                @cite="toggle"
            />
            <p
                v-else
                class="flex items-center gap-2 text-sm text-muted-foreground"
            >
                <Spinner /> Searching the document…
            </p>

            <blockquote
                v-if="openSource"
                class="rounded-lg border bg-muted/50 p-3 text-xs"
            >
                <p class="mb-1 font-medium">
                    Source {{ openSource.number }} · Page {{ openSource.page }}
                    <span class="font-normal text-muted-foreground"
                        >· similarity
                        {{ openSource.similarity.toFixed(2) }}</span
                    >
                </p>
                <p
                    class="max-h-60 overflow-y-auto break-words whitespace-pre-wrap text-muted-foreground"
                >
                    {{ openSource.content }}
                </p>
            </blockquote>
        </div>
    </article>
</template>
