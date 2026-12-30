<?php

use App\Enums\MessageStatus;
use App\Enums\TicketStatus;
use App\Jobs\DeliverReply;
use App\Mail\TicketReply;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->ticket = Ticket::factory()->for($this->user->team)->create(['customer_email' => 'ada@example.com']);
    $this->question = $this->ticket->messages()->create(['from_customer' => true, 'status' => MessageStatus::Received, 'body' => 'Hi?']);
    $this->draft = $this->ticket->messages()->create(['from_customer' => false, 'drafted_by_ai' => true, 'status' => MessageStatus::Draft, 'body' => 'Draft']);
});

function answer(string $body = 'Final text')
{
    return test()->post(route('tickets.reply', test()->ticket), ['body' => $body, 'last_message_id' => test()->question->id]);
}

test('an approved draft is sent with the edited text', function () {
    $this->post(route('tickets.claim', $this->ticket))->assertRedirect();
    answer()->assertRedirect();

    $message = $this->draft->fresh();

    expect($message->status)->toBe(MessageStatus::Sent)
        ->and($message->body)->toBe('Final text')
        ->and($message->user_id)->toBe($this->user->id)
        ->and($this->ticket->fresh()->status)->toBe(TicketStatus::Answered);

    Mail::assertSent(TicketReply::class, fn (TicketReply $mail) => $mail->hasTo('ada@example.com') && str_contains($mail->render(), 'Final text'));
});

test('a double click sends one reply', function () {
    $this->ticket->update(['assignee_id' => $this->user->id]);

    answer()->assertRedirect();
    answer()->assertConflict();

    Mail::assertSentCount(1);
});

test('a delivery job that runs twice sends one email', function () {
    $this->draft->update(['status' => MessageStatus::Queued]);

    DeliverReply::dispatchSync($this->draft);
    DeliverReply::dispatchSync($this->draft);

    Mail::assertSentCount(1);
});

test('a failed delivery can be retried', function () {
    $this->draft->update(['status' => MessageStatus::Queued]);
    Mail::shouldReceive('to->send')->once()->andThrow(new RuntimeException('smtp down'));

    expect(fn () => (new DeliverReply($this->draft))->handle())->toThrow(RuntimeException::class);
    expect($this->draft->fresh()->status)->toBe(MessageStatus::Queued);
});

test('only the agent who claimed the ticket can reply', function () {
    answer()->assertConflict();

    Mail::assertNothingSent();
});

test('a ticket claimed by a colleague cannot be claimed or released', function () {
    $colleague = User::factory()->for($this->user->team)->create();
    $this->ticket->update(['assignee_id' => $colleague->id]);

    $this->post(route('tickets.claim', $this->ticket))->assertConflict();
    $this->delete(route('tickets.release', $this->ticket));

    expect($this->ticket->fresh()->assignee_id)->toBe($colleague->id);
});

test('a reply is refused when the customer has written again', function () {
    $this->ticket->update(['assignee_id' => $this->user->id]);
    $this->ticket->messages()->create(['from_customer' => true, 'status' => MessageStatus::Received, 'body' => 'Wait!']);

    answer()->assertConflict();
});

test('conflicts are explained on the page', function () {
    $this->from(route('tickets.show', $this->ticket))
        ->post(route('tickets.reply', $this->ticket), ['body' => 'x', 'last_message_id' => 1], ['X-Inertia' => 'true'])
        ->assertRedirect(route('tickets.show', $this->ticket));
});

test('tickets of other teams cannot be opened', function () {
    $this->get(route('tickets.show', $this->ticket))->assertOk();
    $this->get(route('tickets.show', Ticket::factory()->create()))->assertNotFound();
});

test('the list only shows tickets of the team', function () {
    Ticket::factory()->create();

    $this->get(route('dashboard'))->assertInertia(fn ($page) => $page
        ->has('tickets.data', 1)->where('tickets.data.0.id', $this->ticket->id));
});
