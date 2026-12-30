<?php

namespace App\Actions\Tickets;

use App\Enums\MessageStatus;
use App\Enums\TicketStatus;
use App\Exceptions\TicketConflict;
use App\Jobs\DeliverReply;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SendReply
{
    /**
     * Approve a reply and queue it for delivery.
     *
     * Sending moves the ticket out of "open" while its row is locked, so a double click finds it answered and is refused.
     *
     * @param  int  $lastMessageId  The newest customer message the agent has read.
     */
    public function handle(Ticket $ticket, User $user, string $body, int $lastMessageId): void
    {
        DB::transaction(function () use ($ticket, $user, $body, $lastMessageId) {
            $ticket = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            if ($ticket->assignee_id !== $user->id) {
                throw new TicketConflict('Claim this ticket before you reply.');
            }

            if ($ticket->status !== TicketStatus::Open) {
                throw new TicketConflict('This ticket has already been answered.');
            }

            if ((int) $ticket->messages()->where('from_customer', true)->max('id') !== $lastMessageId) {
                throw new TicketConflict('The customer has written again. Read the new message before you reply.');
            }

            $message = $ticket->messages()->where('status', MessageStatus::Draft)->first()
                ?? $ticket->messages()->make(['from_customer' => false]);

            $message->fill(['user_id' => $user->id, 'body' => $body, 'status' => MessageStatus::Queued])->save();

            $ticket->update(['status' => TicketStatus::Answered, 'answered_at' => now()]);

            DeliverReply::dispatch($message)->afterCommit();
        }, attempts: 3);
    }
}
