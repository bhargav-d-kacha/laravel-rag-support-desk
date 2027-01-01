<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import FlowStep from '@/components/FlowStep.vue';
import PublicHeader from '@/components/PublicHeader.vue';
import StartDemoButton from '@/components/StartDemoButton.vue';

const steps = [
    {
        title: 'Prepare the documents',
        tag: 'Once per document',
        text: 'An uploaded file is split into short passages. An embedding model turns each one into a vector: 768 numbers that represent its meaning. Both are stored in the database.',
        code: 'TextChunker, EmbedDocument',
    },
    {
        title: 'Search',
        tag: 'RAG: retrieval',
        text: 'The question becomes a vector too. The database compares it with all passages and returns up to 6 that are close enough in meaning. If none is, the AI is not asked at all.',
        code: 'Retriever',
    },
    {
        title: 'Draft',
        tag: 'AI: generation',
        text: 'Google Gemini gets the question and those passages, and nothing else. It returns fixed fields: category, priority, summary, reply and the passages it used. A reply without a source is discarded.',
        code: 'SupportAgent, AnswerTicket',
    },
    {
        title: 'Approve',
        tag: 'Human',
        text: 'A person reads the draft next to its sources, edits it and approves it.',
        code: 'TicketController',
    },
];

const parts = [
    {
        name: 'RAG',
        what: 'Retrieval-augmented generation: search first, then let the AI write from what was found.',
        here: 'Keeps replies tied to the company’s documents, and makes them checkable.',
    },
    {
        name: 'Laravel AI SDK',
        what: 'Laravel’s package for calling AI models.',
        here: 'Creates the vectors and runs the agent that writes the draft.',
    },
    {
        name: 'MCP',
        what: 'Model Context Protocol: a standard way to give AI assistants tools.',
        here: 'ResolveDesk offers four tools, so an assistant such as Claude can search and save drafts. It cannot approve them.',
    },
    {
        name: 'Laravel Boost',
        what: 'An MCP server for developers. It gives a coding assistant the project’s database schema, logs and matching Laravel documentation.',
        here: 'Used to build this project. It does not run on this website.',
    },
];

const questions = [
    {
        q: 'Why RAG instead of training a model?',
        a: 'Documents change. With RAG a new document can be used as soon as its vectors exist, and every reply can show where it comes from.',
    },
    {
        q: 'How do you stop the AI from making things up?',
        a: 'It sees only the passages found, is told to decline if they have no answer, and must name its sources. Code checks that those sources exist, and a person checks the text. This lowers the risk but does not remove it, which is why approval is required.',
    },
    {
        q: 'Why not search by keywords?',
        a: '“My lamp is dead” and “Lamp does not turn on” share one word but mean the same. Vectors compare meaning. For exact terms such as product codes, keywords would be a useful addition.',
    },
    {
        q: 'What is the difference between Boost and your MCP server?',
        a: 'Both use MCP. Boost helps a coding assistant build the app. The ResolveDesk server lets an assistant use the app.',
    },
];
</script>

<template>
    <Head title="How it works" />

    <div class="min-h-screen bg-background text-foreground">
        <PublicHeader />

        <main class="mx-auto w-full max-w-4xl space-y-16 p-6 pb-16">
            <div class="max-w-2xl space-y-3">
                <h1 class="text-3xl font-semibold tracking-tight">
                    How it works
                </h1>
                <p class="text-lg text-muted-foreground">
                    Search first, write second, and let a person decide.
                </p>
            </div>

            <ol class="max-w-2xl">
                <FlowStep
                    v-for="(step, index) in steps"
                    :key="step.title"
                    :number="index + 1"
                    :title="step.title"
                    :tag="step.tag"
                >
                    <p class="text-sm">{{ step.text }}</p>
                    <p class="text-xs text-muted-foreground">
                        In the code: <code>{{ step.code }}</code>
                    </p>
                </FlowStep>
            </ol>

            <section class="space-y-4">
                <h2 class="text-xl font-semibold tracking-tight">
                    The four technologies
                </h2>
                <dl class="divide-y border-y">
                    <div
                        v-for="part in parts"
                        :key="part.name"
                        class="grid gap-2 py-4 text-sm sm:grid-cols-[10rem_1fr_1fr] sm:gap-6"
                    >
                        <dt class="font-medium">{{ part.name }}</dt>
                        <dd class="text-muted-foreground">{{ part.what }}</dd>
                        <dd>{{ part.here }}</dd>
                    </div>
                </dl>
            </section>

            <section class="max-w-2xl space-y-6">
                <h2 class="text-xl font-semibold tracking-tight">
                    Common questions
                </h2>
                <div v-for="item in questions" :key="item.q">
                    <h3 class="font-medium">{{ item.q }}</h3>
                    <p class="mt-1 text-sm text-muted-foreground">
                        {{ item.a }}
                    </p>
                </div>
            </section>

            <StartDemoButton />
        </main>
    </div>
</template>
