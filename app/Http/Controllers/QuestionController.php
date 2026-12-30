<?php

namespace App\Http\Controllers;

use App\Ai\Agents\DocumentAssistant;
use App\Models\Document;
use App\Models\Question;
use App\Services\Retriever;
use Generator;
use Illuminate\Http\Request;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Streaming\Events\TextDelta;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class QuestionController extends Controller
{
    public const NOT_FOUND = 'I could not find anything about that in this document.';

    /**
     * Stream the answer as server-sent events: "sources" once, "delta" for each piece of text, then "done" or "error".
     */
    public function store(Request $request, Document $document, Retriever $retriever): StreamedResponse
    {
        $question = $request->validate(['question' => ['required', 'string', 'max:1000']])['question'];

        abort_unless($document->status === Document::READY, 409, 'This document is not ready yet.');

        return response()->stream(fn () => yield from $this->answer($document, $question, $retriever), headers: [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-transform',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /** @return Generator<int, string> */
    protected function answer(Document $document, string $question, Retriever $retriever): Generator
    {
        try {
            $history = $document->questions()->latest('id')->limit(config('rag.history'))->get()->reverse()->values();

            $sources = $retriever->retrieve($document, $question, $history->last()?->question);

            yield $this->event('sources', ['sources' => $sources]);

            $answer = '';

            if ($sources === []) {
                $answer = self::NOT_FOUND;

                yield $this->event('delta', ['text' => $answer]);
            } else {
                $messages = array_values($history->flatMap(fn (Question $past) => [
                    new Message('user', $past->question),
                    new Message('assistant', $past->answer),
                ])->all());

                $stream = (new DocumentAssistant($messages))->stream(
                    DocumentAssistant::promptFor($question, $sources),
                    model: config('rag.chat_model'),
                );

                foreach ($stream as $event) {
                    if ($event instanceof TextDelta) {
                        $answer .= $event->delta;

                        yield $this->event('delta', ['text' => $event->delta]);
                    }
                }
            }

            if (trim($answer) === '') {
                yield $this->event('error', ['message' => 'The model returned no answer. Please try again.']);

                return;
            }

            $document->questions()->create(compact('question', 'answer', 'sources'));

            yield $this->event('done', []);
        } catch (Throwable $e) {
            report($e);

            yield $this->event('error', ['message' => 'The AI service is unavailable right now. Please try again in a minute.']);
        }
    }

    /** @param  array<string, mixed>  $data */
    protected function event(string $type, array $data): string
    {
        return 'data: '.json_encode(['type' => $type, ...$data], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)."\n\n";
    }
}
