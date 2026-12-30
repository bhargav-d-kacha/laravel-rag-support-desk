<?php

namespace App\Mcp\Tools;

use App\Enums\TicketStatus;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List up to 25 support tickets, the ones due first at the top.')]
class ListTickets extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate(['status' => ['nullable', Rule::enum(TicketStatus::class)]]);

        /** @var User $user */
        $user = $request->user();

        return Response::json($user->team->tickets()
            ->where('status', $data['status'] ?? TicketStatus::Open->value)
            ->orderBy('due_at')
            ->limit(25)
            ->get(['id', 'subject', 'summary', 'status', 'priority', 'category', 'due_at']));
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return ['status' => $schema->string()->enum(TicketStatus::class)->description('Defaults to open.')];
    }
}
