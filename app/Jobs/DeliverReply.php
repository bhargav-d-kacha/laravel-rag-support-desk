<?php

namespace App\Jobs;

use App\Enums\MessageStatus;
use App\Mail\TicketReply;
use App\Models\TicketMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

#[DeleteWhenMissingModels]
class DeliverReply implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public int $timeout = 50;

    /** @var list<int> */
    public array $backoff = [10, 60, 300];

    public function __construct(public TicketMessage $message)
    {
        $this->onQueue('high');
    }

    /**
     * Only the job that moves the message from "queued" to "sending" may send it.
     *
     * If the worker dies while sending, the message stays in "sending" and is not sent again automatically, because the
     * customer may already have it. The recovery command reports it to the team instead.
     */
    public function handle(): void
    {
        if (! $this->move(MessageStatus::Queued, MessageStatus::Sending)) {
            return;
        }

        try {
            Mail::to($this->message->ticket->customer_email)->send(new TicketReply($this->message));
        } catch (Throwable $e) {
            $this->move(MessageStatus::Sending, MessageStatus::Queued);

            throw $e;
        }

        $this->move(MessageStatus::Sending, MessageStatus::Sent);
    }

    public function failed(?Throwable $exception): void
    {
        $this->move(MessageStatus::Queued, MessageStatus::Failed);
    }

    /**
     * Change the status in a single statement, so two workers can never both succeed.
     */
    protected function move(MessageStatus $from, MessageStatus $to): bool
    {
        return TicketMessage::whereKey($this->message->id)->where('status', $from)->update(['status' => $to]) === 1;
    }
}
