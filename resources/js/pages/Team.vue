<script setup lang="ts">
import { Form, Head, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { show } from '@/routes/team';
import { destroy, store } from '@/routes/team/tokens';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Team and integrations', href: show() }],
    },
});

const props = defineProps<{
    team: { id: number; name: string; ai_credits: number };
    members: { id: number; name: string; email: string }[];
    tokens: {
        id: number;
        name: string;
        abilities: string[];
        last_used_at: string | null;
    }[];
    inviteUrl: string;
    mcpUrl: string;
    apiUrl: string;
}>();

const page = usePage();
const newToken = computed(() => page.flash.token as string | undefined);

const apiExample = computed(
    () => `curl -X POST ${props.apiUrl} \\
  -H "Authorization: Bearer YOUR_TOKEN" \\
  -H "Accept: application/json" \\
  -H "Content-Type: application/json" \\
  -H "Idempotency-Key: contact-form-1001" \\
  -d '{"customer_name":"Ada","customer_email":"ada@example.com","subject":"Delivery","body":"When will my order arrive?"}'`,
);
const mcpExample = computed(
    () =>
        `claude mcp add --transport http resolvedesk ${props.mcpUrl} --header "Authorization: Bearer YOUR_TOKEN"`,
);

function revoke(id: number, name: string) {
    if (window.confirm(`Revoke “${name}”? Anything using it stops working.`)) {
        router.delete(destroy(id).url, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Team and integrations" />

    <div class="mx-auto w-full max-w-3xl space-y-10 p-4">
        <section class="space-y-4">
            <Heading
                :title="team.name"
                :description="`${team.ai_credits} AI drafts left this month`"
            />
            <ul class="divide-y rounded-xl border">
                <li
                    v-for="member in members"
                    :key="member.id"
                    class="flex flex-wrap justify-between gap-2 p-3 text-sm"
                >
                    <span>{{ member.name }}</span>
                    <span class="text-muted-foreground">{{
                        member.email
                    }}</span>
                </li>
            </ul>
            <div class="grid gap-2">
                <Label for="invite"
                    >Invitation link for new colleagues, valid for 3 days</Label
                >
                <Input
                    id="invite"
                    :model-value="inviteUrl"
                    readonly
                    @focus="($event.target as HTMLInputElement).select()"
                />
            </div>
        </section>

        <section class="space-y-4">
            <Heading
                variant="small"
                title="Access tokens"
                description="Connect your website through the API, or an AI assistant through MCP."
            />

            <div
                v-if="newToken"
                class="space-y-2 rounded-xl border bg-muted/50 p-4"
            >
                <p class="text-sm font-medium">
                    Copy this token now. It is not shown again.
                </p>
                <code class="block text-xs break-all" data-test="new-token">{{
                    newToken
                }}</code>
            </div>

            <Form
                v-bind="store.form()"
                reset-on-success
                :options="{ preserveScroll: true }"
                class="flex flex-wrap items-end gap-3"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label for="token-name">Name</Label>
                    <Input
                        id="token-name"
                        name="name"
                        maxlength="50"
                        placeholder="Website"
                        required
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="token-ability">Access</Label>
                    <select
                        id="token-ability"
                        name="ability"
                        class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="tickets">Send tickets (API)</option>
                        <option value="mcp">AI assistant (MCP)</option>
                    </select>
                </div>
                <Button type="submit" :disabled="processing"
                    >Create token</Button
                >
                <InputError :message="errors.name ?? errors.ability" />
            </Form>

            <ul v-if="tokens.length" class="divide-y rounded-xl border">
                <li
                    v-for="token in tokens"
                    :key="token.id"
                    class="flex items-center justify-between gap-3 p-3 text-sm"
                >
                    <div>
                        <p>{{ token.name }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{
                                token.abilities.includes('mcp') ? 'MCP' : 'API'
                            }}
                            ·
                            {{
                                token.last_used_at
                                    ? `last used ${new Date(token.last_used_at).toLocaleString()}`
                                    : 'never used'
                            }}
                        </p>
                    </div>
                    <Button
                        variant="ghost"
                        size="sm"
                        @click="revoke(token.id, token.name)"
                        >Revoke</Button
                    >
                </li>
            </ul>
        </section>

        <section class="space-y-4">
            <Heading
                variant="small"
                title="Send a ticket from your website"
                description="Use a new Idempotency-Key for each ticket, and the same one when you retry. A retry never creates a second ticket."
            />
            <pre class="overflow-x-auto rounded-xl border p-4 text-xs">{{
                apiExample
            }}</pre>
            <Heading
                variant="small"
                title="Connect Claude Code"
                description="It can read tickets, search the knowledge base and save drafts. It cannot send replies."
            />
            <pre class="overflow-x-auto rounded-xl border p-4 text-xs">{{
                mcpExample
            }}</pre>
        </section>
    </div>
</template>
