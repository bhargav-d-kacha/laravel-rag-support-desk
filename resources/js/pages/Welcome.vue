<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PublicHeader from '@/components/PublicHeader.vue';
import StartDemoButton from '@/components/StartDemoButton.vue';

const reasons = [
    {
        title: 'Problem for the customer',
        text: 'Terms & Conditions are long, so many people don’t read them. They ask a question instead.',
    },
    {
        title: 'Problem for the company',
        text: 'Support gets the same questions again and again. Each time, someone must find the rule and write a reply.',
    },
    {
        title: 'Solution',
        text: 'AI finds the rule in the document and writes a draft. A support team member checks it, edits it if needed and approves it.',
    },
    {
        title: 'Benefit',
        text: 'Support can reply faster, and a person still checks every reply.',
    },
];

const steps = [
    {
        title: 'A customer asks',
        text: '“I got my order 10 days ago. Can I return it?”',
    },
    {
        title: 'Search finds the facts',
        text: 'The closest passages from the company’s own documents.',
    },
    {
        title: 'AI drafts a reply',
        text: 'Using only those passages, and showing which ones.',
    },
    {
        title: 'Your support team approves',
        text: 'A team member checks the draft and its source.',
    },
];
</script>

<template>
    <Head title="Welcome" />

    <div class="flex min-h-screen flex-col bg-background text-foreground">
        <PublicHeader class="lg:max-w-6xl lg:py-3" />

        <main
            class="mx-auto flex w-full max-w-4xl flex-1 flex-col justify-center gap-12 p-6 pb-16 lg:max-w-6xl lg:gap-4 lg:py-3"
        >
            <div class="grid gap-6 lg:grid-cols-2">
                <div
                    class="flex flex-col justify-center gap-4 rounded-2xl bg-hero p-6 text-hero-foreground lg:gap-3 lg:px-7"
                >
                    <h1
                        class="text-4xl font-semibold tracking-tight text-balance lg:text-3xl"
                    >
                        AI support desk that answers customer questions from
                        company documents
                    </h1>
                    <p class="text-lg text-hero-muted lg:text-base">
                        Reading long Terms &amp; Conditions is hard. Asking a
                        question is easy. AI finds the answer in the document
                        and drafts the reply. Your support team approves it.
                    </p>
                    <StartDemoButton />
                    <p class="text-sm text-hero-muted">
                        No account needed. You get a private workspace with
                        sample Terms &amp; Conditions.
                    </p>
                </div>

                <section
                    class="space-y-4 rounded-2xl border bg-card p-6 lg:space-y-2 lg:p-5"
                >
                    <h2 class="text-xl font-semibold tracking-tight">
                        Why I made this project
                    </h2>
                    <dl class="divide-y border-t">
                        <div
                            v-for="reason in reasons"
                            :key="reason.title"
                            class="grid gap-1 py-4 sm:grid-cols-[14rem_1fr] sm:gap-6 lg:grid-cols-[11rem_1fr] lg:gap-4 lg:py-2 lg:text-sm"
                        >
                            <dt class="font-medium">{{ reason.title }}</dt>
                            <dd class="text-muted-foreground">
                                {{ reason.text }}
                            </dd>
                        </div>
                    </dl>
                </section>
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

            <section class="max-w-2xl space-y-2 lg:max-w-none lg:space-y-1">
                <h2 class="text-xl font-semibold tracking-tight">
                    AI for speed, people for trust
                </h2>
                <p class="text-muted-foreground lg:text-sm">
                    AI helps a business reply faster, but it can make mistakes.
                    So it does the searching and writing, and a support team
                    member makes the final decision.
                </p>
            </section>
        </main>
    </div>
</template>
