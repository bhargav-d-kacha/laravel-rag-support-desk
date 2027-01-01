<?php

namespace App\Jobs;

use App\Ai\Agents\SupportAgent;
use App\Enums\Category;
use App\Enums\Priority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Services\Retriever;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Support\Str;
use Throwable;

/**
 * The whole AI flow in one place: search the documents, ask the model, save a draft for a person to approve.
 */
#[DeleteWhenMissingModels]
class AnswerTicket implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 55;

    /** @var list<int> */
    public array $backoff = [10, 30];

    public function __construct(public Ticket $ticket) {}

    public function handle(Retriever $retriever): void
    {
        if ($this->ticket->status !== TicketStatus::Working) {
            return;
        }

        // Retrieval: find the passages closest in meaning to the question.
        $passages = $retriever->retrieve($this->ticket->team, $this->ticket->question);

        if ($passages === []) {
            $this->finish(['status' => TicketStatus::NoAnswer, 'sources' => []]);

            return;
        }

        // Generation: the model sees only those passages and the question.
        $result = (new SupportAgent($passages))->prompt(
            SupportAgent::promptFor($this->ticket, $passages),
            model: config('rag.chat_model'),
        );

        $sources = array_map(fn (array $passage) => [
            ...$passage,
            'used' => in_array(SupportAgent::idOf($passage), (array) $result['used_passages'], true),
        ], $passages);

        $reply = trim((string) $result['reply']);

        // A reply that names no real source cannot be checked by a person, so it is not offered as a draft.
        $hasDraft = $result['can_answer'] === true && $reply !== '' && in_array(true, array_column($sources, 'used'), true);

        $this->finish([
            'status' => $hasDraft ? TicketStatus::Drafted : TicketStatus::NoAnswer,
            'reply' => $hasDraft ? $reply : null,
            'sources' => $sources,
            'category' => Category::tryFrom((string) $result['category']) ?? Category::Other,
            'priority' => Priority::tryFrom((string) $result['priority']) ?? Priority::Normal,
            'summary' => Str::limit((string) $result['summary'], 490),
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        $this->finish(['status' => TicketStatus::Failed]);
    }

    /**
     * Save the result, unless the ticket was finished in the meantime.
     *
     * @param  array<string, mixed>  $result
     */
    protected function finish(array $result): void
    {
        $ticket = Ticket::whereKey($this->ticket->id)->where('status', TicketStatus::Working)->first();

        $ticket?->update($result);
    }
}
