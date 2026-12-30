<?php

namespace App\Mcp\Tools;

use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Get one support ticket with its full conversation.')]
class GetTicket extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate(['ticket_id' => ['required', 'integer']]);

        /** @var User $user */
        $user = $request->user();
        $ticket = $user->team->tickets()->whereKey($data['ticket_id'])->first();

        if ($ticket === null) {
            return Response::error('Ticket not found.');
        }

        return Response::json([
            ...$ticket->only(['id', 'customer_name', 'subject', 'summary', 'status', 'priority', 'category', 'due_at']),
            'messages' => $ticket->messages()->oldest('id')->get(['id', 'from_customer', 'status', 'body', 'created_at']),
        ]);
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return ['ticket_id' => $schema->integer()->required()];
    }
}
