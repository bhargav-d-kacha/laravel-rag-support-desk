<?php

namespace App\Console\Commands;

use App\Actions\Tickets\FinishAi;
use App\Enums\AiStatus;
use App\Enums\MessageStatus;
use App\Models\Ticket;
use App\Models\TicketMessage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tickets:recover-stuck')]
#[Description('Release tickets and replies whose background job was lost')]
class RecoverStuckWork extends Command
{
    public function handle(FinishAi $finish): int
    {
        $limit = now()->subMinutes(config('resolvedesk.stuck_after_minutes'));

        Ticket::where('ai_status', AiStatus::Pending)->where('ai_requested_at', '<', $limit)
            ->chunkById(100, function ($tickets) use ($finish) {
                foreach ($tickets as $ticket) {
                    $question = $ticket->messages()->where('from_customer', true)->latest('id')->first();

                    if ($question !== null) {
                        $finish->handle($question, AiStatus::Failed);
                    }
                }
            });

        TicketMessage::whereIn('status', [MessageStatus::Queued, MessageStatus::Sending])
            ->where('updated_at', '<', $limit)
            ->update(['status' => MessageStatus::Failed]);

        return self::SUCCESS;
    }
}
