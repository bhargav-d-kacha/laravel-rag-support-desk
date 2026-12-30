<?php

use App\Enums\AiStatus;
use App\Enums\MessageStatus;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketOverdue;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Notification;

function runScheduled(string $name): void
{
    collect(app(Schedule::class)->events())->sole(fn ($event) => $event->description === $name)->run(app());
}

test('the team is alerted once about an overdue ticket', function () {
    Notification::fake();
    $user = User::factory()->create();
    Ticket::factory()->for($user->team)->create(['due_at' => now()->subHour()]);
    Ticket::factory()->for($user->team)->create(['due_at' => now()->addHour()]);
    Ticket::factory()->for($user->team)->create(['due_at' => now()->subHour(), 'status' => TicketStatus::Answered]);

    $this->artisan('tickets:escalate');
    $this->artisan('tickets:escalate');

    Notification::assertSentToTimes($user, TicketOverdue::class, 1);
});

test('lost ai work is released and its credit returned', function () {
    $ticket = Ticket::factory()->create(['ai_status' => AiStatus::Pending, 'ai_requested_at' => now()->subHour()]);
    $ticket->messages()->create(['from_customer' => true, 'status' => MessageStatus::Received, 'body' => 'Hi']);

    $this->artisan('tickets:recover-stuck');

    expect($ticket->fresh()->ai_status)->toBe(AiStatus::Failed)->and($ticket->team->fresh()->ai_credits)->toBe(11);
});

test('a reply lost while sending is reported and not sent again', function () {
    $message = Ticket::factory()->create()->messages()->create(['from_customer' => false, 'status' => MessageStatus::Sending, 'body' => 'Hi']);
    $this->travel(1)->hours();

    $this->artisan('tickets:recover-stuck');

    expect($message->fresh()->status)->toBe(MessageStatus::Failed);
});

test('answered tickets are closed after a week', function () {
    $old = Ticket::factory()->create(['status' => TicketStatus::Answered, 'answered_at' => now()->subDays(8)]);
    $recent = Ticket::factory()->create(['status' => TicketStatus::Answered, 'answered_at' => now()->subDay()]);

    runScheduled('tickets:close-answered');

    expect($old->fresh()->status)->toBe(TicketStatus::Closed)->and($recent->fresh()->status)->toBe(TicketStatus::Answered);
});

test('credits are reset every month', function () {
    $user = User::factory()->create();

    runScheduled('teams:reset-ai-credits');

    expect($user->team->fresh()->ai_credits)->toBe(config('resolvedesk.monthly_ai_credits'));
});
