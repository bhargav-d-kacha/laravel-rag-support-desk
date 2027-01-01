<script setup lang="ts">
defineProps<{ number: number; title: string; tag: string; hint?: string }>();
</script>

<template>
    <li class="relative flex gap-4 pb-8 last:pb-0 lg:pb-5 lg:last:pb-0">
        <div class="flex flex-col items-center">
            <span
                class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary text-sm font-medium text-primary-foreground"
                >{{ number }}</span
            >
            <span class="mt-2 w-px flex-1 bg-border" aria-hidden="true" />
        </div>
        <div class="min-w-0 flex-1 space-y-3 pt-1">
            <div>
                <h2 class="flex flex-wrap items-center gap-2 font-medium">
                    {{ title }}
                    <span
                        class="rounded-md bg-muted px-2 py-0.5 text-xs font-normal text-muted-foreground"
                        >{{ tag }}</span
                    >
                </h2>
                <p v-if="hint" class="mt-0.5 text-sm text-muted-foreground">
                    {{ hint }}
                </p>
            </div>
            <slot />
        </div>
    </li>
</template>
