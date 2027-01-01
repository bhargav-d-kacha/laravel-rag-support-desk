<?php

namespace App\Mcp\Tools;

use App\Enums\TicketStatus;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List the 25 newest support tickets, optionally only those with one status.')]
class ListTickets extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate(['status' => ['nullable', Rule::enum(TicketStatus::class)]]);

        /** @var User $user */
        $user = $request->user();

        return Response::json($user->team->tickets()
            ->when($data['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->latest('id')
            ->limit(25)
            ->get(['id', 'customer_name', 'question', 'summary', 'status', 'priority', 'category']));
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return ['status' => $schema->string()->enum(TicketStatus::class)];
    }
}
