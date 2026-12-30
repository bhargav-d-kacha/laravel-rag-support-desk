<?php

namespace App\Jobs;

use App\Actions\Tickets\FinishAi;
use App\Actions\Tickets\ReceiveMessage;
use App\Ai\Agents\TicketClassifier;
use App\Enums\AiStatus;
use App\Enums\Category;
use App\Enums\Priority;
use App\Models\TicketMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Support\Str;
use Throwable;

#[DeleteWhenMissingModels]
class TriageTicket implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 50;

    /** @var list<int> */
    public array $backoff = [10, 30];

    public function __construct(public TicketMessage $message) {}

    public function handle(): void
    {
        $ticket = $this->message->ticket;

        if (! FinishAi::isWaitingFor($ticket, $this->message)) {
            return;
        }

        $result = (new TicketClassifier)->prompt(
            "<ticket>\nSubject: {$ticket->subject}\n\n{$this->message->body}\n</ticket>",
            model: config('rag.chat_model'),
        );

        $priority = Priority::tryFrom((string) $result['priority']) ?? Priority::Normal;

        $ticket->update([
            'priority' => $priority,
            'category' => Category::tryFrom((string) $result['category']) ?? Category::Other,
            'summary' => Str::limit((string) $result['summary'], 490),
            'due_at' => ReceiveMessage::dueAt($priority),
        ]);

        DraftReply::dispatch($this->message)
            ->onQueue(in_array($priority, [Priority::Urgent, Priority::High], true) ? 'high' : 'default');
    }

    public function failed(?Throwable $exception): void
    {
        app(FinishAi::class)->handle($this->message, AiStatus::Failed);
    }
}
