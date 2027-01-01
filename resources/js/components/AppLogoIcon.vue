<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 40 42"
        :class="className"
        v-bind="$attrs"
    >
        <path
            d="M7 7.5h26a3 3 0 0 1 3 3v17a3 3 0 0 1-3 3H19l-8 6.5v-6.5H7a3 3 0 0 1-3-3v-17a3 3 0 0 1 3-3Z"
            fill="none"
            stroke="currentColor"
            stroke-width="3.5"
            stroke-linejoin="round"
        />
        <path
            d="m13.5 19 4.5 4.5 8.5-9"
            fill="none"
            stroke="currentColor"
            stroke-width="3.5"
            stroke-linecap="round"
            stroke-linejoin="round"
        />
    </svg>
</template>
