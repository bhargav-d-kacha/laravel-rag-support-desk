<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Retriever;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Find the passages of the company knowledge base that are closest in meaning to a question.')]
class SearchKnowledgeBase extends Tool
{
    public function handle(Request $request, Retriever $retriever): Response
    {
        $data = $request->validate(['question' => ['required', 'string', 'max:1000']]);

        /** @var User $user */
        $user = $request->user();

        return Response::json($retriever->retrieve($user->team, $data['question']));
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return ['question' => $schema->string()->max(1000)->required()];
    }
}
