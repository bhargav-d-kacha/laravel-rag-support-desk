import type { Source } from '@/types';

type AnswerEvent =
    | { type: 'sources'; sources: Source[] }
    | { type: 'delta'; text: string }
    | { type: 'done' }
    | { type: 'error'; message: string };

type Handlers = {
    onSources: (sources: Source[]) => void;
    onDelta: (text: string) => void;
};

function xsrfToken(): string {
    const cookie = document.cookie
        .split('; ')
        .find((part) => part.startsWith('XSRF-TOKEN='));

    return decodeURIComponent(cookie?.slice('XSRF-TOKEN='.length) ?? '');
}

function failureMessage(status: number): string {
    switch (status) {
        case 409:
            return 'This document is still being processed.';
        case 419:
        case 401:
            return 'Your session has expired. Reload the page and try again.';
        case 422:
            return 'Questions can be up to 1,000 characters long.';
        case 429:
            return 'You have reached the question limit. Please try again later.';
        default:
            return 'Something went wrong. Please try again.';
    }
}

/**
 * Ask a question and report the answer as it streams in. Throws an Error with a readable message on failure.
 */
export async function askQuestion(
    url: string,
    question: string,
    handlers: Handlers,
): Promise<void> {
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': xsrfToken(),
        },
        body: JSON.stringify({ question }),
    });

    if (!response.ok || !response.body) {
        throw new Error(failureMessage(response.status));
    }

    const reader = response.body.getReader();
    const decoder = new TextDecoder();
    let buffer = '';

    while (true) {
        const { done, value } = await reader.read();

        if (done) {
            throw new Error('The connection was lost. Please try again.');
        }

        buffer += decoder.decode(value, { stream: true });

        const messages = buffer.split('\n\n');
        buffer = messages.pop() ?? '';

        for (const message of messages) {
            const event = JSON.parse(
                message.slice('data: '.length),
            ) as AnswerEvent;

            switch (event.type) {
                case 'sources':
                    handlers.onSources(event.sources);
                    break;
                case 'delta':
                    handlers.onDelta(event.text);
                    break;
                case 'error':
                    throw new Error(event.message);
                case 'done':
                    return;
            }
        }
    }
}
