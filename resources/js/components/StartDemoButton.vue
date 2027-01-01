<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { store } from '@/routes/demo';
</script>

<template>
    <Form v-bind="store.form()" v-slot="{ processing }">
        <Button type="submit" size="lg" :disabled="processing">
            {{ $page.props.auth.user ? 'Open the demo' : 'Try the demo' }}
        </Button>
    </Form>
</template>
