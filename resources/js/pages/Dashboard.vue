<script setup lang="ts">
import { Form, Head, Link, usePoll } from '@inertiajs/vue3';
import { Inbox } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import { index as documentsIndex } from '@/routes/documents';
import { show, store } from '@/routes/tickets';
import type { TicketSummary } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Tickets', href: dashboard() }] },
});

defineProps<{
    documents: string[];
    hasSample: boolean;
    tickets: TicketSummary[];
}>();

const steps = [
    {
        title: 'Add a document',
        text: 'Use the sample, or upload your own.',
        href: documentsIndex(),
    },
    {
        title: 'Ask as a customer',
        text: 'AI finds the answer and drafts a reply.',
    },
    {
        title: 'Approve as support',
        text: 'Check the draft and its source.',
    },
];

const examples = [
    {
        label: 'Return an order',
        name: 'Priya',
        question:
            'I got my order 10 days ago. Can I still return it and get my money back?',
    },
    {
        label: 'Cancel an order',
        name: 'Rahul',
        question: 'My order was shipped this morning. Can I cancel it?',
    },
    {
        label: 'Ask something not in the document',
        name: 'Sam',
        question: 'Are you hiring developers?',
    },
];

const name = ref('');
const question = ref('');

function fill(example: (typeof examples)[number]) {
    name.value = example.name;
    question.value = example.question;
}

usePoll(5000, { only: ['tickets', 'documents', 'hasSample'] });
</script>

<template>
    <Head title="Tickets" />

    <div
        class="mx-auto flex w-full max-w-3xl flex-col gap-5 p-4 lg:h-[calc(100svh-3.5rem)] lg:min-h-[32rem] lg:max-w-6xl lg:gap-4"
    >
        <section class="space-y-3">
            <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                <h1 class="text-xl font-semibold tracking-tight">
                    Try it in 3 steps
                </h1>
                <p class="text-sm text-muted-foreground">
                    In this demo,
                    <strong class="font-semibold text-foreground"
                        >you are both the customer and the support team.</strong
                    >
                </p>
            </div>
            <ol
                class="grid gap-4 rounded-xl bg-hero p-4 text-hero-foreground sm:grid-cols-3"
            >
                <li
                    v-for="(step, index) in steps"
                    :key="step.title"
                    class="flex gap-3"
                >
                    <span
                        class="flex size-7 shrink-0 items-center justify-center rounded-full bg-primary text-sm font-semibold text-primary-foreground"
                        >{{ index + 1 }}</span
                    >
                    <div class="min-w-0 text-sm">
                        <h2 class="font-medium">
                            <Link
                                v-if="step.href"
                                :href="step.href"
                                class="underline underline-offset-4"
                                >{{ step.title }}</Link
                            >
                            <template v-else>{{ step.title }}</template>
                        </h2>
                        <p class="text-hero-muted">{{ step.text }}</p>
                    </div>
                </li>
            </ol>
        </section>

        <div
            class="grid min-h-0 flex-1 gap-5 lg:grid-cols-[3fr_2fr] lg:grid-rows-[minmax(0,1fr)] lg:gap-4"
        >
            <Form
                v-bind="store.form()"
                class="flex min-h-0 flex-col gap-3 rounded-xl border bg-card p-4"
                v-slot="{ errors, processing }"
            >
                <div>
                    <h2 class="font-semibold">Ask a question</h2>
                    <p class="text-sm break-words text-muted-foreground">
                        <template v-if="documents.length"
                            >AI will search:
                            <span class="font-medium text-foreground">{{
                                documents.join(', ')
                            }}</span></template
                        >
                        <template v-else
                            >No document is ready yet. Add one in the Knowledge
                            base first.</template
                        >
                    </p>
                </div>
                <div v-if="hasSample" class="space-y-1.5">
                    <p class="text-sm text-muted-foreground">
                        No question ready? Click an example for the sample Terms
                        &amp; Conditions:
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            v-for="example in examples"
                            :key="example.label"
                            type="button"
                            variant="secondary"
                            size="sm"
                            @click="fill(example)"
                            >{{ example.label }}</Button
                        >
                    </div>
                </div>
                <div class="grid gap-1.5">
                    <Label for="customer_name">Customer name</Label>
                    <Input
                        id="customer_name"
                        v-model="name"
                        name="customer_name"
                        maxlength="100"
                        autocomplete="off"
                        required
                    />
                    <InputError :message="errors.customer_name" />
                </div>
                <div class="flex min-h-0 flex-1 flex-col gap-1.5">
                    <Label for="question">Question</Label>
                    <textarea
                        id="question"
                        v-model="question"
                        name="question"
                        rows="3"
                        maxlength="2000"
                        required
                        class="min-h-14 w-full flex-1 resize-none rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 lg:max-h-40"
                    />
                    <InputError :message="errors.question" />
                </div>
                <Button
                    type="submit"
                    class="self-start"
                    :disabled="processing"
                    >{{ processing ? 'Sending…' : 'Send question' }}</Button
                >
            </Form>

            <section
                class="flex min-h-0 flex-col overflow-hidden rounded-xl border bg-card"
            >
                <div class="border-b p-4">
                    <h2 class="font-semibold">Tickets</h2>
                    <p class="text-sm text-muted-foreground">
                        Open one to check and approve the reply.
                    </p>
                </div>
                <ul
                    v-if="tickets.length"
                    class="min-h-0 divide-y overflow-y-auto"
                >
                    <li v-for="ticket in tickets" :key="ticket.id">
                        <Link
                            :href="show(ticket.id)"
                            class="flex items-center gap-3 px-4 py-3 hover:bg-muted/50"
                        >
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">
                                    {{ ticket.summary ?? ticket.question }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ ticket.customer_name }}
                                </p>
                            </div>
                            <StatusBadge :status="ticket.status" />
                        </Link>
                    </li>
                </ul>
                <div
                    v-else
                    class="flex flex-1 flex-col items-center justify-center gap-2 p-8 text-center text-sm text-muted-foreground"
                >
                    <Inbox class="size-6" aria-hidden="true" />
                    No tickets yet. Send the first question.
                </div>
            </section>
        </div>
    </div>
</template>
