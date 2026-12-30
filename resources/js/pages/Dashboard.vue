<script setup lang="ts">
import { Head, Link, usePoll } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import PriorityBadge from '@/components/PriorityBadge.vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { create, show } from '@/routes/tickets';
import type { Ticket, TicketStatus } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Tickets', href: dashboard() }] },
});

defineProps<{
    status: TicketStatus;
    counts: Partial<Record<TicketStatus, number>>;
    overdue: number;
    aiCredits: number;
    tickets: {
        data: Ticket[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
}>();

const tabs: { status: TicketStatus; label: string }[] = [
    { status: 'open', label: 'Open' },
    { status: 'answered', label: 'Answered' },
    { status: 'closed', label: 'Closed' },
];

usePoll(5000);

function isOverdue(ticket: Ticket): boolean {
    return ticket.status === 'open' && new Date(ticket.due_at) < new Date();
}

function dateTime(value: string): string {
    return new Date(value).toLocaleString([], {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}
</script>

<template>
    <Head title="Tickets" />

    <div class="mx-auto w-full max-w-4xl space-y-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                title="Tickets"
                :description="`${overdue} overdue · ${aiCredits} AI drafts left this month`"
            />
            <Button as-child>
                <Link :href="create()"><Plus /> New ticket</Link>
            </Button>
        </div>

        <nav class="flex gap-1 border-b" aria-label="Ticket status">
            <Link
                v-for="tab in tabs"
                :key="tab.status"
                :href="dashboard({ query: { status: tab.status } })"
                class="border-b-2 px-3 py-2 text-sm"
                :class="
                    tab.status === status
                        ? 'border-primary font-medium'
                        : 'border-transparent text-muted-foreground hover:text-foreground'
                "
                :aria-current="tab.status === status ? 'page' : undefined"
            >
                {{ tab.label }} ({{ counts[tab.status] ?? 0 }})
            </Link>
        </nav>

        <ul v-if="tickets.data.length" class="divide-y rounded-xl border">
            <li v-for="ticket in tickets.data" :key="ticket.id">
                <Link
                    :href="show(ticket.id)"
                    class="flex items-center gap-4 p-4 hover:bg-muted/50"
                >
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium">
                            {{ ticket.subject }}
                        </p>
                        <p class="truncate text-xs text-muted-foreground">
                            {{ ticket.summary ?? ticket.customer_name }}
                        </p>
                    </div>
                    <div
                        class="hidden shrink-0 text-right text-xs text-muted-foreground sm:block"
                    >
                        <p
                            v-if="ticket.status === 'open'"
                            :class="{ 'text-destructive': isOverdue(ticket) }"
                        >
                            {{ isOverdue(ticket) ? 'Overdue since' : 'Due' }}
                            {{ dateTime(ticket.due_at) }}
                        </p>
                        <p>{{ ticket.assignee?.name ?? 'Unassigned' }}</p>
                    </div>
                    <PriorityBadge :priority="ticket.priority" />
                </Link>
            </li>
        </ul>
        <p
            v-else
            class="rounded-xl border border-dashed p-12 text-center text-sm text-muted-foreground"
        >
            No {{ status }} tickets.
        </p>

        <div
            v-if="tickets.prev_page_url || tickets.next_page_url"
            class="flex justify-between"
        >
            <Button
                v-if="tickets.prev_page_url"
                variant="outline"
                size="sm"
                as-child
            >
                <Link :href="tickets.prev_page_url">Previous</Link>
            </Button>
            <Button
                v-if="tickets.next_page_url"
                variant="outline"
                size="sm"
                class="ml-auto"
                as-child
            >
                <Link :href="tickets.next_page_url">Next</Link>
            </Button>
        </div>
    </div>
</template>
