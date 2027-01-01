<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { home, howItWorks } from '@/routes';
</script>

<template>
    <header
        class="mx-auto flex w-full max-w-4xl items-center justify-between p-6"
    >
        <Link :href="home()" class="flex items-center gap-2.5 font-semibold">
            <span
                class="flex size-8 items-center justify-center rounded-lg bg-primary text-primary-foreground"
                ><AppLogoIcon class="size-5"
            /></span>
            {{ $page.props.name }}</Link
        >
        <Link
            :href="howItWorks()"
            class="text-sm text-muted-foreground hover:text-foreground"
            >How it works</Link
        >
    </header>
</template>
