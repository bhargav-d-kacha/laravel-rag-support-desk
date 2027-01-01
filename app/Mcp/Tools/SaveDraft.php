<?php

namespace App\Mcp\Tools;

use App\Enums\TicketStatus;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Save a reply draft on an open ticket, replacing the current draft. A person must approve it.')]
class SaveDraft extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'ticket_id' => ['required', 'integer'],
            'reply' => ['required', 'string', 'max:5000'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $ticket = $user->team->tickets()->whereKey($data['ticket_id'])->first();

        if ($ticket === null || $ticket->status === TicketStatus::Answered) {
            return Response::error('There is no open ticket with this id.');
        }

        if ($ticket->status === TicketStatus::Working) {
            return Response::error('A draft is already being written for this ticket. Try again in a minute.');
        }

        // The sources belong to the replaced text, so they are removed with it.
        $ticket->update(['status' => TicketStatus::Drafted, 'reply' => $data['reply'], 'sources' => []]);

        return Response::text('Draft saved. It is waiting for approval.');
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'ticket_id' => $schema->integer()->required(),
            'reply' => $schema->string()->max(5000)->required(),
        ];
    }
}
