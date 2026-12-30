<script setup lang="ts">
import { computed } from 'vue';
import type { Source } from '@/types';

const props = defineProps<{ text: string; sources: Source[] }>();
const emit = defineEmits<{ cite: [number: number] }>();

// Split "…text [1][2] text…" so that each known citation can be rendered as a button.
const parts = computed(() =>
    props.text
        .replace(/\[(\d+(?:\s*,\s*\d+)+)\]/g, (_, list: string) =>
            list
                .split(',')
                .map((number) => `[${number.trim()}]`)
                .join(''),
        )
        .split(/(\[\d+\])/)
        .filter((part) => part !== '')
        .map((text) => {
            const number = Number(/^\[(\d+)\]$/.exec(text)?.[1]);
            const source = props.sources.find((s) => s.number === number);

            return { text, source };
        }),
);
</script>

<template>
    <p class="text-sm leading-relaxed break-words whitespace-pre-wrap">
        <template v-for="(part, index) in parts" :key="index"
            ><button
                v-if="part.source"
                type="button"
                class="mx-0.5 rounded bg-muted px-1.5 text-xs font-medium hover:bg-accent"
                :aria-label="`Show source ${part.source.number}, page ${part.source.page}`"
                @click="emit('cite', part.source.number)"
            >
                {{ part.source.number }}</button
            ><template v-else>{{ part.text }}</template></template
        >
    </p>
</template>
