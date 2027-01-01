<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PublicHeader from '@/components/PublicHeader.vue';
import StartDemoButton from '@/components/StartDemoButton.vue';

const steps = [
    { title: 'A customer asks', text: '“My lamp does not turn on.”' },
    {
        title: 'Search finds the facts',
        text: 'The closest passages from the company’s own documents.',
    },
    {
        title: 'AI drafts a reply',
        text: 'Using only those passages, and showing which ones.',
    },
    {
        title: 'A person approves',
        text: 'The AI suggests. It never has the last word.',
    },
];
</script>

<template>
    <Head title="Welcome" />

    <div class="flex min-h-screen flex-col bg-background text-foreground">
        <PublicHeader />

        <main
            class="mx-auto flex w-full max-w-4xl flex-1 flex-col justify-center gap-12 p-6"
        >
            <div class="max-w-2xl space-y-4">
                <h1 class="text-4xl font-semibold tracking-tight text-balance">
                    Support replies, drafted by AI from your own documents
                </h1>
                <p class="text-lg text-muted-foreground">
                    ResolveDesk finds the answer in the company’s documents,
                    writes a draft and shows its sources. A person approves it.
                </p>
                <StartDemoButton />
                <p class="text-sm text-muted-foreground">
                    No account needed. You get a private workspace with a sample
                    document.
                </p>
            </div>

            <ol class="grid gap-6 sm:grid-cols-4">
                <li
                    v-for="(step, index) in steps"
                    :key="step.title"
                    class="space-y-1 border-t pt-4"
                >
                    <h2 class="font-medium">
                        {{ index + 1 }}. {{ step.title }}
                    </h2>
                    <p class="text-sm text-muted-foreground">{{ step.text }}</p>
                </li>
            </ol>
        </main>
    </div>
</template>
