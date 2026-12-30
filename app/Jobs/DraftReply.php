<?php

namespace App\Jobs;

use App\Actions\Tickets\FinishAi;
use App\Ai\Agents\ReplyWriter;
use App\Enums\AiStatus;
use App\Models\TicketMessage;
use App\Services\Retriever;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Throwable;

#[DeleteWhenMissingModels]
class DraftReply implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 55;

    /** @var list<int> */
    public array $backoff = [10, 30];

    public function __construct(public TicketMessage $message) {}

    public function handle(Retriever $retriever, FinishAi $finish): void
    {
        $ticket = $this->message->ticket;

        if (! FinishAi::isWaitingFor($ticket, $this->message)) {
            return;
        }

        $passages = $retriever->retrieve($ticket->team, $this->message->body, $ticket->subject);

        if ($passages === []) {
            $finish->handle($this->message, AiStatus::NoAnswer);

            return;
        }

        $result = (new ReplyWriter)->prompt(
            ReplyWriter::promptFor($ticket, $passages),
            model: config('rag.chat_model'),
        );

        $citations = [];

        foreach ($passages as $passage) {
            if (in_array($passage['number'], (array) $result['used_passages'], false)) {
                $citations[$passage['id']] = ['similarity' => $passage['similarity']];
            }
        }

        $reply = trim((string) $result['reply']);

        // A reply that names no source cannot be checked by the agent, so it is not offered as a draft.
        $result['can_answer'] === true && $reply !== '' && $citations !== []
            ? $finish->handle($this->message, AiStatus::Drafted, $reply, $citations)
            : $finish->handle($this->message, AiStatus::NoAnswer);
    }

    public function failed(?Throwable $exception): void
    {
        app(FinishAi::class)->handle($this->message, AiStatus::Failed);
    }
}
