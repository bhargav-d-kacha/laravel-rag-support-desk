<?php

namespace App\Mcp\Tools;

use App\Enums\AiStatus;
use App\Enums\MessageStatus;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Save a reply draft on an open ticket, replacing the current draft. A support agent must approve it before it is sent.')]
class SaveDraft extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'ticket_id' => ['required', 'integer'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        /** @var User $user */
        $user = $request->user();

        return DB::transaction(function () use ($user, $data) {
            $ticket = Ticket::where('team_id', $user->team_id)->whereKey($data['ticket_id'])->lockForUpdate()->first();

            if ($ticket === null || $ticket->status !== TicketStatus::Open) {
                return Response::error('There is no open ticket with this id.');
            }

            if ($ticket->ai_status === AiStatus::Pending) {
                return Response::error('A draft is already being written for this ticket. Try again in a minute.');
            }

            // Citations belong to the replaced text, so the old draft is removed with them.
            $ticket->messages()->where('status', MessageStatus::Draft)->delete();
            $ticket->messages()->create([
                'from_customer' => false,
                'drafted_by_ai' => true,
                'status' => MessageStatus::Draft,
                'body' => $data['body'],
            ]);
            $ticket->update(['ai_status' => AiStatus::Drafted]);

            return Response::text('Draft saved. It is waiting for approval.');
        }, attempts: 3);
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'ticket_id' => $schema->integer()->required(),
            'body' => $schema->string()->max(5000)->required(),
        ];
    }
}
