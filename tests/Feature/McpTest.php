<?php

use App\Enums\MessageStatus;
use App\Enums\TicketStatus;
use App\Mcp\Servers\ResolveDeskServer;
use App\Mcp\Tools\GetTicket;
use App\Mcp\Tools\ListTickets;
use App\Mcp\Tools\SaveDraft;
use App\Mcp\Tools\SearchKnowledgeBase;
use App\Models\Document;
use App\Models\Ticket;
use App\Models\User;
use Laravel\Ai\Embeddings;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->ticket = Ticket::factory()->for($this->user->team)->create(['subject' => 'Broken lamp']);
    $this->foreign = Ticket::factory()->create(['subject' => 'Foreign subject']);
});

test('tickets can be listed and read, but only those of the team', function () {
    $server = fn () => ResolveDeskServer::actingAs($this->user);

    $server()->tool(ListTickets::class)->assertOk()->assertSee('Broken lamp')->assertDontSee('Foreign subject');
    $server()->tool(GetTicket::class, ['ticket_id' => $this->ticket->id])->assertOk()->assertSee('Broken lamp');
    $server()->tool(GetTicket::class, ['ticket_id' => $this->foreign->id])->assertHasErrors();
    $server()->tool(SaveDraft::class, ['ticket_id' => $this->foreign->id, 'body' => 'x'])->assertHasErrors();
});

test('the knowledge base can be searched', function () {
    Document::factory()->for($this->user->team)->create()
        ->chunks()->create(['position' => 0, 'page' => 1, 'content' => 'Lamps have a warranty.', 'embedding' => axis(1)]);
    Embeddings::fake([[axis(1)]]);

    ResolveDeskServer::actingAs($this->user)->tool(SearchKnowledgeBase::class, ['question' => 'Warranty?'])
        ->assertOk()->assertSee('Lamps have a warranty.');
});

test('a draft is replaced and never sent', function () {
    foreach (['First', 'Second'] as $body) {
        ResolveDeskServer::actingAs($this->user)->tool(SaveDraft::class, ['ticket_id' => $this->ticket->id, 'body' => $body])->assertOk();
    }

    $draft = $this->ticket->messages()->sole();

    expect($draft->body)->toBe('Second')
        ->and($draft->status)->toBe(MessageStatus::Draft)
        ->and($this->ticket->fresh()->status)->toBe(TicketStatus::Open);
});

test('the endpoint needs an mcp token', function () {
    $call = fn (?string $token) => $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'], array_filter([
        'Authorization' => $token ? "Bearer {$token}" : null,
    ]));

    $call(null)->assertUnauthorized();
    $call($this->user->createToken('api', ['tickets'])->plainTextToken)->assertForbidden();
    app('auth')->forgetGuards();
    $call($this->user->createToken('mcp', ['mcp'])->plainTextToken)->assertOk()->assertSee('search-knowledge-base');
});
