<script setup lang="ts">
import { Head, router, useForm, usePoll } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import FlowStep from '@/components/FlowStep.vue';
import InputError from '@/components/InputError.vue';
import PriorityBadge from '@/components/PriorityBadge.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { dashboard } from '@/routes';
import { approve, retry } from '@/routes/tickets';
import type { Ticket } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Tickets', href: dashboard() }] },
});

const props = defineProps<{ ticket: Ticket; canRetry: boolean }>();

const sources = computed(() => props.ticket.sources ?? []);
const isWorking = computed(() => props.ticket.status === 'working');
const isAnswered = computed(() => props.ticket.status === 'answered');

const form = useForm({ reply: props.ticket.reply ?? '' });

// Show a new draft, but never overwrite text the reviewer has changed.
watch(
    () => props.ticket.reply,
    (next, previous) => {
        if (form.reply === '' || form.reply === previous) {
            form.reply = next ?? '';
        }
    },
);

const { start, stop } = usePoll(
    2000,
    { only: ['ticket', 'canRetry'] },
    { autoStart: false },
);

watch(isWorking, (working) => (working ? start() : stop()), {
    immediate: true,
});

function percent(similarity: number): string {
    return `${Math.round(similarity * 100)}%`;
}
</script>

<template>
    <Head title="Ticket" />

    <div
        class="mx-auto w-full max-w-3xl space-y-8 p-4 lg:max-w-6xl lg:space-y-4"
    >
        <header class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-xl font-semibold tracking-tight">
                Ticket #{{ ticket.id }}
            </h1>
            <div class="flex items-center gap-3">
                <StatusBadge :status="ticket.status" />
                <Button
                    v-if="canRetry"
                    variant="outline"
                    size="sm"
                    @click="
                        router.post(
                            retry(ticket.id).url,
                            {},
                            { preserveScroll: true },
                        )
                    "
                    >Ask the AI again</Button
                >
            </div>
        </header>

        <div class="grid gap-8 lg:grid-cols-2 lg:gap-10">
            <ol>
                <FlowStep :number="1" title="Question" tag="Customer">
                    <div class="rounded-xl border bg-card p-4">
                        <p class="text-xs text-muted-foreground">
                            {{ ticket.customer_name }}
                        </p>
                        <p class="mt-1 text-sm break-words whitespace-pre-wrap">
                            {{ ticket.question }}
                        </p>
                    </div>
                </FlowStep>

                <FlowStep
                    :number="2"
                    title="Search the documents"
                    tag="RAG: retrieval"
                    hint="The question becomes a vector. The database returns the passages with the closest meaning."
                >
                    <p
                        v-if="isWorking"
                        class="flex items-center gap-2 text-sm text-muted-foreground"
                    >
                        <Spinner /> Searching…
                    </p>
                    <p
                        v-else-if="!sources.length"
                        class="text-sm text-muted-foreground"
                    >
                        {{
                            ticket.status === 'failed'
                                ? 'The search did not finish.'
                                : 'No passages are saved for this reply.'
                        }}
                    </p>
                    <div
                        v-else
                        class="space-y-2 lg:max-h-[max(10rem,calc(100svh-26rem))] lg:overflow-y-auto"
                    >
                        <details
                            v-for="source in sources"
                            :key="source.number"
                            class="rounded-lg border bg-card p-3 text-sm"
                            :class="{ 'border-primary': source.used }"
                        >
                            <summary class="cursor-pointer">
                                <span class="font-medium"
                                    >[{{ source.number }}]
                                    {{ source.document }}, page
                                    {{ source.page }}</span
                                >
                                <span class="ml-2 text-muted-foreground"
                                    >{{
                                        percent(source.similarity)
                                    }}
                                    similar</span
                                >
                                <Badge v-if="source.used" class="ml-2"
                                    >Used in the reply</Badge
                                >
                            </summary>
                            <p
                                class="mt-2 text-xs break-words whitespace-pre-wrap text-muted-foreground"
                            >
                                {{ source.content }}
                            </p>
                        </details>
                    </div>
                </FlowStep>
            </ol>
            <ol start="3">
                <FlowStep
                    :number="3"
                    title="Sort and draft"
                    tag="AI: generation"
                    hint="The model sees only these passages and must name the ones it used."
                >
                    <p
                        v-if="isWorking"
                        class="flex items-center gap-2 text-sm text-muted-foreground"
                    >
                        <Spinner /> Waiting for the search…
                    </p>
                    <template v-else>
                        <div
                            v-if="ticket.priority || ticket.category"
                            class="flex flex-wrap gap-2"
                        >
                            <PriorityBadge
                                v-if="ticket.priority"
                                :priority="ticket.priority"
                            />
                            <Badge
                                v-if="ticket.category"
                                variant="outline"
                                class="capitalize"
                                >{{ ticket.category }}</Badge
                            >
                        </div>
                        <p v-if="ticket.summary" class="text-sm">
                            {{ ticket.summary }}
                        </p>
                        <p
                            v-if="ticket.status === 'no_answer'"
                            class="rounded-lg bg-muted p-3 text-sm lg:p-2"
                        >
                            The documents do not answer this, so the AI wrote no
                            reply. If the question was short, try a full
                            sentence.
                        </p>
                        <p
                            v-if="ticket.status === 'failed'"
                            class="text-sm text-destructive"
                        >
                            The AI service could not be reached. Ask it again,
                            or write the reply yourself.
                        </p>
                    </template>
                </FlowStep>

                <FlowStep
                    :number="4"
                    title="Check and approve"
                    tag="Support team"
                    hint="The AI only suggests. A support team member makes the final decision."
                >
                    <div
                        v-if="isAnswered"
                        class="rounded-xl border border-success-foreground/25 bg-success p-4"
                    >
                        <p class="text-sm break-words whitespace-pre-wrap">
                            {{ ticket.reply }}
                        </p>
                        <p class="mt-3 text-xs text-success-foreground">
                            Approved. This demo does not email the customer.
                        </p>
                    </div>
                    <form
                        v-else-if="!isWorking"
                        class="space-y-3"
                        @submit.prevent="
                            form.submit(approve(ticket.id), {
                                preserveScroll: true,
                            })
                        "
                    >
                        <textarea
                            v-model="form.reply"
                            aria-label="Reply"
                            rows="8"
                            maxlength="5000"
                            required
                            placeholder="Write the reply yourself"
                            :class="
                                ticket.status === 'drafted'
                                    ? 'lg:h-[clamp(6rem,calc(100svh-32rem),12rem)]'
                                    : 'lg:h-16'
                            "
                            class="w-full rounded-md border border-input bg-card px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        />
                        <InputError :message="form.errors.reply" />
                        <Button
                            type="submit"
                            :disabled="form.processing || !form.reply.trim()"
                            >Approve reply</Button
                        >
                    </form>
                </FlowStep>
            </ol>
        </div>
    </div>
</template>
