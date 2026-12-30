<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import type { Priority } from '@/types';

defineProps<{ priority: Priority }>();

const variants = {
    urgent: 'destructive',
    high: 'default',
    normal: 'secondary',
    low: 'outline',
} as const;
</script>

<template>
    <Badge :variant="variants[priority]" class="capitalize">{{
        priority
    }}</Badge>
</template>
