<?php

use App\Enums\AiStatus;
use App\Enums\MessageStatus;
use App\Enums\TicketStatus;
use App\Jobs\TriageTicket;
use App\Models\IdempotencyKey;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Queue::fake();
    $this->user = User::factory()->create();
    $this->payload = ['customer_name' => 'Ada', 'customer_email' => 'ada@example.com', 'subject' => 'Help', 'body' => 'It is broken.'];
    Sanctum::actingAs($this->user, ['tickets']);
});

function send(array $payload, ?string $key = 'key-1')
{
    return test()->postJson(route('api.tickets.store'), $payload, array_filter(['Idempotency-Key' => $key]));
}

test('a ticket is created, uses one credit and is queued for triage', function () {
    send($this->payload)->assertCreated()->assertJsonPath('data.status', 'open');

    $ticket = $this->user->team->tickets()->sole();

    expect($ticket->ai_status)->toBe(AiStatus::Pending)
        ->and($ticket->messages()->sole()->body)->toBe('It is broken.')
        ->and($this->user->team->fresh()->ai_credits)->toBe(9);

    Queue::assertPushed(TriageTicket::class, 1);
});

test('repeating a request returns the first ticket and does nothing else', function () {
    $first = send($this->payload)->json('data.id');

    send($this->payload)->assertCreated()->assertJsonPath('data.id', $first);

    expect(Ticket::count())->toBe(1)->and($this->user->team->fresh()->ai_credits)->toBe(9);
    Queue::assertPushed(TriageTicket::class, 1);
});

test('a key cannot be reused for a different request', function () {
    send($this->payload);

    send([...$this->payload, 'body' => 'Something else'])->assertConflict();

    expect(Ticket::count())->toBe(1);
});

test('two teams can use the same key', function () {
    send($this->payload);
    Sanctum::actingAs(User::factory()->create(), ['tickets']);
    send($this->payload)->assertCreated();

    expect(Ticket::count())->toBe(2);
});

test('a key is required', function () {
    send($this->payload, null)->assertBadRequest();
});

test('without credits the ticket is still created but not sent to the model', function () {
    $this->user->team->update(['ai_credits' => 0]);

    send($this->payload)->assertCreated();

    expect(Ticket::sole()->ai_status)->toBe(AiStatus::NoCredits)
        ->and($this->user->team->fresh()->ai_credits)->toBe(0);
    Queue::assertNothingPushed();
});

test('a follow-up reopens the ticket and removes the outdated draft', function () {
    $ticket = Ticket::factory()->for($this->user->team)->create(['status' => TicketStatus::Answered]);
    $ticket->messages()->create(['from_customer' => false, 'status' => MessageStatus::Draft, 'body' => 'Old draft']);

    $this->postJson(route('api.tickets.reply', $ticket), ['body' => 'Still broken'], ['Idempotency-Key' => 'r1'])->assertCreated();

    expect($ticket->fresh()->status)->toBe(TicketStatus::Open)
        ->and($ticket->messages()->pluck('body')->all())->toBe(['Still broken']);
});

test('the api needs a token with the right ability and the right team', function () {
    $other = Ticket::factory()->create();
    $this->postJson(route('api.tickets.reply', $other), ['body' => 'Hi'], ['Idempotency-Key' => 'r1'])->assertNotFound();

    Sanctum::actingAs($this->user, ['mcp']);
    send($this->payload)->assertForbidden();
});

test('the api refuses guests', function () {
    app('auth')->forgetGuards();

    send($this->payload)->assertUnauthorized();
});

test('old idempotency keys are pruned', function () {
    send($this->payload);
    $this->travel(8)->days();

    $this->artisan('model:prune', ['--model' => [IdempotencyKey::class]]);

    expect(IdempotencyKey::count())->toBe(0);
});
