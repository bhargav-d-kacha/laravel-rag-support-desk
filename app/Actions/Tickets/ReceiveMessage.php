<?php

namespace App\Actions\Tickets;

use App\Enums\AiStatus;
use App\Enums\MessageStatus;
use App\Enums\Priority;
use App\Enums\TicketStatus;
use App\Exceptions\TicketConflict;
use App\Jobs\TriageTicket;
use App\Models\IdempotencyKey;
use App\Models\Team;
use App\Models\Ticket;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class ReceiveMessage
{
    /**
     * Open a ticket for a customer's first message.
     *
     * Repeating a request with the same idempotency key returns the ticket it created the first time.
     *
     * @param  array{customer_name: string, customer_email: string, subject: string, body: string}  $data
     */
    public function open(Team $team, array $data, ?string $key = null): Ticket
    {
        return $this->once($team, $key, ['open', $data], function () use ($team, $data) {
            // Taken before the insert: the insert puts a shared lock on the team row, and two requests that both hold
            // one while waiting for the exclusive lock would deadlock.
            $hasCredit = $this->takeCredit($team);

            $ticket = $team->tickets()->create([
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'subject' => $data['subject'],
                'status' => TicketStatus::Open,
                'priority' => Priority::Normal,
                'ai_status' => AiStatus::NoCredits,
                'due_at' => self::dueAt(Priority::Normal),
            ]);

            return $this->addMessage($ticket, $data['body'], $hasCredit);
        });
    }

    /**
     * Add a customer's follow-up, which reopens the ticket.
     */
    public function reply(Ticket $ticket, string $body, ?string $key = null): Ticket
    {
        return $this->once($ticket->team, $key, ['reply', $ticket->id, $body], function () use ($ticket, $body) {
            $ticket = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            // A draft written before this message no longer answers the customer.
            $ticket->messages()->where('status', MessageStatus::Draft)->delete();

            // An answer still being prepared is replaced by a new one, so its credit is carried over.
            $hasCredit = $ticket->ai_status === AiStatus::Pending || $this->takeCredit($ticket->team);

            return $this->addMessage($ticket, $body, $hasCredit);
        });
    }

    public static function dueAt(Priority $priority): \DateTimeInterface
    {
        return now()->addHours(config("resolvedesk.answer_within.{$priority->value}"));
    }

    protected function addMessage(Ticket $ticket, string $body, bool $hasCredit): Ticket
    {
        $message = $ticket->messages()->create([
            'from_customer' => true,
            'status' => MessageStatus::Received,
            'body' => $body,
        ]);

        $ticket->update([
            'status' => TicketStatus::Open,
            'ai_status' => $hasCredit ? AiStatus::Pending : AiStatus::NoCredits,
            'ai_requested_at' => $hasCredit ? now() : null,
            'due_at' => self::dueAt($ticket->priority),
            'escalated_at' => null,
        ]);

        if ($hasCredit) {
            // Without afterCommit a fast worker could look for the ticket before it exists.
            TriageTicket::dispatch($message)->afterCommit();
        }

        return $ticket;
    }

    /**
     * Take one AI credit. The row lock makes simultaneous requests wait, so the balance is never overspent.
     */
    protected function takeCredit(Team $team): bool
    {
        $team = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();

        if ($team->ai_credits < 1) {
            return false;
        }

        $team->decrement('ai_credits');

        return true;
    }

    /**
     * @param  array<int, mixed>  $payload
     * @param  Closure(): Ticket  $callback
     */
    protected function once(Team $team, ?string $key, array $payload, Closure $callback): Ticket
    {
        if ($key === null) {
            return DB::transaction($callback, attempts: 3);
        }

        $hash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));

        if ($previous = $this->previous($team, $key, $hash)) {
            return $previous;
        }

        try {
            return DB::transaction(function () use ($team, $key, $hash, $callback) {
                $ticket = $callback();

                IdempotencyKey::create([
                    'team_id' => $team->id,
                    'ticket_id' => $ticket->id,
                    'key' => $key,
                    'request_hash' => $hash,
                ]);

                return $ticket;
            }, attempts: 3);
        } catch (UniqueConstraintViolationException $e) {
            // An identical request finished first. Everything above was rolled back, so return its result.
            return $this->previous($team, $key, $hash) ?? throw $e;
        }
    }

    protected function previous(Team $team, string $key, string $hash): ?Ticket
    {
        $previous = IdempotencyKey::with('ticket')->where('team_id', $team->id)->where('key', $key)->first();

        if ($previous !== null && $previous->request_hash !== $hash) {
            throw new TicketConflict('This idempotency key was already used for a different request.');
        }

        return $previous?->ticket;
    }
}
