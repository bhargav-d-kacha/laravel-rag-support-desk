<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { dashboard, login, register } from '@/routes';

const steps = [
    {
        title: 'Sorted on arrival',
        text: 'Each ticket gets a priority, a category and a summary, and the urgent ones are handled first.',
    },
    {
        title: 'Drafted from your documents',
        text: 'Replies use only your own knowledge base, and show the passages they are based on.',
    },
    {
        title: 'Approved by a person',
        text: 'Nothing is sent until someone on your team has read it. If the documents have no answer, you are told so.',
    },
];
</script>

<template>
    <Head title="Welcome" />

    <div class="flex min-h-screen flex-col bg-background text-foreground">
        <header
            class="mx-auto flex w-full max-w-4xl items-center justify-between p-6"
        >
            <span class="font-semibold">{{ $page.props.name }}</span>
            <nav class="flex gap-2">
                <Button v-if="$page.props.auth.user" as-child>
                    <Link :href="dashboard()">My tickets</Link>
                </Button>
                <template v-else>
                    <Button variant="ghost" as-child>
                        <Link :href="login()">Log in</Link>
                    </Button>
                    <Button as-child>
                        <Link :href="register()">Register</Link>
                    </Button>
                </template>
            </nav>
        </header>

        <main
            class="mx-auto flex w-full max-w-4xl flex-1 flex-col justify-center gap-12 p-6"
        >
            <div class="max-w-2xl space-y-4">
                <h1 class="text-4xl font-semibold tracking-tight text-balance">
                    Answer support tickets from the documents you already have
                </h1>
                <p class="text-lg text-muted-foreground">
                    ResolveDesk sorts incoming tickets and drafts the replies.
                    Your team checks and sends them.
                </p>
            </div>

            <ol class="grid gap-6 sm:grid-cols-3">
                <li v-for="step in steps" :key="step.title" class="space-y-1">
                    <h2 class="font-medium">{{ step.title }}</h2>
                    <p class="text-sm text-muted-foreground">{{ step.text }}</p>
                </li>
            </ol>
        </main>
    </div>
</template>
