<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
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
        title: 'Search documents',
    },
    {
        name: 'list-tickets',
        title: 'List tickets',
    },
    {
        name: 'get-ticket',
        title: 'Read a ticket',
    },
    {
        name: 'save-draft',
        title: 'Save a draft',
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

const question = ref('Can I return opened earphones?');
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

/** Show what the tool returned, without the protocol fields around it. Errors are shown in full. */
function readable(message: {
    result?: { content?: { text?: string }[]; isError?: boolean };
}): string {
    const text = message.result?.content?.[0]?.text;

    if (text === undefined || message.result?.isError) {
        return JSON.stringify(message.result ?? message, null, 2);
    }

    try {
        return JSON.stringify(JSON.parse(text), null, 2);
    } catch {
        return text;
    }
}

function revoke(id: number) {
    if (window.confirm('Revoke this token? Anything using it stops working.')) {
        router.delete(destroy(id).url, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="MCP" />

    <div
        class="mx-auto flex w-full max-w-3xl flex-col gap-5 p-4 lg:h-[calc(100svh-3.5rem)] lg:min-h-[32rem] lg:max-w-6xl lg:gap-4"
    >
        <header>
            <h1 class="text-xl font-semibold tracking-tight">
                Connect an AI assistant with MCP
            </h1>
            <p class="text-sm text-muted-foreground">
                People use this website.
                <strong class="font-semibold text-foreground"
                    >AI assistants, such as Claude, use ResolveDesk through
                    MCP.</strong
                >
            </p>
        </header>

        <div
            class="grid min-h-0 flex-1 gap-5 lg:grid-cols-[2fr_3fr] lg:grid-rows-[minmax(0,1fr)] lg:gap-4"
        >
            <div class="flex min-h-0 min-w-0 flex-col gap-5 lg:gap-4">
                <section
                    class="min-h-0 flex-1 space-y-3 overflow-y-auto rounded-xl border bg-card p-4"
                >
                    <div class="flex items-center gap-3">
                        <span
                            class="flex size-7 shrink-0 items-center justify-center rounded-full bg-primary text-sm font-medium text-primary-foreground"
                            >1</span
                        >
                        <div class="min-w-0 flex-1">
                            <h2 class="font-semibold">Create a token</h2>
                            <p class="text-sm text-muted-foreground">
                                A key to this workspace only.
                            </p>
                        </div>
                        <Button
                            v-if="!token"
                            @click="
                                router.post(
                                    store().url,
                                    {},
                                    { preserveScroll: true },
                                )
                            "
                            >Create token</Button
                        >
                    </div>
                    <div
                        v-if="token"
                        class="space-y-1 rounded-md bg-muted px-3 py-2"
                    >
                        <p class="text-xs text-muted-foreground">
                            Copy it now. It is not shown again.
                        </p>
                        <code
                            class="block text-xs break-all"
                            data-test="new-token"
                            >{{ token }}</code
                        >
                    </div>
                    <ul v-if="tokens.length" class="divide-y">
                        <li
                            v-for="item in tokens"
                            :key="item.id"
                            class="flex items-center justify-between gap-3 text-sm"
                        >
                            <span
                                >{{ item.name }}
                                <span class="text-xs text-muted-foreground"
                                    >created
                                    {{
                                        new Date(
                                            item.created_at,
                                        ).toLocaleDateString()
                                    }}</span
                                ></span
                            >
                            <Button
                                variant="ghost"
                                size="sm"
                                @click="revoke(item.id)"
                                >Revoke</Button
                            >
                        </li>
                    </ul>
                </section>

                <section class="rounded-xl bg-hero p-4 text-hero-foreground">
                    <h2 class="font-semibold">What the assistant can do</h2>
                    <ul class="mt-2 space-y-2 text-sm">
                        <li v-for="tool in tools" :key="tool.name">
                            <p class="font-medium">
                                {{ tool.title }}
                                <code
                                    class="ml-1 text-xs font-normal text-hero-muted"
                                    >{{ tool.name }}</code
                                >
                            </p>
                        </li>
                    </ul>
                    <p
                        class="mt-3 border-t border-hero-foreground/15 pt-3 text-sm"
                    >
                        It cannot approve a reply. Only a person can.
                    </p>
                </section>
            </div>

            <div class="flex min-h-0 min-w-0 flex-col gap-5 lg:gap-4">
                <section
                    class="flex min-h-0 flex-1 flex-col gap-3 rounded-xl border bg-card p-4"
                >
                    <div class="flex items-center gap-3">
                        <span
                            class="flex size-7 shrink-0 items-center justify-center rounded-full bg-primary text-sm font-medium text-primary-foreground"
                            >2</span
                        >
                        <div>
                            <h2 class="font-semibold">Try it here</h2>
                            <p class="text-sm text-muted-foreground">
                                These buttons send real MCP requests, as an
                                assistant would.
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <Input
                            id="mcp-question"
                            v-model="question"
                            aria-label="Question for the search"
                            maxlength="1000"
                            class="min-w-48 flex-1"
                        />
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
                            variant="secondary"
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
                            variant="secondary"
                            :disabled="!token || running"
                            @click="run('tools/list')"
                            >List tools</Button
                        >
                    </div>
                    <div
                        v-if="request"
                        class="grid min-h-0 flex-1 gap-3 lg:grid-cols-[2fr_3fr] lg:grid-rows-[minmax(0,1fr)]"
                    >
                        <div class="flex min-h-0 min-w-0 flex-col gap-1">
                            <p class="text-xs text-muted-foreground">
                                Request: what the assistant asks
                            </p>
                            <pre
                                class="min-h-0 flex-1 overflow-auto rounded-md bg-muted p-3 text-xs"
                                >{{ request }}</pre>
                        </div>
                        <div class="flex min-h-0 min-w-0 flex-col gap-1">
                            <p class="text-xs text-muted-foreground">
                                Response: what ResolveDesk answers
                            </p>
                            <pre
                                class="max-h-96 min-h-0 flex-1 overflow-auto rounded-md bg-muted p-3 text-xs break-words whitespace-pre-wrap lg:max-h-none"
                                data-test="mcp-response"
                                >{{ running ? 'Waiting…' : response }}</pre>
                        </div>
                    </div>
                    <p
                        v-else
                        class="flex flex-1 items-center justify-center rounded-md border border-dashed p-4 text-center text-sm text-muted-foreground"
                    >
                        {{
                            token
                                ? 'Click a button to see the request and the response.'
                                : 'Create a token first.'
                        }}
                    </p>
                </section>

                <section class="space-y-3 rounded-xl border bg-card p-4">
                    <div class="flex items-center gap-3">
                        <span
                            class="flex size-7 shrink-0 items-center justify-center rounded-full bg-primary text-sm font-medium text-primary-foreground"
                            >3</span
                        >
                        <div>
                            <h2 class="font-semibold">Connect Claude Code</h2>
                            <p class="text-sm text-muted-foreground">
                                Run this, then ask Claude: “Search my
                                ResolveDesk documents for the return rules.”
                            </p>
                        </div>
                    </div>
                    <pre
                        class="rounded-md bg-muted p-3 text-xs break-all whitespace-pre-wrap"
                        >{{ command }}</pre>
                </section>
            </div>
        </div>
    </div>
</template>
