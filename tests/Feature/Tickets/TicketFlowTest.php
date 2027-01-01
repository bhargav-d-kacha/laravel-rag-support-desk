<?php

use App\Actions\StartDemo;
use App\Ai\Agents\SupportAgent;
use App\Enums\Priority;
use App\Enums\TicketStatus;
use App\Jobs\AnswerTicket;
use App\Models\Document;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Laravel\Ai\Embeddings;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    Document::factory()->for($this->user->team)->create(['name' => 'help.md'])
        ->chunks()->create(['position' => 0, 'page' => 3, 'content' => 'Delivery takes 5 days.', 'embedding' => axis(1)]);
    Embeddings::fake(fn () => [axis(1)]);
});

/** @param array<string, mixed> $changes */
function aiResult(array $changes = []): array
{
    return [
        'category' => 'shipping', 'priority' => 'high', 'summary' => 'Asks about delivery.',
        'can_answer' => true, 'reply' => 'Hello Ada, it takes 5 days.', 'used_passages' => ['A'], ...$changes,
    ];
}

function askQuestion(): Ticket
{
    test()->post(route('tickets.store'), ['customer_name' => 'Ada', 'question' => 'When does it arrive?'])->assertRedirect();

    return Ticket::latest('id')->firstOrFail();
}

test('a question is sorted and gets a draft with its source', function () {
    SupportAgent::fake([aiResult()]);

    $ticket = askQuestion();

    expect($ticket->status)->toBe(TicketStatus::Drafted)
        ->and($ticket->priority)->toBe(Priority::High)
        ->and($ticket->reply)->toBe('Hello Ada, it takes 5 days.')
        ->and($ticket->sources)->toHaveCount(1)
        ->and($ticket->sources[0])->toMatchArray(['document' => 'help.md', 'page' => 3, 'used' => true]);

    SupportAgent::assertPrompted(fn ($prompt) => $prompt->contains('Delivery takes 5 days.') && $prompt->contains('When does it arrive?'));
});

test('passages are labelled so that section numbers in a document are not mistaken for them', function () {
    $this->user->team->chunks()->first()->update(['content' => '4. Delivery takes 5 days.']);
    SupportAgent::fake([aiResult()]);

    askQuestion();

    SupportAgent::assertPrompted(fn ($prompt) => $prompt->contains("<passage id=\"A\">\n4. Delivery takes 5 days.\n</passage>"));
});

test('no draft is offered without an answer or without a real source', function (array $changes) {
    SupportAgent::fake([aiResult($changes)]);

    $ticket = askQuestion();

    expect($ticket->status)->toBe(TicketStatus::NoAnswer)->and($ticket->reply)->toBeNull();
})->with([
    'cannot answer' => [['can_answer' => false, 'reply' => '', 'used_passages' => []]],
    'no source' => [['used_passages' => []]],
    'made-up source' => [['used_passages' => ['Z']]],
]);

test('the model is not asked when only another team has a matching passage', function () {
    Embeddings::fake(fn () => [axis(5)]);
    Document::factory()->create()->chunks()->create(['position' => 0, 'page' => 1, 'content' => 'Secret', 'embedding' => axis(5)]);
    SupportAgent::fake()->preventStrayPrompts();

    expect(askQuestion()->status)->toBe(TicketStatus::NoAnswer);
    SupportAgent::assertNeverPrompted();
});

test('an AI failure is shown on the ticket, which can then be retried', function () {
    Embeddings::fake(fn () => throw new RuntimeException('AI is down'));
    $ticket = askQuestion();
    expect($ticket->status)->toBe(TicketStatus::Failed);

    Embeddings::fake(fn () => [axis(1)]);
    SupportAgent::fake([aiResult()]);
    $this->post(route('tickets.retry', $ticket))->assertRedirect();

    expect($ticket->fresh()->status)->toBe(TicketStatus::Drafted);
});

test('a ticket is not retried while it is answered or still being worked on', function (TicketStatus $status) {
    Queue::fake();
    $ticket = Ticket::factory()->for($this->user->team)->create(['status' => $status]);

    $this->post(route('tickets.retry', $ticket));

    Queue::assertNotPushed(AnswerTicket::class);
    expect($ticket->fresh()->status)->toBe($status);
})->with([TicketStatus::Answered, TicketStatus::Working]);

test('work that was lost can be retried', function () {
    Queue::fake();
    $ticket = Ticket::factory()->for($this->user->team)->create(['status' => TicketStatus::Working]);
    $this->travel(6)->minutes();

    $this->post(route('tickets.retry', $ticket));

    Queue::assertPushed(AnswerTicket::class, 1);
});

test('a person approves the edited reply once', function () {
    $ticket = Ticket::factory()->for($this->user->team)->create(['status' => TicketStatus::Drafted, 'reply' => 'Draft']);

    $this->post(route('tickets.approve', $ticket), ['reply' => 'Final'])->assertRedirect();
    $this->post(route('tickets.approve', $ticket), ['reply' => 'Too late'])->assertRedirect();

    expect($ticket->fresh())->status->toBe(TicketStatus::Answered)->reply->toBe('Final')->answered_at->not->toBeNull();
});

test('a late AI result does not overwrite an approved reply', function () {
    $ticket = Ticket::factory()->for($this->user->team)->create(['status' => TicketStatus::Working]);
    SupportAgent::fake(function () use ($ticket) {
        Ticket::whereKey($ticket->id)->update(['status' => TicketStatus::Answered, 'reply' => 'Final']);

        return aiResult();
    });

    AnswerTicket::dispatchSync($ticket);

    expect($ticket->fresh()->reply)->toBe('Final');
});

test('tickets of other teams are hidden', function () {
    $mine = Ticket::factory()->for($this->user->team)->create();
    $theirs = Ticket::factory()->create();

    $this->get(route('dashboard'))->assertInertia(fn ($page) => $page->has('tickets', 1)->where('tickets.0.id', $mine->id));
    $this->get(route('tickets.show', $mine))->assertOk();
    $this->get(route('tickets.show', $theirs))->assertNotFound();
    $this->post(route('tickets.approve', $theirs), ['reply' => 'x'])->assertNotFound();
    $this->post(route('tickets.retry', $theirs))->assertNotFound();
});

it('offers the example questions only while the sample document is ready', function () {
    $user = User::factory()->create();
    $sample = Document::factory()->for($user->team)->create(['name' => StartDemo::SAMPLE, 'status' => Document::READY]);
    Document::factory()->for($user->team)->create(['name' => 'own.pdf', 'status' => Document::READY]);
    Document::factory()->for($user->team)->create(['name' => 'busy.pdf', 'status' => Document::PROCESSING]);

    $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn ($page) => $page
        ->where('documents', ['own.pdf', StartDemo::SAMPLE])->where('hasSample', true));

    $sample->delete();

    $this->get(route('dashboard'))->assertInertia(fn ($page) => $page
        ->where('documents', ['own.pdf'])->where('hasSample', false));
});
