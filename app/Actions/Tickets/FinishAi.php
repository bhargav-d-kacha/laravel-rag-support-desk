<?php

namespace App\Actions\Tickets;

use App\Enums\AiStatus;
use App\Enums\MessageStatus;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\TicketMessage;
use Illuminate\Support\Facades\DB;

class FinishAi
{
    /**
     * Save the outcome of an AI answer once.
     *
     * Retried or outdated jobs change nothing: the ticket must still be waiting for an answer to this message.
     *
     * @param  array<int, array{similarity: float}>  $citations  Keyed by passage id.
     */
    public function handle(TicketMessage $question, AiStatus $outcome, ?string $draft = null, array $citations = []): bool
    {
        return DB::transaction(function () use ($question, $outcome, $draft, $citations) {
            $ticket = Ticket::whereKey($question->ticket_id)->lockForUpdate()->first();

            if ($ticket === null || ! self::isWaitingFor($ticket, $question)) {
                return false;
            }

            $ticket->update(['ai_status' => $outcome]);

            if ($draft !== null) {
                $ticket->messages()->create([
                    'from_customer' => false,
                    'drafted_by_ai' => true,
                    'status' => MessageStatus::Draft,
                    'body' => $draft,
                ])->citations()->attach($citations);
            }

            if ($outcome === AiStatus::Failed) {
                Team::whereKey($ticket->team_id)->increment('ai_credits');
            }

            return true;
        }, attempts: 3);
    }

    public static function isWaitingFor(Ticket $ticket, TicketMessage $question): bool
    {
        return $ticket->ai_status === AiStatus::Pending
            && (int) $ticket->messages()->where('from_customer', true)->max('id') === $question->id;
    }
}
