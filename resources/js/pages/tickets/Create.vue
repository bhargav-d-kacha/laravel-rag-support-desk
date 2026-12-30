<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import { create, store } from '@/routes/tickets';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Tickets', href: dashboard() },
            { title: 'New ticket', href: create() },
        ],
    },
});

const fields = [
    { name: 'customer_name', label: 'Customer name', type: 'text', max: 100 },
    {
        name: 'customer_email',
        label: 'Customer email',
        type: 'email',
        max: 255,
    },
    { name: 'subject', label: 'Subject', type: 'text', max: 200 },
];
</script>

<template>
    <Head title="New ticket" />

    <div class="mx-auto w-full max-w-xl space-y-6 p-4">
        <Heading
            title="New ticket"
            description="Enter a request that reached you by phone or in person. Your website can send tickets through the API."
        />

        <Form
            v-bind="store.form()"
            class="space-y-5"
            v-slot="{ errors, processing }"
        >
            <div v-for="field in fields" :key="field.name" class="grid gap-2">
                <Label :for="field.name">{{ field.label }}</Label>
                <Input
                    :id="field.name"
                    :name="field.name"
                    :type="field.type"
                    :maxlength="field.max"
                    autocomplete="off"
                    required
                />
                <InputError :message="errors[field.name]" />
            </div>
            <div class="grid gap-2">
                <Label for="body">Message</Label>
                <textarea
                    id="body"
                    name="body"
                    rows="7"
                    maxlength="5000"
                    required
                    class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
                <InputError :message="errors.body" />
            </div>
            <Button type="submit" :disabled="processing">Create ticket</Button>
        </Form>
    </div>
</template>
