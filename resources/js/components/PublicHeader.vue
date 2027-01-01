<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { home, howItWorks } from '@/routes';
</script>

<template>
    <header
        class="mx-auto flex w-full max-w-4xl items-center justify-between p-6"
    >
        <Link :href="home()" class="font-semibold">{{ $page.props.name }}</Link>
        <Link
            :href="howItWorks()"
            class="text-sm text-muted-foreground hover:text-foreground"
            >How it works</Link
        >
    </header>
</template>
