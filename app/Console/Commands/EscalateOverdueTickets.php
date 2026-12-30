<?php

namespace App\Console\Commands;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Notifications\TicketOverdue;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

#[Signature('tickets:escalate')]
#[Description('Alert the team about open tickets that are past their due time')]
class EscalateOverdueTickets extends Command
{
    public function handle(): int
    {
        Ticket::with(['assignee', 'team.users'])
            ->where('status', TicketStatus::Open)
            ->where('due_at', '<', now())
            ->whereNull('escalated_at')
            ->chunkById(100, function ($tickets) {
                foreach ($tickets as $ticket) {
                    // Marked in one statement with the condition repeated, so each ticket alerts the team only once.
                    $marked = Ticket::whereKey($ticket->id)
                        ->where('status', TicketStatus::Open)
                        ->whereNull('escalated_at')
                        ->update(['escalated_at' => now()]);

                    if ($marked === 1) {
                        Notification::send($ticket->assignee ?? $ticket->team->users, new TicketOverdue($ticket));
                    }
                }
            });

        return self::SUCCESS;
    }
}
