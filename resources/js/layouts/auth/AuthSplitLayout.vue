<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { home } from '@/routes';

const page = usePage();
const name = page.props.name;

const steps = [
    {
        title: 'Upload your documents',
        text: 'Help pages and policies become your searchable knowledge base.',
    },
    {
        title: 'A customer asks a question',
        text: 'It arrives as a ticket, from your website or added by your team.',
    },
    {
        title: 'AI sorts the ticket',
        text: 'It sets a priority and a category, and writes a short summary.',
    },
    {
        title: 'AI drafts a reply',
        text: 'It uses only your documents and shows its sources. If they have no answer, it says so.',
    },
    {
        title: 'You approve and send',
        text: 'Nothing reaches the customer until a person has checked it.',
    },
];

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="grid min-h-svh lg:grid-cols-2">
        <aside
            class="order-last flex flex-col gap-10 bg-zinc-900 p-6 text-white sm:p-10 lg:order-first dark:border-r"
        >
            <Link
                :href="home()"
                class="flex items-center gap-2 text-lg font-medium"
            >
                <AppLogoIcon class="size-8 fill-current text-white" />
                {{ name }}
            </Link>
            <section
                class="flex max-w-md flex-1 flex-col justify-center gap-8 lg:mx-auto"
            >
                <h2 class="text-2xl font-semibold tracking-tight">
                    How it works
                </h2>
                <ol class="flex flex-col gap-6">
                    <li
                        v-for="(step, index) in steps"
                        :key="step.title"
                        class="flex gap-4"
                    >
                        <span
                            aria-hidden="true"
                            class="flex size-8 shrink-0 items-center justify-center rounded-full border border-zinc-600 text-sm font-medium"
                            >{{ index + 1 }}</span
                        >
                        <div class="flex flex-col gap-1">
                            <h3 class="font-medium">{{ step.title }}</h3>
                            <p class="text-sm text-zinc-300">{{ step.text }}</p>
                        </div>
                    </li>
                </ol>
            </section>
        </aside>
        <main class="flex flex-col justify-center px-6 py-12 lg:p-8">
            <div class="mx-auto flex w-full max-w-sm flex-col gap-8">
                <div class="flex flex-col gap-2 text-center">
                    <h1 class="text-xl font-medium tracking-tight" v-if="title">
                        {{ title }}
                    </h1>
                    <p class="text-sm text-muted-foreground" v-if="description">
                        {{ description }}
                    </p>
                </div>
                <slot />
            </div>
        </main>
    </div>
</template>
