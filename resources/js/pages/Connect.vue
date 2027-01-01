<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { show } from '@/routes/connect';
import { destroy, store } from '@/routes/connect/tokens';

defineOptions({
    layout: { breadcrumbs: [{ title: 'MCP', href: show() }] },
});

const props = defineProps<{
    tokens: {
        id: number;
        name: string;
        created_at: string;
        last_used_at: string | null;
    }[];
    mcpUrl: string;
}>();

const tools = [
    {
        name: 'search-knowledge-base',
        text: 'Finds passages by meaning. The same search as on a ticket.',
    },
    { name: 'list-tickets', text: 'Lists the newest tickets.' },
    { name: 'get-ticket', text: 'Reads one ticket with its sources.' },
    {
        name: 'save-draft',
        text: 'Saves a reply draft. A person still has to approve it.',
    },
];

const page = usePage();
const token = ref('');

// The token is sent once, so keep it while this page is open.
watch(
    () => page.flash.token as string | undefined,
    (next) => (token.value = next ?? token.value),
    { immediate: true },
);

const command = computed(
    () =>
        `claude mcp add --transport http resolvedesk ${props.mcpUrl} --header "Authorization: Bearer ${token.value || 'YOUR_TOKEN'}"`,
);

const question = ref('How long is the warranty?');
const request = ref('');
const response = ref('');
const running = ref(false);

/** Send a real MCP request, exactly as an AI assistant would. */
async function run(method: string, params: Record<string, unknown> = {}) {
    const body = { jsonrpc: '2.0', id: 1, method, params };
    request.value = JSON.stringify(body, null, 2);
    response.value = '';
    running.value = true;

    try {
        const result = await fetch('/mcp', {
            method: 'POST',
            headers: {
                Authorization: `Bearer ${token.value}`,
                'Content-Type': 'application/json',
                Accept: 'application/json, text/event-stream',
            },
            body: JSON.stringify(body),
        });

        response.value = result.ok
            ? readable(await result.json())
            : `The server answered with status ${result.status}.`;
    } catch {
        response.value = 'The server could not be reached. Please try again.';
    } finally {
        running.value = false;
    }
}

/** Tools return JSON as text inside JSON, which is unpacked here so that it can be read. */
function readable(message: unknown): string {
    return JSON.stringify(
        message,
        (key, value: unknown) => {
            if (key === 'text' && typeof value === 'string') {
                try {
                    return JSON.parse(value) as unknown;
                } catch {
                    return value;
                }
            }

            return value;
        },
        2,
    );
}

function revoke(id: number) {
    if (window.confirm('Revoke this token? Anything using it stops working.')) {
        router.delete(destroy(id).url, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="MCP" />

    <div class="mx-auto w-full max-w-3xl space-y-10 p-4">
        <section>
            <Heading
                title="Connect an AI assistant with MCP"
                description="MCP is a standard way to give an AI assistant tools. ResolveDesk is an MCP server, so an assistant such as Claude can work with these tickets."
            />
            <ul class="divide-y rounded-xl border">
                <li
                    v-for="tool in tools"
                    :key="tool.name"
                    class="flex flex-wrap gap-x-4 gap-y-1 p-3 text-sm"
                >
                    <code class="w-48 font-medium">{{ tool.name }}</code>
                    <span class="text-muted-foreground">{{ tool.text }}</span>
                </li>
            </ul>
            <p class="mt-3 text-sm text-muted-foreground">
                There is no tool to approve a reply. That is left to a person on
                purpose.
            </p>
        </section>

        <section class="space-y-4">
            <Heading
                variant="small"
                title="1. Create a token"
                description="It gives access to this workspace only."
            />
            <Button
                v-if="!token"
                @click="router.post(store().url, {}, { preserveScroll: true })"
                >Create token</Button
            >
            <div v-else class="space-y-2 rounded-xl border bg-muted/50 p-4">
                <p class="text-sm">Copy it now. It is not shown again.</p>
                <code class="block text-xs break-all" data-test="new-token">{{
                    token
                }}</code>
            </div>
            <ul v-if="tokens.length" class="divide-y rounded-xl border">
                <li
                    v-for="item in tokens"
                    :key="item.id"
                    class="flex items-center justify-between gap-3 p-3 text-sm"
                >
                    <span
                        >{{ item.name }}
                        <span class="text-xs text-muted-foreground"
                            >created
                            {{
                                new Date(item.created_at).toLocaleDateString()
                            }}</span
                        ></span
                    >
                    <Button variant="ghost" size="sm" @click="revoke(item.id)"
                        >Revoke</Button
                    >
                </li>
            </ul>
        </section>

        <section class="space-y-4">
            <Heading
                variant="small"
                title="2. Try it here"
                description="These buttons send real MCP requests to this server."
            />
            <div class="grid gap-2">
                <Label for="mcp-question">Question for the search</Label>
                <Input id="mcp-question" v-model="question" maxlength="1000" />
            </div>
            <div class="flex flex-wrap gap-2">
                <Button
                    :disabled="!token || running || !question.trim()"
                    @click="
                        run('tools/call', {
                            name: 'search-knowledge-base',
                            arguments: { question },
                        })
                    "
                    >Search documents</Button
                >
                <Button
                    variant="outline"
                    :disabled="!token || running"
                    @click="
                        run('tools/call', {
                            name: 'list-tickets',
                            arguments: {},
                        })
                    "
                    >List tickets</Button
                >
                <Button
                    variant="outline"
                    :disabled="!token || running"
                    @click="run('tools/list')"
                    >List tools</Button
                >
            </div>
            <p v-if="!token" class="text-sm text-muted-foreground">
                Create a token first.
            </p>
            <div v-if="request" class="grid gap-4">
                <div>
                    <p class="mb-1 text-xs text-muted-foreground">Request</p>
                    <pre
                        class="overflow-x-auto rounded-xl border p-4 text-xs"
                        >{{ request }}</pre>
                </div>
                <div>
                    <p class="mb-1 text-xs text-muted-foreground">Response</p>
                    <pre
                        class="max-h-96 overflow-auto rounded-xl border p-4 text-xs break-words whitespace-pre-wrap"
                        data-test="mcp-response"
                        >{{ running ? 'Waiting…' : response }}</pre>
                </div>
            </div>
        </section>

        <section class="space-y-4">
            <Heading
                variant="small"
                title="3. Connect Claude Code"
                description="Run this command, then ask: “Search my ResolveDesk documents for the warranty.”"
            />
            <pre
                class="rounded-xl border p-4 text-xs break-all whitespace-pre-wrap"
                >{{ command }}</pre>
        </section>
    </div>
</template>
