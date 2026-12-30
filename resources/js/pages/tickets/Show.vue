<script setup lang="ts">
import { Head, router, useForm, usePage, usePoll } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import PriorityBadge from '@/components/PriorityBadge.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { dashboard } from '@/routes';
import { claim, release, reply } from '@/routes/tickets';
import type { AiStatus, Ticket, TicketMessage } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Tickets', href: dashboard() }] },
});

const props = defineProps<{ ticket: Ticket; messages: TicketMessage[] }>();

const page = usePage();
const isMine = computed(
    () => props.ticket.assignee?.id === page.props.auth.user.id,
);
const conversation = computed(() =>
    props.messages.filter((message) => message.status !== 'draft'),
);
const draft = computed(() =>
    props.messages.find((message) => message.status === 'draft'),
);
const lastCustomerMessageId = computed(() =>
    Math.max(
        ...props.messages
            .filter((message) => message.from_customer)
            .map((message) => message.id),
    ),
);

const aiNotes: Record<Exclude<AiStatus, 'pending' | 'drafted'>, string> = {
    no_answer:
        'The knowledge base does not answer this. Write the reply yourself.',
    failed: 'The draft could not be written. The credit was returned.',
    no_credits: 'No AI drafts are left this month. Write the reply yourself.',
};

const deliveryNotes: Partial<Record<TicketMessage['status'], string>> = {
    queued: 'Sending…',
    sending: 'Sending…',
    failed: 'Delivery could not be confirmed. Contact the customer directly.',
};

const form = useForm({ body: '', last_message_id: 0 });

// Fill in a new draft, but never overwrite text the agent has changed.
watch(
    draft,
    (next, previous) => {
        if (form.body === '' || form.body === previous?.body) {
            form.body = next?.body ?? '';
        }
    },
    { immediate: true },
);

usePoll(3000, { only: ['ticket', 'messages'] });

function send() {
    form.last_message_id = lastCustomerMessageId.value;
    form.submit(reply(props.ticket.id), {
        preserveScroll: true,
        onSuccess: () => {
            if (props.ticket.status !== 'open') {
                form.reset();
            }
        },
    });
}
</script>

<template>
    <Head :title="ticket.subject" />

    <div class="mx-auto w-full max-w-3xl space-y-6 p-4">
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0 space-y-2">
                <h1 class="text-lg font-semibold break-words">
                    {{ ticket.subject }}
                </h1>
                <p class="text-sm break-words text-muted-foreground">
                    {{ ticket.customer_name }} · {{ ticket.customer_email }}
                </p>
                <div class="flex flex-wrap gap-2">
                    <PriorityBadge :priority="ticket.priority" />
                    <Badge
                        v-if="ticket.category"
                        variant="outline"
                        class="capitalize"
                        >{{ ticket.category }}</Badge
                    >
                    <Badge variant="outline" class="capitalize">{{
                        ticket.status
                    }}</Badge>
                </div>
            </div>
            <div class="flex items-center gap-3 text-sm">
                <template v-if="isMine">
                    <span class="text-muted-foreground">Assigned to you</span>
                    <Button
                        variant="outline"
                        size="sm"
                        @click="router.delete(release(ticket.id).url)"
                        >Release</Button
                    >
                </template>
                <span v-else-if="ticket.assignee" class="text-muted-foreground"
                    >{{ ticket.assignee.name }} is working on this</span
                >
                <Button
                    v-else
                    size="sm"
                    @click="router.post(claim(ticket.id).url)"
                    >Claim ticket</Button
                >
            </div>
        </header>

        <ol class="space-y-4">
            <li
                v-for="message in conversation"
                :key="message.id"
                class="max-w-[85%] rounded-xl border p-4"
                :class="{ 'ml-auto bg-muted/50': !message.from_customer }"
            >
                <p class="mb-1 text-xs text-muted-foreground">
                    {{
                        message.from_customer
                            ? ticket.customer_name
                            : (message.author ?? 'Support')
                    }}
                    · {{ new Date(message.created_at).toLocaleString() }}
                </p>
                <p class="text-sm break-words whitespace-pre-wrap">
                    {{ message.body }}
                </p>
                <p
                    v-if="deliveryNotes[message.status]"
                    class="mt-2 text-xs"
                    :class="
                        message.status === 'failed'
                            ? 'text-destructive'
                            : 'text-muted-foreground'
                    "
                >
                    {{ deliveryNotes[message.status] }}
                </p>
            </li>
        </ol>

        <section
            v-if="ticket.status === 'open'"
            class="space-y-4 rounded-xl border p-4"
        >
            <h2 class="text-sm font-medium">Reply</h2>

            <p
                v-if="ticket.ai_status === 'pending'"
                class="flex items-center gap-2 text-sm text-muted-foreground"
            >
                <Spinner /> Searching the knowledge base and writing a draft…
            </p>
            <p
                v-else-if="ticket.ai_status !== 'drafted'"
                class="text-sm text-muted-foreground"
            >
                {{ aiNotes[ticket.ai_status] }}
            </p>

            <form class="space-y-3" @submit.prevent="send">
                <textarea
                    v-model="form.body"
                    aria-label="Reply"
                    rows="8"
                    maxlength="5000"
                    required
                    class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
                <InputError :message="form.errors.body" />
                <div class="flex items-center gap-3">
                    <Button
                        type="submit"
                        :disabled="
                            !isMine || form.processing || !form.body.trim()
                        "
                        >Approve and send</Button
                    >
                    <span v-if="!isMine" class="text-xs text-muted-foreground"
                        >Claim the ticket to reply.</span
                    >
                </div>
            </form>

            <div v-if="draft?.citations.length" class="space-y-2">
                <h3 class="text-xs font-medium text-muted-foreground">
                    The draft is based on
                </h3>
                <details
                    v-for="citation in draft.citations"
                    :key="citation.id"
                    class="rounded-lg border p-3 text-xs"
                >
                    <summary class="cursor-pointer font-medium">
                        {{ citation.document }}, page {{ citation.page }}
                    </summary>
                    <p
                        class="mt-2 break-words whitespace-pre-wrap text-muted-foreground"
                    >
                        {{ citation.content }}
                    </p>
                </details>
            </div>
        </section>
    </div>
</template>
