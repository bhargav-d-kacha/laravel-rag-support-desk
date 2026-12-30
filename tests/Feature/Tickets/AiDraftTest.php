<?php

use App\Actions\Tickets\ReceiveMessage;
use App\Ai\Agents\ReplyWriter;
use App\Ai\Agents\TicketClassifier;
use App\Enums\AiStatus;
use App\Enums\MessageStatus;
use App\Enums\Priority;
use App\Jobs\DraftReply;
use App\Jobs\TriageTicket;
use App\Models\Document;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\TicketMessage;
use Illuminate\Support\Facades\Queue;
use Laravel\Ai\Embeddings;

beforeEach(function () {
    $this->team = Team::factory()->create();
    $document = Document::factory()->for($this->team)->create();
    $this->chunk = $document->chunks()->create(['position' => 0, 'page' => 3, 'content' => 'Delivery takes 5 days.', 'embedding' => axis(1)]);

    TicketClassifier::fake([['category' => 'shipping', 'priority' => 'high', 'summary' => 'Asks about delivery.']]);
    Embeddings::fake(fn () => [axis(1), axis(1)]);
});

function openTicket(): Ticket
{
    return app(ReceiveMessage::class)->open(test()->team, [
        'customer_name' => 'Ada', 'customer_email' => 'ada@example.com', 'subject' => 'Delivery', 'body' => 'When does it arrive?',
    ])->refresh();
}

test('a ticket is sorted and gets a draft with its source', function () {
    ReplyWriter::fake([['can_answer' => true, 'reply' => 'Hello Ada, it takes 5 days.', 'used_passages' => [1]]]);

    $ticket = openTicket();
    $draft = $ticket->messages()->where('status', MessageStatus::Draft)->sole();

    expect($ticket->priority)->toBe(Priority::High)
        ->and($ticket->ai_status)->toBe(AiStatus::Drafted)
        ->and($ticket->due_at->isBefore(now()->addHours(5)))->toBeTrue()
        ->and($draft->drafted_by_ai)->toBeTrue()
        ->and($draft->citations->modelKeys())->toBe([$this->chunk->id]);
});

test('no draft is offered without an answer or without a real source', function (array $result) {
    ReplyWriter::fake([$result]);

    $ticket = openTicket();

    expect($ticket->ai_status)->toBe(AiStatus::NoAnswer)->and($ticket->messages()->count())->toBe(1);
})->with([
    'cannot answer' => [['can_answer' => false, 'reply' => '', 'used_passages' => []]],
    'no source' => [['can_answer' => true, 'reply' => 'Trust me.', 'used_passages' => []]],
    'made-up source' => [['can_answer' => true, 'reply' => 'Trust me.', 'used_passages' => [99]]],
]);

test('knowledge of other teams is never used', function () {
    $this->chunk->update(['embedding' => axis(9)]);
    Document::factory()->create()->chunks()->create(['position' => 0, 'page' => 1, 'content' => 'Secret', 'embedding' => axis(1)]);
    ReplyWriter::fake()->preventStrayPrompts();

    expect(openTicket()->ai_status)->toBe(AiStatus::NoAnswer);
    ReplyWriter::assertNeverPrompted();
});

test('urgent work goes to the high priority queue', function () {
    Queue::fake([DraftReply::class]);

    openTicket();

    Queue::assertPushedOn('high', DraftReply::class);
});

test('running a job twice saves one draft', function () {
    ReplyWriter::fake(fn () => ['can_answer' => true, 'reply' => 'It takes 5 days.', 'used_passages' => [1]]);

    $ticket = openTicket();
    DraftReply::dispatchSync($ticket->messages()->where('from_customer', true)->sole());

    expect($ticket->messages()->where('status', MessageStatus::Draft)->count())->toBe(1);
});

test('a job for an outdated message does nothing', function () {
    Queue::fake();
    $ticket = openTicket();
    $outdated = $ticket->messages()->sole();
    app(ReceiveMessage::class)->reply($ticket, 'One more thing');

    Queue::assertPushed(TriageTicket::class, 2);
    app()->call([new TriageTicket($outdated), 'handle']);

    TicketClassifier::assertNeverPrompted();
    expect($this->team->fresh()->ai_credits)->toBe(9);
});

test('a failed job returns the credit exactly once', function () {
    Queue::fake();
    $message = openTicket()->messages()->sole();
    expect($this->team->fresh()->ai_credits)->toBe(9);

    (new TriageTicket($message))->failed(null);
    (new DraftReply(TicketMessage::find($message->id)))->failed(null);

    expect($this->team->fresh()->ai_credits)->toBe(10)
        ->and($message->ticket->fresh()->ai_status)->toBe(AiStatus::Failed);
});
