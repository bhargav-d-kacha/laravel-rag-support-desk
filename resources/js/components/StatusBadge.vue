<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import type { TicketStatus } from '@/types';

defineProps<{ status: TicketStatus }>();

const labels: Record<TicketStatus, string> = {
    working: 'AI is working',
    drafted: 'Draft to review',
    no_answer: 'No answer found',
    failed: 'AI failed',
    answered: 'Approved',
};

const variants = {
    working: 'outline',
    drafted: 'default',
    no_answer: 'secondary',
    failed: 'destructive',
    answered: 'secondary',
} as const;
</script>

<template>
    <Badge :variant="variants[status]">{{ labels[status] }}</Badge>
</template>
