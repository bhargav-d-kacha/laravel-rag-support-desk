<script setup lang="ts">
import { Form, Head, Link, usePoll } from '@inertiajs/vue3';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import { show, store } from '@/routes/tickets';
import type { TicketSummary } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Tickets', href: dashboard() }] },
});

defineProps<{ tickets: TicketSummary[] }>();

const examples = [
    {
        label: 'Broken lamp',
        name: 'Ada',
        question: 'My lamp does not turn on. What can I do?',
    },
    {
        label: 'Return',
        name: 'Lena',
        question: 'Can I send my lamp back after three weeks, and who pays?',
    },
    {
        label: 'Not in the documents',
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

usePoll(5000, { only: ['tickets'] });
</script>

<template>
    <Head title="Tickets" />

    <div class="mx-auto w-full max-w-3xl space-y-10 p-4">
        <section>
            <Heading
                title="Ask as a customer"
                description="Send a question and watch the AI answer it from the knowledge base."
            />
            <Form
                v-bind="store.form()"
                class="space-y-4 rounded-xl border p-4"
                v-slot="{ errors, processing }"
            >
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-sm text-muted-foreground"
                        >Try an example:</span
                    >
                    <Button
                        v-for="example in examples"
                        :key="example.label"
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="fill(example)"
                        >{{ example.label }}</Button
                    >
                </div>
                <div class="grid gap-2">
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
                <div class="grid gap-2">
                    <Label for="question">Question</Label>
                    <textarea
                        id="question"
                        v-model="question"
                        name="question"
                        rows="3"
                        maxlength="2000"
                        required
                        class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    />
                    <InputError :message="errors.question" />
                </div>
                <Button type="submit" :disabled="processing">{{
                    processing ? 'Sending…' : 'Send question'
                }}</Button>
            </Form>
        </section>

        <section>
            <Heading variant="small" title="Tickets" />
            <ul v-if="tickets.length" class="mt-3 divide-y rounded-xl border">
                <li v-for="ticket in tickets" :key="ticket.id">
                    <Link
                        :href="show(ticket.id)"
                        class="flex items-center gap-4 p-4 hover:bg-muted/50"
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
            <p
                v-else
                class="mt-3 rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground"
            >
                No tickets yet. Send the first question above.
            </p>
        </section>
    </div>
</template>
