<?php

namespace App\Actions\Tickets;

use App\Exceptions\TicketConflict;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ClaimTicket
{
    /**
     * Assign the ticket to the user, unless a colleague was faster.
     */
    public function handle(Ticket $ticket, User $user): void
    {
        DB::transaction(function () use ($ticket, $user) {
            $locked = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            if ($locked->assignee_id !== null && $locked->assignee_id !== $user->id) {
                throw new TicketConflict("{$locked->assignee?->name} is already working on this ticket.");
            }

            $locked->update(['assignee_id' => $user->id]);
        }, attempts: 3);
    }

    public function release(Ticket $ticket, User $user): void
    {
        Ticket::whereKey($ticket->id)->where('assignee_id', $user->id)->update(['assignee_id' => null]);
    }
}
